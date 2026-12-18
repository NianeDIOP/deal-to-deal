<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Offer;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\Cart;
use App\Support\PaymentSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/parametres/paiement';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function superAdmin(): User
    {
        return User::where('email', 'admin@dealtodeal.test')->firstOrFail();
    }

    private function form(array $changes = []): array
    {
        return [...[
            'current_password' => 'password', 'provider' => 'manuel', 'mode' => 'test',
            'methods' => ['wave', 'orange_money', 'free_money', 'carte', 'livraison'], 'cod_max' => 0,
            'commission_percent' => 5, 'delivery_fee' => 2000, 'free_delivery_threshold' => 300000, 'keys' => [],
        ], ...$changes];
    }

    public function test_only_the_super_admin_opens_the_settings(): void
    {
        $admin = User::forceCreate(['name' => 'Second admin', 'email' => 'admin2@dealtodeal.test', 'password' => 'password', 'role' => Role::Admin]);
        $this->actingAs($admin)->get(self::URL)->assertForbidden();
        $this->actingAs($admin)->put(self::URL, $this->form())->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertInertia(fn (Assert $p) => $p->where('auth.user.is_super_admin', false));
        $this->actingAs(User::where('email', 'acheteur@dealtodeal.test')->first())->get(self::URL)->assertForbidden();

        // Le rôle ne se donne pas par un formulaire.
        $this->actingAs($this->superAdmin())->patch("/admin/utilisateurs/{$admin->id}", ['is_active' => true, 'is_super_admin' => true]);
        $this->assertFalse($admin->fresh()->is_super_admin);

        $this->artisan('admin:super', ['email' => 'admin2@dealtodeal.test'])->assertSuccessful();
        $this->actingAs($admin->fresh())->get(self::URL)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Settings/Payment'));
    }

    public function test_saving_needs_the_password(): void
    {
        $this->actingAs($this->superAdmin())->put(self::URL, $this->form(['current_password' => 'faux', 'delivery_fee' => 0]))
            ->assertSessionHasErrors(['current_password' => 'Mot de passe incorrect.']);
        $this->assertSame(2000, PaymentSettings::deliveryFee());
    }

    public function test_settings_change_checkout_fees_and_are_logged(): void
    {
        $this->actingAs($this->superAdmin())->put(self::URL, $this->form([
            'methods' => ['wave', 'orange_money', 'livraison'], 'cod_max' => 1000, 'commission_percent' => 7.5, 'delivery_fee' => 1500, 'free_delivery_threshold' => 0,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1500, Cart::deliveryFeeFor(5_000_000)); // jamais offerte
        $this->assertSame(0.075, PaymentSettings::commissionRate());
        $this->assertSame(5, SettingChange::count());
        Notification::assertSentTo($this->superAdmin(), Notice::class, fn (Notice $n) => in_array('Commission : 5 % → 7,5 %', $n->lines, true));

        $buyer = User::where('email', 'acheteur@dealtodeal.test')->first();
        $offer = Offer::visible()->firstOrFail();
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity]);
        $this->actingAs($buyer)->get('/commande')->assertInertia(fn (Assert $p) => $p
            ->has('paymentMethods', 3)
            ->where('paymentMethods.2.value', 'livraison')
            ->where('paymentMethods.2.available', false));

        $order = ['delivery_name' => 'A', 'delivery_phone' => '77', 'delivery_city' => 'Dakar', 'delivery_address' => 'Marché'];
        $this->actingAs($buyer)->post('/commande', [...$order, 'payment_method' => 'carte'])->assertSessionHasErrors('payment_method');
        $this->actingAs($buyer)->post('/commande', [...$order, 'payment_method' => 'livraison'])->assertSessionHasErrors('payment_method');
        $this->actingAs($buyer)->post('/commande', [...$order, 'payment_method' => 'wave'])->assertSessionHasNoErrors();
    }

    public function test_keys_are_required_encrypted_and_never_shown(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->put(self::URL, $this->form(['provider' => 'paytech']))->assertSessionHasErrors(['keys.paytech.api_key', 'keys.paytech.api_secret']);
        $this->actingAs($admin)->put(self::URL, $this->form(['mode' => 'live']))->assertSessionHasErrors('mode');

        $secret = 'sk_test_tres_secret_9876';
        $this->actingAs($admin)->put(self::URL, $this->form(['provider' => 'paytech', 'keys' => ['paytech' => ['api_key' => 'pk_test_1234', 'api_secret' => $secret]]]))->assertSessionHasNoErrors();

        $this->assertStringNotContainsString($secret, (string) Setting::where('key', 'payment.paytech.api_secret')->value('value'));
        $this->assertSame($secret, PaymentSettings::secret('paytech', 'api_secret'));
        $page = $this->actingAs($admin)->get(self::URL)->assertOk();
        $this->assertStringNotContainsString($secret, $page->getContent());
        $page->assertInertia(fn (Assert $p) => $p->where('providers.2.keys.1.hint', '•••• 9876'));
        $this->assertFalse(SettingChange::where('summary', 'like', "%{$secret}%")->exists());

        // Un champ vide garde la clé enregistrée.
        $this->actingAs($admin)->put(self::URL, $this->form(['provider' => 'paytech', 'mode' => 'live']))->assertSessionHasNoErrors();
        $this->assertSame($secret, PaymentSettings::secret('paytech', 'api_secret'));
        $this->assertSame('live', PaymentSettings::mode());
    }
}
