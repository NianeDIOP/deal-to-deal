<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SendMobileMessage;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\SiteSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    private function payload(array $override = []): array
    {
        return array_replace_recursive([
            'current_password' => 'password',
            'name' => 'DEAL TO DEAL',
            'contact_email' => 'contact@2deal.sn',
            'contact_phone' => '338000000',
            'contact_whatsapp' => '+221 77 123 45 67',
            'address' => 'Dakar, Sénégal',
            'hours' => 'Lundi au samedi',
            'signup_buyers' => true,
            'signup_suppliers' => true,
            'maintenance' => false,
            'maintenance_message' => '',
            'rules' => ['dispute_window_hours' => 48, 'dispute_deadline_hours' => 72, 'unpaid_cancel_hours' => 24],
        ], $override);
    }

    public function test_only_super_admin_opens_site_settings_and_server_pages(): void
    {
        $admin = $this->user('admin');
        $admin->forceFill(['is_super_admin' => false])->save();
        $this->actingAs($admin)->get('/admin/parametres/site')->assertForbidden();
        $this->actingAs($admin)->get('/admin/parametres/serveur')->assertForbidden();
        $this->actingAs($this->user('acheteur'))->get('/admin/parametres/site')->assertForbidden();

        $admin->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/parametres/site')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Settings/Site')->has('team')->where('site.rules.dispute_window_hours', 48));
        $this->actingAs($admin)->get('/admin/parametres/serveur')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Admin/Settings/Server')->has('checks'));
    }

    public function test_contact_and_rules_are_saved_logged_and_applied(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->put('/admin/parametres/site', $this->payload(['current_password' => 'faux']))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($admin)->put('/admin/parametres/site', $this->payload(['rules' => ['dispute_window_hours' => 72]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('77 123 45 67', Setting::value('site.contact_whatsapp'));
        $this->assertSame('33 800 00 00', Setting::value('site.contact_phone'));
        $this->assertSame(72, SiteSettings::rule('dispute_window_hours'));
        $this->assertTrue(SettingChange::where('summary', 'like', 'Site · Délai pour signaler%48 → 72')->exists());
        Notification::assertSentTo($admin, Notice::class);

        // Appliqué à la configuration au démarrage suivant, et partagé avec les pages publiques.
        SiteSettings::apply();
        $this->assertSame(72, config('marketplace.dispute_window_hours'));
        $this->get('/')->assertInertia(fn (Assert $p) => $p->where('site.whatsapp', '77 123 45 67')->where('site.email', 'contact@2deal.sn'));

        // Hors limites refusé.
        $this->actingAs($admin)->put('/admin/parametres/site', $this->payload(['rules' => ['unpaid_cancel_hours' => 500]]))
            ->assertSessionHasErrors('rules.unpaid_cancel_hours');
    }

    public function test_maintenance_shows_waiting_page_but_team_keeps_working(): void
    {
        Setting::put(['site.maintenance' => '1', 'site.maintenance_message' => 'Mise à jour en cours.']);

        $this->get('/catalogue')->assertStatus(503)
            ->assertInertia(fn (Assert $p) => $p->component('Maintenance')->where('message', 'Mise à jour en cours.'));
        $this->get('/connexion')->assertOk();
        $this->actingAs($this->user('acheteur'))->get('/mes-commandes')->assertStatus(503);
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk();
        $this->actingAs($this->user('admin'))->get('/catalogue')->assertOk();
    }

    public function test_closed_signup_is_refused_for_that_role_only(): void
    {
        Setting::put(['site.signup.fournisseur' => '0']);
        $form = ['name' => 'Awa Diop', 'company_name' => 'Awa Commerce', 'phone' => '771112233', 'city' => 'Dakar',
            'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1'];

        $this->post('/inscription', [...$form, 'role' => 'fournisseur', 'email' => 'awa@example.sn'])->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->post('/inscription', [...$form, 'role' => 'acheteur', 'email' => 'awa@example.sn'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_mail_server_password_is_encrypted_kept_and_applied(): void
    {
        $admin = $this->user('admin');
        $mail = ['current_password' => 'password', 'custom' => true, 'host' => 'ssl0.ovh.net', 'port' => 465, 'encryption' => 'ssl',
            'username' => 'contact@2deal.sn', 'password' => 'secret-smtp', 'from_address' => 'contact@2deal.sn', 'from_name' => 'DEAL TO DEAL'];

        $this->actingAs($admin)->put('/admin/parametres/site/e-mails', [...$mail, 'from_address' => ''])->assertSessionHasErrors('from_address');
        $this->actingAs($admin)->put('/admin/parametres/site/e-mails', $mail)->assertSessionHasNoErrors();

        $this->assertNotSame('secret-smtp', Setting::value('mail.password'));
        $this->assertSame('secret-smtp', Crypt::decryptString(Setting::value('mail.password')));
        $this->assertFalse(SettingChange::where('summary', 'like', '%secret-smtp%')->exists());

        // Champ laissé vide : le mot de passe enregistré est gardé.
        $this->actingAs($admin)->put('/admin/parametres/site/e-mails', [...$mail, 'password' => '', 'port' => 587, 'encryption' => 'tls'])->assertSessionHasNoErrors();
        $this->assertSame('secret-smtp', SiteSettings::mail('password'));

        $this->actingAs($admin)->get('/admin/parametres/site')
            ->assertInertia(fn (Assert $p) => $p->where('mail.password', '')->where('mail.password_hint', '••••smtp'));

        SiteSettings::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('ssl0.ovh.net', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('secret-smtp', config('mail.mailers.smtp.password'));
    }

    public function test_super_admin_invites_a_member_who_chooses_his_password(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/parametres/equipe', [
            'current_password' => 'password', 'name' => 'Aminata Ba', 'email' => 'Aminata@2deal.sn', 'phone' => '77 555 44 33',
        ])->assertSessionHasNoErrors();

        $member = User::where('email', 'aminata@2deal.sn')->firstOrFail();
        $this->assertSame(Role::Admin, $member->role);
        $this->assertFalse($member->isSuperAdmin());
        $this->assertSame('775554433', $member->login_phone);
        Notification::assertSentTo($member, Notice::class, fn (Notice $n) => str_contains($n->actionUrl, '/mot-de-passe/nouveau/'));
        $this->assertTrue(SettingChange::where('summary', 'Équipe · Aminata Ba ajouté')->exists());

        // Le même e-mail ou numéro ne peut pas servir deux fois.
        $this->actingAs($admin)->post('/admin/parametres/equipe', ['current_password' => 'password', 'name' => 'X', 'email' => 'acheteur@dealtodeal.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_team_rights_change_and_last_super_admin_is_protected(): void
    {
        $admin = $this->user('admin');
        $other = User::create(['role' => Role::Admin, 'name' => 'Second', 'email' => 'second@2deal.sn', 'password' => 'password', 'city' => 'Dakar']);

        $this->actingAs($admin)->patch("/admin/parametres/equipe/{$other->id}", ['current_password' => 'password', 'is_super_admin' => true])->assertSessionHasNoErrors();
        $this->assertTrue($other->fresh()->isSuperAdmin());

        // On ne change pas ses propres droits.
        $this->actingAs($admin)->patch("/admin/parametres/equipe/{$admin->id}", ['current_password' => 'password', 'is_super_admin' => false])
            ->assertSessionHasErrors('member');

        // Le second retire le premier, puis ne peut plus être retiré : dernier super administrateur actif.
        $this->actingAs($other->fresh())->patch("/admin/parametres/equipe/{$admin->id}", ['current_password' => 'password', 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($admin->fresh()->is_active);
        $this->actingAs($admin->fresh())->get('/admin')->assertRedirect('/connexion');
        $this->assertGuest();
        $third = User::create(['role' => Role::Admin, 'name' => 'Troisième', 'email' => 'trois@2deal.sn', 'password' => 'password', 'city' => 'Dakar']);
        $third->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($third)->patch("/admin/parametres/equipe/{$other->id}", ['current_password' => 'password', 'is_super_admin' => false])->assertSessionHasNoErrors();
        $this->actingAs($other->fresh())->patch("/admin/parametres/equipe/{$third->id}", ['current_password' => 'password', 'is_super_admin' => false])
            ->assertForbidden(); // n'est plus super administrateur

        // Un compte acheteur n'est pas un membre de l'équipe.
        $this->actingAs($third)->patch('/admin/parametres/equipe/'.$this->user('acheteur')->id, ['current_password' => 'password', 'is_active' => false])->assertNotFound();
    }

    public function test_mobile_messages_are_queued_in_background(): void
    {
        Queue::fake();
        $buyer = $this->user('acheteur');
        \App\Support\Notify::passwordReset($buyer, 'jeton');
        Queue::assertPushed(SendMobileMessage::class, fn (SendMobileMessage $job) => $job->userId === $buyer->id && $job->template === 'mot_de_passe' && $job->always);
    }

    public function test_production_seed_never_touches_demo_accounts(): void
    {
        // Le seeder de démonstration remettrait le mot de passe « password » : en production, il ne passe pas.
        $admin = $this->user('admin');
        $admin->forceFill(['password' => 'un-vrai-mot-de-passe'])->save();
        $this->app['env'] = 'production';
        try {
            $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('un-vrai-mot-de-passe', $admin->fresh()->password));
    }
}
