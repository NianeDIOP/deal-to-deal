<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789abcd';

    public function test_page_is_closed_without_or_with_wrong_token(): void
    {
        config(['marketplace.install_token' => null]);
        $this->get('/installation/'.self::TOKEN)->assertNotFound();

        config(['marketplace.install_token' => 'court']);
        $this->get('/installation/courtcourtcourtcourtcourtcourtcourt')->assertNotFound();

        config(['marketplace.install_token' => self::TOKEN]);
        $this->get('/installation/'.strrev(self::TOKEN))->assertNotFound();
        $this->get('/installation/'.self::TOKEN)->assertOk()->assertSee('Vérifications')->assertSee('Premier super administrateur');
    }

    public function test_first_super_admin_is_created_once(): void
    {
        config(['marketplace.install_token' => self::TOKEN]);
        $url = '/installation/'.self::TOKEN.'/admin';

        $this->post($url, ['name' => 'Pathé Kane', 'email' => 'mauvais', 'password' => 'court', 'password_confirmation' => 'court'])
            ->assertOk()->assertSee('Adresse e-mail invalide.')->assertSee('12 caractères au moins.');
        $this->assertSame(0, User::count());

        $this->post($url, ['name' => 'Pathé Kane', 'email' => 'Contact@2deal.sn', 'phone' => '77 123 45 67',
            'password' => 'un-mot-de-passe-solide', 'password_confirmation' => 'un-mot-de-passe-solide'])
            ->assertOk()->assertSee('Super administrateur créé');

        $admin = User::sole();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertSame('contact@2deal.sn', $admin->email);
        $this->assertSame('771234567', $admin->login_phone);
        $this->assertTrue(Hash::check('un-mot-de-passe-solide', $admin->password));

        // Une seule fois : ensuite, l'équipe s'ajoute depuis l'administration.
        $this->get('/installation/'.self::TOKEN)->assertDontSee('Premier super administrateur');
        $this->post($url, ['name' => 'Autre', 'email' => 'autre@2deal.sn', 'password' => 'un-mot-de-passe-solide', 'password_confirmation' => 'un-mot-de-passe-solide'])
            ->assertForbidden();
    }

    public function test_install_runs_migrations_and_seeds_categories(): void
    {
        config(['marketplace.install_token' => self::TOKEN]);
        $this->post('/installation/'.self::TOKEN)->assertOk()
            ->assertSee('Installation terminée')->assertSee('Mettre la base de données à jour');
        $this->assertGreaterThan(0, \App\Models\Category::count());
    }
}
