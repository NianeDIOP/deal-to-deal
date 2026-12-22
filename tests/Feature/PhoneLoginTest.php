<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Notice;
use App\Support\Phone;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PhoneLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function register(array $changes = [])
    {
        return $this->post('/inscription', [...[
            'role' => 'acheteur', 'name' => 'Awa Diop', 'company_name' => 'Boutique Awa', 'email' => 'awa@example.test',
            'phone' => '+221 76 555 12 34', 'city' => 'Pikine', 'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
        ], ...$changes]);
    }

    public function test_numbers_are_read_in_every_usual_form(): void
    {
        foreach (['77 123 45 67', '771234567', '+221 77 123 45 67', '00221771234567', '77.123.45.67', '221771234567'] as $written) {
            $this->assertSame('771234567', Phone::normalize($written), $written);
        }
        $this->assertSame('338000000', Phone::normalize('33 800 00 00'));
        foreach (['12345', '77 123 45 6', '7712345678', '79 123 45 67', '', null] as $wrong) {
            $this->assertNull(Phone::normalize($wrong));
        }
        $this->assertSame('77 123 45 67', Phone::format('771234567'));
    }

    public function test_a_merchant_signs_up_then_logs_in_with_the_phone_number(): void
    {
        $this->register()->assertSessionHasNoErrors()->assertRedirect('/');
        $user = User::where('email', 'awa@example.test')->sole();
        $this->assertSame('76 555 12 34', $user->phone);
        $this->assertSame('765551234', $user->login_phone);
        $this->post('/deconnexion');

        // Écrit autrement qu'à l'inscription : c'est le même numéro.
        $this->post('/connexion', ['login' => '765551234', 'password' => 'motdepasse1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/deconnexion');

        // L'e-mail marche toujours, sans tenir compte des majuscules.
        $this->post('/connexion', ['login' => 'Awa@Example.test', 'password' => 'motdepasse1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_every_role_logs_in_with_its_number(): void
    {
        $this->post('/connexion', ['login' => '77 000 00 01', 'password' => 'password'])->assertRedirect('/');
        $this->post('/deconnexion');
        $this->post('/connexion', ['login' => User::where('email', 'fournisseur@dealtodeal.test')->value('phone'), 'password' => 'password'])->assertRedirect('/fournisseur');
        $this->post('/deconnexion');
        $this->post('/connexion', ['login' => '33 800 00 00', 'password' => 'password'])->assertRedirect('/admin');
    }

    public function test_wrong_number_or_password_is_refused(): void
    {
        $this->post('/connexion', ['login' => '77 000 00 01', 'password' => 'faux'])
            ->assertSessionHasErrors(['login' => 'Numéro ou mot de passe incorrect.']);
        $this->post('/connexion', ['login' => '77 99 99 99 99', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Ce numéro n\'est pas valide. Écrivez vos 9 chiffres, par exemple 77 123 45 67.']);
        $this->assertGuest();

        // Compte désactivé : refusé aussi par le numéro.
        User::where('login_phone', '770000001')->sole()->update(['is_active' => false]);
        $this->post('/connexion', ['login' => '770000001', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_too_many_attempts_lock_the_number_whatever_its_spelling(): void
    {
        foreach (['77 000 00 01', '770000001', '+221770000001', '77.000.00.01', '00221 77 000 00 01'] as $written) {
            $this->post('/connexion', ['login' => $written, 'password' => 'faux']);
        }
        $this->post('/connexion', ['login' => '770000001', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertStringStartsWith('Trop de tentatives', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_a_number_has_only_one_account_and_must_be_senegalese(): void
    {
        $this->register(['email' => 'autre@example.test', 'phone' => '77 000 00 01'])
            ->assertSessionHasErrors(['phone' => 'Ce numéro a déjà un compte. Connectez-vous, ou utilisez « Mot de passe oublié ».']);
        $this->register(['phone' => '12 34'])
            ->assertSessionHasErrors(['phone' => 'Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.']);
        $this->assertFalse(User::where('email', 'autre@example.test')->exists());
    }

    public function test_forgotten_password_can_be_asked_with_the_number(): void
    {
        $user = User::where('login_phone', '770000001')->sole();

        $known = $this->post('/mot-de-passe/oublie', ['login' => '77 000 00 01'])->assertSessionHasNoErrors()->getSession()->get('success');
        Notification::assertSentTo($user, Notice::class, fn (Notice $n) => str_contains(strtolower($n->subject), 'mot de passe'));

        // Numéro inconnu : même réponse, rien n'est envoyé.
        $unknown = $this->post('/mot-de-passe/oublie', ['login' => '78 999 99 99'])->assertSessionHasNoErrors()->getSession()->get('success');
        $this->assertSame($known, $unknown);
        $this->post('/mot-de-passe/oublie', ['login' => 'pas une adresse'])->assertSessionHasErrors('login');
    }
}
