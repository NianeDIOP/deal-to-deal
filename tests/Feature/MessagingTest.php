<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Messaging\Gsm;
use App\Messaging\Messenger;
use App\Messaging\MessagingSettings;
use App\Messaging\Templates;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OutboundMessage;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\Notify;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/parametres/messages';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Http::preventStrayRequests();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    /** Canaux allumés avec de fausses clés. */
    private function configure(string $mode = 'live', bool $whatsapp = true, bool $sms = true): void
    {
        Setting::put([
            'messaging.mode' => $mode,
            'messaging.whatsapp.enabled' => $whatsapp ? '1' : '0',
            'messaging.whatsapp.phone_number_id' => '1234567890',
            'messaging.whatsapp.token' => Crypt::encryptString('jeton-whatsapp'),
            'messaging.sms.enabled' => $sms ? '1' : '0',
            'messaging.sms.client_id' => 'client-orange',
            'messaging.sms.client_secret' => Crypt::encryptString('secret-orange'),
            'messaging.sms.sender' => '770000099',
        ]);
    }

    private function fakeServices(int $whatsappStatus = 200): void
    {
        Http::fake([
            'graph.facebook.com/*' => $whatsappStatus === 200
                ? Http::response(['messages' => [['id' => 'wamid.TEST']]])
                : Http::response(['error' => ['message' => 'Template name does not exist']], $whatsappStatus),
            'api.orange.com/oauth/*' => Http::response(['access_token' => 'jeton-orange', 'expires_in' => 3600]),
            'api.orange.com/smsmessaging/*' => Http::response(['outboundSMSMessageRequest' => ['resourceURL' => 'https://api.orange.com/sms/1']], 201),
        ]);
    }

    public function test_sms_text_stays_in_the_cheap_alphabet(): void
    {
        $this->assertSame('Votre "commande" est prete, recue à 9h - merci', Gsm::clean('Votre « commande » est prête, reçue à 9h – merci'));
        $this->assertSame('livrée, vérifiez', Gsm::clean('livrée, vérifiez')); // é et è sont dans l'alphabet GSM
        $this->assertSame(1, Gsm::segments(str_repeat('a', 160)));
        $this->assertSame(2, Gsm::segments(str_repeat('a', 161)));
        $this->assertSame('Votre commande DEAL TO DEAL CMD-1 est expédiée. Suivez-la sur https://x à tout moment.',
            Templates::render('commande_suivi', ['CMD-1', 'expédiée', 'https://x']));
    }

    public function test_nothing_is_sent_while_the_channels_are_off(): void
    {
        $this->assertNull(Messenger::toUser($this->user('acheteur'), 'commande_suivi', ['CMD-1', 'expédiée', 'https://x']));
        $this->assertSame(0, OutboundMessage::count());
    }

    public function test_in_test_mode_messages_are_only_written_in_the_journal(): void
    {
        $this->configure('test');

        $record = Messenger::toUser($this->user('acheteur'), 'commande_suivi', ['CMD-1', 'expédiée', 'https://x']);

        $this->assertSame(OutboundMessage::SIMULATED, $record->status);
        $this->assertSame('whatsapp', $record->channel);
        $this->assertSame('770000001', $record->to);
        Http::assertNothingSent();
    }

    public function test_whatsapp_sends_the_approved_template_with_its_values(): void
    {
        $this->configure();
        $this->fakeServices();

        $record = Messenger::toUser($this->user('acheteur'), 'commande_suivi', ['CMD-1', 'expédiée', 'https://x']);

        $this->assertSame(OutboundMessage::SENT, $record->status);
        $this->assertSame('wamid.TEST', $record->provider_id);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/1234567890/messages')
            && $r->hasHeader('Authorization', 'Bearer jeton-whatsapp')
            && $r['to'] === '221770000001'
            && $r['template']['name'] === 'commande_suivi'
            && $r['template']['language']['code'] === 'fr'
            && array_column($r['template']['components'][0]['parameters'], 'text') === ['CMD-1', 'expédiée', 'https://x']);
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'orange'));
    }

    public function test_an_important_message_falls_back_to_sms_when_whatsapp_fails(): void
    {
        $this->configure();
        $this->fakeServices(whatsappStatus: 400);

        $record = Messenger::toUser($this->user('acheteur'), 'commande_suivi', ['CMD-1', 'prête', 'https://x']);

        $this->assertSame('sms', $record->channel);
        $this->assertSame(OutboundMessage::SENT, $record->status);
        $this->assertSame('Votre commande DEAL TO DEAL CMD-1 est prete. Suivez-la sur https://x à tout moment.', $record->body);
        $this->assertStringContainsString('Template name does not exist', OutboundMessage::where('channel', 'whatsapp')->sole()->error);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/smsmessaging/v1/outbound/'.rawurlencode('tel:+221770000099').'/requests')
            && $r->hasHeader('Authorization', 'Bearer jeton-orange')
            && $r['outboundSMSMessageRequest']['address'] === 'tel:+221770000001');

        // Un message ordinaire ne part jamais par SMS : trop cher.
        $this->assertSame(OutboundMessage::FAILED, Messenger::toUser($this->user('acheteur'), 'devis_recu', ['Boutique', 'Wax', 'https://x'])->status);
        $this->assertSame(1, OutboundMessage::where('channel', 'sms')->count());
    }

    public function test_a_failing_service_never_blocks_the_action(): void
    {
        $this->configure();
        Http::fake(['*' => Http::response('panne', 500)]);
        $buyer = $this->user('acheteur');
        $offer = Offer::visible()->whereHas('shop.owner', fn ($q) => $q->where('email', 'fournisseur@dealtodeal.test'))->firstOrFail();

        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity]);
        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'livraison',
        ])->assertSessionHasNoErrors()->assertRedirect('/mes-commandes');

        $this->assertTrue(Order::where('buyer_id', $buyer->id)->where('status', OrderStatus::Pending)->exists());
        // Acheteur et fournisseur : WhatsApp échoue, puis le SMS. Tout est noté.
        $this->assertSame(4, OutboundMessage::where('status', OutboundMessage::FAILED)->count());
    }

    public function test_buyer_and_supplier_get_a_message_at_each_important_step(): void
    {
        $this->configure('test');
        $buyer = $this->user('acheteur');
        $offer = Offer::visible()->whereHas('shop.owner', fn ($q) => $q->where('email', 'fournisseur@dealtodeal.test'))->firstOrFail();

        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity]);
        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'livraison',
        ])->assertSessionHasNoErrors();
        $order = Order::where('buyer_id', $buyer->id)->latest('id')->firstOrFail();

        $supplierMessage = OutboundMessage::where('template', 'commande_recue')->sole();
        $this->assertSame($offer->shop->owner->login_phone, $supplierMessage->to);
        $this->assertStringContainsString($order->reference, $supplierMessage->body);
        // Le fournisseur ne reçoit ni le nom ni le numéro du client.
        $this->assertStringNotContainsString($buyer->name, $supplierMessage->body);
        $this->assertStringNotContainsString('770000001', $supplierMessage->body);
        $this->assertSame($buyer->id, OutboundMessage::where('template', 'commande_suivi')->sole()->user_id);

        $this->actingAs($offer->shop->owner)->patch("/fournisseur/commandes/{$order->id}", ['status' => 'confirmee']);
        $this->assertStringContainsString('confirmée', OutboundMessage::where('template', 'commande_suivi')->latest('id')->first()->body);
    }

    public function test_a_person_can_stop_messages_on_the_phone(): void
    {
        $this->configure('test');
        $buyer = $this->user('acheteur');
        $url = str_replace(config('app.url'), '', Notify::preferencesUrl($buyer));

        $this->get($url)->assertInertia(fn (Assert $p) => $p->where('mobile', true)->where('hasPhone', true));
        $this->post($url, ['mobile_alerts' => false]);
        $this->assertFalse($buyer->fresh()->mobile_alerts);
        $this->assertTrue($buyer->fresh()->email_alerts); // les e-mails ne changent pas

        $this->assertNull(Messenger::toUser($buyer->fresh(), 'commande_suivi', ['CMD-1', 'expédiée', 'https://x']));
        // Sauf le lien « Mot de passe oublié », demandé par la personne elle-même.
        $this->post('/mot-de-passe/oublie', ['login' => '77 000 00 01']);
        $this->assertSame('mot_de_passe', OutboundMessage::sole()->template);
    }

    public function test_registration_records_the_consent(): void
    {
        $this->post('/inscription', [
            'role' => 'acheteur', 'name' => 'Awa Diop', 'company_name' => 'Boutique Awa', 'email' => 'awa@example.test',
            'phone' => '76 555 12 34', 'city' => 'Pikine', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1', 'mobile_alerts' => false,
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::where('email', 'awa@example.test')->sole()->mobile_alerts);
    }

    public function test_super_admin_sets_the_keys_which_stay_secret(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->put(self::URL, [
            'current_password' => 'password', 'mode' => 'live', 'whatsapp' => true, 'sms' => false,
            'keys' => ['whatsapp' => ['phone_number_id' => '1234567890', 'token' => '']],
        ])->assertSessionHasErrors('keys.whatsapp.token'); // vrais envois sans jeton : refusé

        $this->actingAs($admin)->put(self::URL, [
            'current_password' => 'password', 'mode' => 'live', 'whatsapp' => true, 'sms' => false, 'sender_name' => 'DEALTODEAL',
            'keys' => ['whatsapp' => ['phone_number_id' => '1234567890', 'token' => 'jeton-tres-secret-1234']],
        ])->assertSessionHasNoErrors();

        $this->assertSame('jeton-tres-secret-1234', MessagingSettings::key('whatsapp', 'token'));
        $this->assertNotSame('jeton-tres-secret-1234', Setting::value('messaging.whatsapp.token')); // chiffré en base
        $this->assertTrue(SettingChange::where('summary', 'Messages · Mode : test (rien ne part) → vrais envois')->exists());
        Notification::assertSentTo($admin, Notice::class, fn (Notice $n) => $n->subject === 'Paramètres des messages WhatsApp et SMS modifiés');

        $page = $this->actingAs($admin)->get(self::URL)->assertOk();
        $this->assertStringNotContainsString('jeton-tres-secret', json_encode($page->viewData('page')['props']));
        $page->assertInertia(fn (Assert $p) => $p->where('configured.whatsapp', true)->where('keys.whatsapp.1.hint', '•••• 1234'));

        // Champ secret vide : la clé reste.
        $this->actingAs($admin)->put(self::URL, [
            'current_password' => 'password', 'mode' => 'live', 'whatsapp' => true, 'sms' => false, 'sender_name' => 'DEALTODEAL',
            'keys' => ['whatsapp' => ['phone_number_id' => '1234567890', 'token' => '']],
        ])->assertSessionHas('success', 'Aucun changement.');
    }

    public function test_trial_message_really_leaves_even_in_test_mode_and_is_reserved(): void
    {
        $this->configure('test');
        $this->fakeServices();
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(self::URL.'/essai', ['channel' => 'sms', 'phone' => '77 123 45 67'])->assertSessionHas('success');
        $this->assertSame(OutboundMessage::SENT, OutboundMessage::where('to', '771234567')->sole()->status);
        $this->actingAs($admin)->post(self::URL.'/essai', ['channel' => 'sms', 'phone' => '33 800 00 00'])->assertSessionHasErrors('phone');

        $other = User::forceCreate(['name' => 'Second admin', 'email' => 'admin2@dealtodeal.test', 'password' => 'password', 'role' => 'admin']);
        $this->actingAs($other)->get(self::URL)->assertForbidden();
        $this->actingAs($other)->post(self::URL.'/essai', ['channel' => 'sms', 'phone' => '77 123 45 67'])->assertForbidden();
    }
}
