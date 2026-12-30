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

    public function test_page_can_be_closed_from_itself(): void
    {
        $dir = sys_get_temp_dir().'/d2d-install-'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/.env', "APP_NAME=Test\nINSTALL_TOKEN=".self::TOKEN."\nDB_HOST=localhost\n");
        $this->app->useEnvironmentPath($dir);
        config(['marketplace.install_token' => self::TOKEN]);

        $this->get('/installation/'.self::TOKEN)->assertOk()->assertSee("Fermer la page d'installation", false);
        $this->post('/installation/'.self::TOKEN.'/fermer')->assertOk()->assertSee("Page d'installation fermée", false);

        $this->assertSame("APP_NAME=Test\nINSTALL_TOKEN=\nDB_HOST=localhost\n", file_get_contents($dir.'/.env'));
        $this->get('/installation/'.self::TOKEN)->assertNotFound();
        $this->post('/installation/'.self::TOKEN.'/fermer')->assertNotFound();

        unlink($dir.'/.env');
        rmdir($dir);
    }
}
