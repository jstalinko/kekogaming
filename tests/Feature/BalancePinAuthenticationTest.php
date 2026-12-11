<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\Products;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BalancePinAuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    private function createServiceAndProduct(int $price = 25000): array
    {
        $service = new Services();
        $service->name = 'PIN Test Game ' . uniqid();
        $service->category = 'voucher';
        $service->description = 'PIN test service';
        $service->image = 'test.png';
        $service->slug = 'pin-test-game-' . uniqid();
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        $service->save();

        $product = new Products();
        $product->item = 'Item PIN ' . $price;
        $product->name = $service->name;
        $product->price = $price;
        $product->reseller_price = $price - 2000;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'PIN-ITEM-' . uniqid();
        $product->save();

        return [$service, $product];
    }

    public function test_users_table_has_pin_column_and_pin_is_hashed_and_hidden()
    {
        $this->assertTrue(Schema::hasColumn('users', 'pin'));

        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'balance' => 50000,
        ]);

        $this->assertFalse($user->hasPin());

        $this->actingAs($user)
            ->from('/dashboard')
            ->post(route('user.pin.save'), [
                'pin' => '482910',
                'pin_confirmation' => '482910',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->hasPin());
        $this->assertNotSame('482910', $user->pin);
        $this->assertTrue($user->verifyPin('482910'));
        $this->assertFalse($user->verifyPin('000000'));
        $this->assertArrayNotHasKey('pin', $user->toArray());
    }

    public function test_dashboard_forces_pin_setup_modal_when_unset_and_hides_after_set()
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'balance' => 100000,
        ]);

        // Without PIN: forced static modal + WAJIB DIATUR badge rendered
        $beforeRes = $this->actingAs($user)->get('/dashboard');
        $beforeRes->assertStatus(200);
        $beforeRes->assertSee('id="forcePinSetupModal"', false);
        $beforeRes->assertSee('data-bs-backdrop="static"', false);
        $beforeRes->assertSee('WAJIB DIATUR');

        // Validation rejects non-6-digit or mismatched PIN
        $this->actingAs($user)->from('/dashboard')->post(route('user.pin.save'), [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])->assertRedirect('/dashboard')->assertSessionHasErrors('pin');

        $this->actingAs($user)->from('/dashboard')->post(route('user.pin.save'), [
            'pin' => '123456',
            'pin_confirmation' => '654321',
        ])->assertRedirect('/dashboard')->assertSessionHasErrors('pin');

        $this->assertFalse($user->fresh()->hasPin());

        // Valid first-time PIN setup
        $this->actingAs($user)->from('/dashboard')->post(route('user.pin.save'), [
            'pin' => '135790',
            'pin_confirmation' => '135790',
        ])->assertRedirect('/dashboard')->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->hasPin());

        // After setting PIN: forced modal is gone and PIN AKTIF is displayed
        $afterRes = $this->actingAs($user)->get('/dashboard');
        $afterRes->assertStatus(200);
        $afterRes->assertDontSee('id="forcePinSetupModal"', false);
        $afterRes->assertSee('PIN AKTIF');

        // Updating existing PIN requires current account password
        $this->actingAs($user)->from('/dashboard')->post(route('user.pin.save'), [
            'current_password' => 'wrong-password',
            'pin' => '246810',
            'pin_confirmation' => '246810',
        ])->assertRedirect('/dashboard')->assertSessionHasErrors('current_password');

        $this->assertTrue($user->fresh()->verifyPin('135790'));

        // Updating PIN with valid account password succeeds
        $this->actingAs($user)->from('/dashboard')->post(route('user.pin.save'), [
            'current_password' => 'secret123',
            'pin' => '246810',
            'pin_confirmation' => '246810',
        ])->assertRedirect('/dashboard')->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->verifyPin('246810'));
        $this->assertFalse($user->verifyPin('135790'));
    }

    public function test_balance_payment_requires_pin_setup_validates_pin_and_rate_limits_failures()
    {
        [, $product] = $this->createServiceAndProduct(25000);
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
            'balance' => 100000,
        ]);

        // Channels reports has_pin = false before PIN is set
        $this->actingAs($user)->getJson('/api/payment/channels?amount=25000')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'authenticated' => true,
                'has_pin' => false,
            ]);

        // Attempting balance payment without PIN set forces redirect to dashboard setup
        $noPinRes = $this->actingAs($user)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => PaymentGateway::BALANCE_CODE,
            'price' => 25000,
            'amount' => 25000,
            'fee' => 0,
            'total' => 25000,
            'phone' => '081234567890',
            'data' => ['12345678'],
        ]);

        $noPinRes->assertStatus(200)->assertJson([
            'success' => false,
            'pin_required' => true,
            'pin_not_set' => true,
        ]);
        $this->assertStringContainsString('/dashboard', (string) $noPinRes->json('redirect'));
        $this->assertSame(100000, (int) $user->fresh()->balance);

        // Set PIN via dashboard route
        $this->actingAs($user)->postJson(route('user.pin.save'), [
            'pin' => '778899',
            'pin_confirmation' => '778899',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $user->refresh();

        // Channels now reports has_pin = true
        $this->actingAs($user)->getJson('/api/payment/channels?amount=25000')
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'authenticated' => true,
                'has_pin' => true,
            ]);

        // Missing PIN rejected
        $missingPin = $this->actingAs($user)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => PaymentGateway::BALANCE_CODE,
            'price' => 25000,
            'amount' => 25000,
            'fee' => 0,
            'total' => 25000,
            'phone' => '081234567890',
            'data' => ['12345678'],
        ]);
        $missingPin->assertStatus(200)->assertJson([
            'success' => false,
            'pin_required' => true,
        ]);
        $this->assertSame(100000, (int) $user->fresh()->balance);

        // Wrong PIN rejected 5 times, 6th attempt rate-limited with 429
        RateLimiter::clear('balance-pin:' . $user->id);
        for ($i = 0; $i < 5; $i++) {
            $wrongRes = $this->actingAs($user)->postJson('/api/payment/make', [
                'pid' => $product->id,
                'payment_method' => PaymentGateway::BALANCE_CODE,
                'price' => 25000,
                'amount' => 25000,
                'fee' => 0,
                'total' => 25000,
                'phone' => '081234567890',
                'data' => ['12345678'],
                'pin' => '000000',
            ]);
            $wrongRes->assertStatus(200)->assertJson([
                'success' => false,
                'pin_required' => true,
                'message' => 'PIN transaksi salah.',
            ]);
        }

        $lockedRes = $this->actingAs($user)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => PaymentGateway::BALANCE_CODE,
            'price' => 25000,
            'amount' => 25000,
            'fee' => 0,
            'total' => 25000,
            'phone' => '081234567890',
            'data' => ['12345678'],
            'pin' => '778899',
        ]);
        $lockedRes->assertStatus(429)->assertJson(['success' => false]);
        $this->assertSame(100000, (int) $user->fresh()->balance);

        // Clear lockout (e.g. after cooldown or PIN update) -> valid PIN succeeds and deducts balance
        RateLimiter::clear('balance-pin:' . $user->id);

        $okRes = $this->actingAs($user)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => PaymentGateway::BALANCE_CODE,
            'price' => 25000,
            'amount' => 25000,
            'fee' => 0,
            'total' => 25000,
            'phone' => '081234567890',
            'data' => ['12345678'],
            'pin' => '778899',
        ]);
        $okRes->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_BALANCE,
        ]);
        $this->assertSame(75000, (int) $user->fresh()->balance);
    }

    public function test_manual_payment_does_not_require_pin()
    {
        [, $product] = $this->createServiceAndProduct(30000);
        $user = User::factory()->create(['balance' => 0]);

        $manual = PaymentGateway::create([
            'code' => 'MANUAL_PIN_TEST',
            'name' => 'Bank Manual Test',
            'group_name' => 'Transfer Bank',
            'mode' => PaymentGateway::MODE_MANUAL,
            'account_number' => '1234567890',
            'account_name' => 'PT Test',
            'fee_flat' => 0,
            'fee_percent' => 0,
            'min_amount' => 1000,
            'is_active' => true,
            'sort_order' => 50,
        ]);

        $res = $this->actingAs($user)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => $manual->code,
            'price' => 30000,
            'amount' => 30000,
            'fee' => 0,
            'total' => 30000,
            'phone' => '081234567890',
            'data' => ['12345678'],
        ]);

        $res->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_MANUAL,
        ]);
    }
}
