<?php

namespace Tests\Feature;

use App\Enums\ShopStatus;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\Notify;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function user(string $email): User
    {
        return User::where('email', "{$email}@dealtodeal.test")->firstOrFail();
    }

    /** Contenu complet (HTML et texte) du dernier e-mail reçu dont le sujet contient ce texte. */
    private function mailTo(User $user, string $subject): string
    {
        $notice = Notification::sent($user, Notice::class)->last(fn (Notice $n) => str_contains($n->subject, $subject));
        $this->assertNotNull($notice, "Aucun e-mail « {$subject} » pour {$user->email}.");
        $mail = $notice->toMail($user);

        return $mail->subject.view($mail->view[0], $mail->viewData)->render().view($mail->view[1], $mail->viewData)->render();
    }

    private function order(User $buyer): Order
    {
        $offer = Offer::visible()->whereHas('shop.owner', fn ($q) => $q->where('email', 'fournisseur@dealtodeal.test'))->firstOrFail();
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity])->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Nom Secret', 'delivery_phone' => '77 123 45 67', 'delivery_city' => 'Dakar', 'delivery_address' => 'Rue Secrete 12', 'payment_method' => 'wave',
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    public function test_order_emails_follow_each_step_without_exposing_the_buyer(): void
    {
        $buyer = $this->user('acheteur');
        $supplier = $this->user('fournisseur');
        $order = $this->order($buyer);

        $this->assertStringContainsString("/mes-commandes/{$order->id}", $this->mailTo($buyer, $order->reference));

        $mail = $this->mailTo($supplier, 'Nouvelle commande');
        $this->assertStringContainsString('CL-'.str_pad((string) $buyer->id, 5, '0', STR_PAD_LEFT), $mail);
        foreach ([$buyer->name, $buyer->company_name, $buyer->email, $buyer->phone, 'Nom Secret', '77 123 45 67', 'Rue Secrete'] as $secret) {
            $this->assertStringNotContainsString($secret, $mail);
        }

        foreach (['confirmee' => 'confirmée', 'expediee' => 'expédiée', 'livree' => 'livrée'] as $status => $word) {
            $this->actingAs($supplier)->patch("/fournisseur/commandes/{$order->id}", ['status' => $status])->assertSessionHasNoErrors();
            $this->mailTo($buyer, $word);
        }
    }

    public function test_dispute_emails_reach_the_three_parties(): void
    {
        $buyer = $this->user('acheteur');
        $supplier = $this->user('fournisseur');
        $admin = $this->user('admin');
        $order = $this->order($buyer);
        foreach (['confirmee', 'expediee', 'livree'] as $status) {
            $this->actingAs($supplier)->patch("/fournisseur/commandes/{$order->id}", ['status' => $status]);
        }

        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/reclamation", ['reason' => 'incomplete', 'body' => 'Il manque un carton.'])->assertSessionHasNoErrors();
        $dispute = $order->dispute()->firstOrFail();
        $this->mailTo($buyer, 'enregistrée');
        $this->assertStringNotContainsString($buyer->company_name, $this->mailTo($supplier, 'Réclamation sur'));
        $this->mailTo($admin, 'Nouvelle réclamation');

        $this->actingAs($supplier)->post("/fournisseur/reclamations/{$dispute->id}/messages", ['body' => 'Tout était dans le colis.']);
        $this->mailTo($buyer, 'Nouveau message');
        $this->mailTo($admin, 'prête à trancher');

        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/decision", ['decision' => 'remboursement_partiel', 'refund_amount' => 1000, 'explanation' => 'Un carton manquait bien.'])->assertSessionHasNoErrors();
        $this->assertStringContainsString("1\u{00A0}000\u{00A0}FCFA", $this->mailTo($buyer, 'Décision'));
        $this->mailTo($supplier, 'Décision');

        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/rembourse");
        $this->mailTo($buyer, 'remboursement');
    }

    public function test_quote_emails_go_to_suppliers_of_the_same_category_who_want_them(): void
    {
        $buyer = $this->user('acheteur2');
        $textile = $this->user('fournisseur');
        $this->user('textile2')->update(['email_alerts' => false]);
        $product = $textile->shop->offers()->with('product')->firstOrFail()->product;

        $this->actingAs($buyer)->post('/demandes-de-devis', ['title' => 'Besoin en gros', 'category_id' => $product->category_id, 'quantity' => 500, 'unit' => 'pièce', 'delivery_city' => 'Thiès'])->assertSessionHasNoErrors();
        $mail = $this->mailTo($textile, 'Demande de devis');
        $this->assertStringNotContainsString($buyer->company_name, $mail);
        $this->assertStringContainsString('alertes-email', $mail);
        Notification::assertNotSentTo($this->user('chaussures'), Notice::class);
        Notification::assertNotSentTo($this->user('textile2'), Notice::class);

        $request = $buyer->quoteRequests()->latest('id')->first();
        $quote = ['unit_price' => 1500, 'quantity' => 500, 'delivery_days' => 2, 'valid_days' => 7];
        $this->actingAs($textile)->post("/fournisseur/demandes-de-devis/{$request->id}/devis", $quote)->assertSessionHasNoErrors();
        $this->actingAs($textile)->post("/fournisseur/demandes-de-devis/{$request->id}/devis", [...$quote, 'unit_price' => 1400]);
        $this->mailTo($buyer, 'Nouveau devis');
        Notification::assertSentToTimes($buyer, Notice::class, 1); // une correction ne renvoie pas d'e-mail
    }

    public function test_a_series_of_messages_sends_one_masked_email(): void
    {
        $buyer = $this->user('acheteur2');
        $supplier = $this->user('electro');
        $url = "/messages/{$supplier->shop->slug}";

        $this->actingAs($buyer)->post($url, ['body' => 'Bonjour, mon numéro est 77 123 45 67']);
        $this->actingAs($buyer)->post($url, ['body' => 'Vous êtes là ?']);
        Notification::assertSentToTimes($supplier, Notice::class, 1);
        $mail = $this->mailTo($supplier, 'Nouveau message de Client CL-');
        $this->assertStringNotContainsString('77 123 45 67', $mail);
        $this->assertStringNotContainsString($buyer->name, $mail);

        // Une fois lu, le message suivant prévient à nouveau.
        $this->actingAs($supplier)->get("/fournisseur/messages/{$buyer->id}")->assertOk();
        $this->actingAs($buyer)->post($url, ['body' => 'Merci']);
        Notification::assertSentToTimes($supplier, Notice::class, 2);
    }

    public function test_registration_and_validation_emails(): void
    {
        $this->post('/inscription', [
            'role' => 'fournisseur', 'name' => 'Aminata Ba', 'company_name' => 'Ba Textile', 'email' => 'ba@example.test',
            'phone' => '770000000', 'city' => 'Thiès', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
        ])->assertSessionHasNoErrors();
        $supplier = User::where('email', 'ba@example.test')->firstOrFail();
        $admin = $this->user('admin');
        $this->mailTo($supplier, 'en cours de vérification');
        $this->mailTo($admin, 'Nouveau fournisseur');

        $shop = Shop::where('user_id', $supplier->id)->first();
        foreach ([1, 2] as $ignored) {
            $this->actingAs($admin)->patch("/admin/fournisseurs/{$shop->id}", ['status' => ShopStatus::Approved->value]);
        }
        $this->mailTo($supplier, 'est validée');
        $this->mailTo($supplier, 'Confirmez votre adresse e-mail');
        // Bienvenue, confirmation de l'adresse, validation : le second clic ne renvoie rien.
        Notification::assertSentToTimes($supplier, Notice::class, 3);
    }

    public function test_password_reset_works_once_and_does_not_reveal_accounts(): void
    {
        $user = $this->user('acheteur');
        $known = $this->post('/mot-de-passe/oublie', ['login' => $user->email])->assertSessionHasNoErrors()->getSession()->get('success');
        $unknown = $this->post('/mot-de-passe/oublie', ['login' => 'inconnu@example.test'])->assertSessionHasNoErrors()->getSession()->get('success');
        $this->assertSame($known, $unknown);

        $this->assertMatchesRegularExpression('#/mot-de-passe/nouveau/[0-9a-f]{64}#', $html = $this->mailTo($user, 'mot de passe'));
        preg_match('#/mot-de-passe/nouveau/([0-9a-f]{64})#', $html, $m);
        $this->get("/mot-de-passe/nouveau/{$m[1]}?email={$user->email}")->assertOk();

        $data = ['token' => $m[1], 'email' => $user->email, 'password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret'];
        $this->post('/mot-de-passe/nouveau', $data)->assertRedirect('/connexion');
        $this->assertTrue(Hash::check('nouveau-secret', $user->fresh()->password));
        $this->post('/mot-de-passe/nouveau', $data)->assertSessionHasErrors('email');
    }

    public function test_reset_link_ignores_the_host_sent_by_the_browser(): void
    {
        $user = $this->user('acheteur');
        $this->post('http://site-pirate.test/mot-de-passe/oublie', ['login' => $user->email]);
        $this->assertStringNotContainsString('site-pirate', $this->mailTo($user, 'mot de passe'));
    }

    public function test_inactive_accounts_receive_nothing(): void
    {
        $user = $this->user('acheteur');
        $user->update(['is_active' => false]);
        Password::sendResetLink(['email' => $user->email]);
        Notification::assertNothingSentTo($user);
    }

    public function test_alert_link_needs_a_signature_and_a_click(): void
    {
        $user = $this->user('acheteur');
        $url = str_replace(config('app.url'), '', Notify::preferencesUrl($user));

        $this->get("/alertes-email/{$user->id}")->assertForbidden();
        $this->get($url)->assertOk();
        $this->assertTrue($user->fresh()->email_alerts);
        $this->post($url, ['email_alerts' => false]);
        $this->assertFalse($user->fresh()->email_alerts);
    }

    public function test_content_is_escaped_and_test_mailbox_is_closed_outside_development(): void
    {
        $html = view('emails.notice', [
            'name' => '<b>x</b>', 'title' => 'T', 'lines' => ['[cliquez](http://piege.test) <a href="http://piege.test">ici</a>'], 'rows' => [], 'actionLabel' => null, 'actionUrl' => null, 'note' => null, 'optOutUrl' => null, 'siteUrl' => 'http://localhost',
        ])->render();
        $this->assertStringNotContainsString('href="http://piege.test"', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
        $this->get('/emails-test')->assertNotFound();
    }

    /** Chaque règle utilisée dans les contrôleurs a son message en français. */
    public function test_form_errors_are_written_in_french(): void
    {
        $this->post('/inscription', [])->assertSessionHasErrors(['name' => 'Le champ « nom complet » est obligatoire.']);

        $rules = ['required', 'required_if', 'string', 'integer', 'boolean', 'array', 'email', 'date', 'after_or_equal', 'confirmed', 'distinct', 'exists', 'in', 'enum', 'unique', 'image', 'mimes', 'uploaded',
            'lt.numeric', 'between.numeric', 'min.numeric', 'min.string', 'max.numeric', 'max.string', 'max.array', 'max.file'];
        foreach ($rules as $rule) {
            $this->assertTrue(trans()->hasForLocale("validation.{$rule}", 'fr'), $rule);
        }
    }
}
