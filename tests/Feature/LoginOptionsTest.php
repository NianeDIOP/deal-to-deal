<?php

namespace Tests\Feature;

use App\Models\OutboundMessage;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Notice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/** Connexion par code, connexion avec Google et vérification de l'adresse e-mail. */
class LoginOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutDefer();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Http::preventStrayRequests();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    private function whatsappLive(): void
    {
        Setting::put([
            'messaging.mode' => 'live',
            'messaging.whatsapp.enabled' => '1',
            'messaging.whatsapp.phone_number_id' => '1234567890',
            'messaging.whatsapp.token' => Crypt::encryptString('jeton-whatsapp'),
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.TEST']]])]);
    }

    private function emailedCode(User $user): string
    {
        $code = null;
        Notification::assertSentTo($user, Notice::class, function (Notice $n) use (&$code) {
            return (bool) preg_match('/(\d{6})$/', $n->subject, $m) && ($code = $m[1]);
        });

        return $code;
    }

    public function test_a_buyer_logs_in_with_a_code_received_by_email(): void
    {
        $buyer = $this->user('acheteur');
        $buyer->forceFill(['email_verified_at' => null])->save();

        $this->get('/connexion')->assertInertia(fn (Assert $p) => $p->where('authOptions.code', true));
        $this->post('/connexion/code', ['login' => 'ACHETEUR@dealtodeal.test'])->assertRedirect('/connexion/code');
        $code = $this->emailedCode($buyer);

        $this->post('/connexion/code/verifier', ['code' => '000000' === $code ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/connexion/code/verifier', ['code' => substr($code, 0, 3).' '.substr($code, 3)])->assertRedirect();
        $this->assertAuthenticatedAs($buyer);
        // Le code reçu par e-mail confirme aussi l'adresse.
        $this->assertNotNull($buyer->fresh()->email_verified_at);
    }

    public function test_the_answer_does_not_reveal_whether_an_account_exists(): void
    {
        $this->post('/connexion/code', ['login' => 'personne@exemple.sn'])->assertRedirect('/connexion/code');
        Notification::assertNothingSent();
        $this->get('/connexion/code')->assertInertia(fn (Assert $p) => $p->where('step', 'code')->where('sentTo', 'personne@exemple.sn'));
        $this->post('/connexion/code/verifier', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_code_sent_by_whatsapp_is_never_kept_in_the_message_log(): void
    {
        $this->whatsappLive();
        $buyer = $this->user('acheteur');

        $this->post('/connexion/code', ['login' => '77 000 00 01'])->assertRedirect('/connexion/code');
        $sent = Http::recorded()->first()[0];
        $this->assertInstanceOf(HttpRequest::class, $sent);
        $code = collect($sent['template']['components'][0]['parameters'] ?? [])->first()['text'] ?? null;
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $code);

        $log = OutboundMessage::where('template', 'code_connexion')->firstOrFail();
        $this->assertStringNotContainsString($code, $log->body);
        $this->assertStringContainsString('••••••', $log->body);

        $this->post('/connexion/code/verifier', ['code' => $code]);
        $this->assertAuthenticatedAs($buyer);
    }

    public function test_five_wrong_codes_cancel_the_code_and_a_new_one_must_wait_a_minute(): void
    {
        $this->post('/connexion/code', ['login' => 'acheteur@dealtodeal.test']);
        $code = $this->emailedCode($this->user('acheteur'));
        $wrong = $code === '999999' ? '888888' : '999999';
        for ($i = 0; $i < 4; $i++) {
            $this->post('/connexion/code/verifier', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/connexion/code/verifier', ['code' => $wrong])->assertRedirect('/connexion/code');
        $this->post('/connexion/code/verifier', ['code' => $code])->assertRedirect('/connexion/code');
        $this->assertGuest();

        $this->post('/connexion/code', ['login' => 'acheteur@dealtodeal.test'])->assertSessionHasErrors('login');
    }

    public function test_the_code_login_can_be_switched_off(): void
    {
        Setting::put(['feature.login_code' => '0']);
        $this->get('/connexion')->assertInertia(fn (Assert $p) => $p->where('authOptions.code', false));
        $this->get('/connexion/code')->assertRedirect('/connexion');
        $this->post('/connexion/code', ['login' => 'acheteur@dealtodeal.test'])->assertNotFound();
    }

    private function googleKeys(): void
    {
        Setting::put(['google.client_id' => '123-abc.apps.googleusercontent.com', 'google.client_secret' => Crypt::encryptString('secret-google')]);
    }

    private function googleReturns(string $email, bool $verified = true, string $id = 'g-42'): void
    {
        $google = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'email' => $email, 'name' => 'Awa Ndiaye']);
        $driver = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $driver->shouldReceive('user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_google_logs_in_an_existing_account_with_the_same_email(): void
    {
        $this->googleKeys();
        $this->get('/connexion')->assertInertia(fn (Assert $p) => $p->where('authOptions.google', true));
        $this->googleReturns('Fournisseur@dealtodeal.test');

        $this->get('/connexion/google/retour?code=abc')->assertRedirect();
        $supplier = $this->user('fournisseur');
        $this->assertAuthenticatedAs($supplier);
        $this->assertSame('g-42', $supplier->google_id);
    }

    public function test_an_unconfirmed_google_address_cannot_open_an_account(): void
    {
        $this->googleKeys();
        $this->googleReturns('fournisseur@dealtodeal.test', verified: false);
        $this->get('/connexion/google/retour?code=abc')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_a_new_person_signs_up_with_google_without_a_password(): void
    {
        $this->googleKeys();
        $this->googleReturns('awa.ndiaye@gmail.com', id: 'g-77');
        $this->get('/connexion/google/retour?code=abc')->assertRedirect('/inscription?role=acheteur');
        $this->assertGuest();

        $this->get('/inscription')->assertInertia(fn (Assert $p) => $p->where('google.email', 'awa.ndiaye@gmail.com')->where('google.name', 'Awa Ndiaye'));
        // L'adresse vient de Google : une autre adresse envoyée par le formulaire est ignorée.
        $this->post('/inscription', [
            'role' => 'acheteur', 'name' => 'Awa Ndiaye', 'company_name' => 'Boutique Awa', 'email' => 'autre@exemple.sn',
            'phone' => '76 111 22 33', 'city' => 'Thiès', 'mobile_alerts' => true,
        ])->assertRedirect();

        $user = User::where('email', 'awa.ndiaye@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('g-77', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse(User::where('email', 'autre@exemple.sn')->exists());
    }

    public function test_google_stays_hidden_without_keys(): void
    {
        $this->get('/connexion')->assertInertia(fn (Assert $p) => $p->where('authOptions.google', false));
        $this->get('/connexion/google')->assertRedirect('/connexion');
    }

    public function test_the_super_admin_saves_the_google_keys(): void
    {
        $admin = $this->user('admin');
        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin)->put('/admin/parametres/site/google', [
            'client_id' => 'pas-un-id', 'client_secret' => 'x', 'current_password' => 'password',
        ])->assertSessionHasErrors('client_id');
        $this->actingAs($admin)->put('/admin/parametres/site/google', [
            'client_id' => '123-abc.apps.googleusercontent.com', 'client_secret' => 'secret-google', 'current_password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertSame('secret-google', \App\Support\SiteSettings::google('client_secret'));
        $this->assertNotSame('secret-google', Setting::value('google.client_secret'));
        $this->assertTrue(\App\Support\SiteSettings::googleReady());
    }

    public function test_new_accounts_must_confirm_their_email_when_the_super_admin_asks(): void
    {
        $this->post('/inscription', [
            'role' => 'acheteur', 'name' => 'Moussa Sarr', 'company_name' => 'Boutique Moussa', 'email' => 'moussa@exemple.sn',
            'phone' => '78 444 55 66', 'city' => 'Dakar', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
        ]);
        $user = User::where('email', 'moussa@exemple.sn')->firstOrFail();
        Notification::assertSentTo($user, Notice::class, fn (Notice $n) => $n->subject === 'Confirmez votre adresse e-mail');

        // Vérification non exigée (par défaut) : l'espace reste ouvert.
        $this->actingAs($user)->get('/mes-commandes')->assertOk();

        Setting::put(['feature.email_verification' => '1']);
        $this->actingAs($user)->get('/mes-commandes')->assertRedirect('/email/a-confirmer');
        $this->get('/catalogue')->assertOk();

        $link = URL::temporarySignedRoute('verification.verify', now()->addDays(3), ['user' => $user->id, 'hash' => sha1($user->email)], absolute: false);
        $this->get('/email/confirmer/'.$user->id.'/'.sha1('autre@exemple.sn').'?'.parse_url($link, PHP_URL_QUERY))->assertForbidden();
        $this->get($link)->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->actingAs($user->fresh())->get('/mes-commandes')->assertOk();
    }
}
