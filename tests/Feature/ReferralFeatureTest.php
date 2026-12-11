<?php

namespace Tests\Feature;

use App\Models\Orders;
use App\Models\Products;
use App\Models\ReferralCommission;
use App\Models\ReferralWithdrawal;
use App\Models\Services;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferralFeatureTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(array $overrides = []): Services
    {
        $service = new Services();
        $service->name = $overrides['name'] ?? 'Referral Test Service ' . uniqid();
        $service->category = $overrides['category'] ?? 'voucher';
        $service->description = 'Deskripsi layanan test';
        $service->image = 'default.png';
        $service->slug = $overrides['slug'] ?? 'ref-service-' . uniqid();
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        if (array_key_exists('referral_commission_type', $overrides)) {
            $service->referral_commission_type = $overrides['referral_commission_type'];
        }
        if (array_key_exists('referral_commission_value', $overrides)) {
            $service->referral_commission_value = $overrides['referral_commission_value'];
        }
        $service->save();

        return $service->fresh();
    }

    private function createProduct(Services $service, int $price = 100000): Products
    {
        $product = new Products();
        $product->item = 'Voucher 100K';
        $product->name = $service->name;
        $product->price = $price;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'V100';
        $product->save();

        return $product;
    }

    public function test_referral_schema_and_unique_user_codes_exist()
    {
        $this->assertTrue(Schema::hasColumn('users', 'referral_code'));
        $this->assertTrue(Schema::hasColumn('services', 'referral_commission_type'));
        $this->assertTrue(Schema::hasColumn('services', 'referral_commission_value'));
        $this->assertTrue(Schema::hasColumn('orders', 'referrer_id'));
        $this->assertTrue(Schema::hasColumn('orders', 'referral_code'));
        $this->assertTrue(Schema::hasTable('referral_commissions'));
        $this->assertTrue(Schema::hasTable('referral_withdrawals'));

        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        $this->assertNotEmpty($u1->referral_code);
        $this->assertNotEmpty($u2->referral_code);
        $this->assertNotEquals($u1->referral_code, $u2->referral_code);
    }

    public function test_service_referral_commission_defaults_and_admin_configuration()
    {
        $defaultService = $this->createService();
        $this->assertSame('percentage', $defaultService->referral_commission_type);
        $this->assertEquals(0.3, $defaultService->referral_commission_value);
        // 0.3% of Rp 100.000 = Rp 300
        $this->assertSame(300, $defaultService->calculateReferralCommission(100000));

        $admin = $this->adminUser();

        // Admin creates service with fixed commission defaulting to 200 when value omitted
        $createRes = $this->actingAs($admin)->post('/adminpanel/services/add', [
            'name' => 'Fixed Ref Game',
            'category' => 'voucher',
            'description' => 'Test fixed',
            'required_form' => 1,
            'form_fields' => ['User ID'],
            'active' => '1',
            'referral_commission_type' => 'fixed',
            'referral_commission_value' => '',
        ]);
        $createRes->assertRedirect('/adminpanel/services/add');

        $fixedService = Services::where('slug', 'fixed-ref-game')->firstOrFail();
        $this->assertSame('fixed', $fixedService->referral_commission_type);
        $this->assertEquals(200, $fixedService->referral_commission_value);
        $this->assertSame(200, $fixedService->calculateReferralCommission(100000));

        // Admin updates service to custom percentage
        $updateRes = $this->actingAs($admin)->post('/adminpanel/services/' . $fixedService->id . '/edit', [
            'name' => 'Fixed Ref Game',
            'category' => 'voucher',
            'description' => 'Test updated',
            'required_form' => 1,
            'form_fields' => ['User ID'],
            'active' => '1',
            'referral_commission_type' => 'percentage',
            'referral_commission_value' => '1.5',
        ]);
        $updateRes->assertRedirect('/adminpanel/services');

        $fixedService->refresh();
        $this->assertSame('percentage', $fixedService->referral_commission_type);
        $this->assertEquals(1.5, $fixedService->referral_commission_value);
        $this->assertSame(1500, $fixedService->calculateReferralCommission(100000));
    }

    public function test_referral_link_sets_cookie_and_autofills_order_pages()
    {
        $referrer = User::factory()->create();
        $serviceA = $this->createService(['name' => 'Game Alpha', 'slug' => 'game-alpha']);
        $serviceB = $this->createService(['name' => 'Game Beta', 'slug' => 'game-beta']);
        $this->createProduct($serviceA, 50000);
        $this->createProduct($serviceB, 75000);

        // Visiting /ref/{code} in lowercase normalizes & stores cookie
        $refResponse = $this->get('/ref/' . strtolower($referrer->referral_code));
        $refResponse->assertRedirect('/');
        $refResponse->assertPlainCookie(ReferralService::COOKIE_NAME, $referrer->referral_code);

        // Visiting multiple /order/{slug} pages auto-fills referral_code from cookie
        $orderPageA = $this->withUnencryptedCookie(ReferralService::COOKIE_NAME, $referrer->referral_code)
            ->get('/order/' . $serviceA->slug);
        $orderPageA->assertStatus(200);
        $orderPageA->assertSee('name="referral_code"', false);
        $orderPageA->assertSee('value="' . $referrer->referral_code . '"', false);

        $orderPageB = $this->withUnencryptedCookie(ReferralService::COOKIE_NAME, $referrer->referral_code)
            ->get('/order/' . $serviceB->slug);
        $orderPageB->assertStatus(200);
        $orderPageB->assertSee('value="' . $referrer->referral_code . '"', false);

        // Invalid referral code does not set cookie
        $invalidRes = $this->get('/ref/NOTEXIST999');
        $invalidRes->assertRedirect('/');
        $invalidRes->assertCookieMissing(ReferralService::COOKIE_NAME);
    }

    public function test_referral_check_api_validates_and_prevents_self_referral()
    {
        $referrer = User::factory()->create(['name' => 'Ref Owner']);
        $buyer = User::factory()->create();

        $validRes = $this->actingAs($buyer)->getJson('/api/referral/check?code=' . $referrer->referral_code);
        $validRes->assertStatus(200)->assertJson([
            'success' => true,
            'code' => $referrer->referral_code,
            'referrer_name' => 'Ref Owner',
        ]);

        $selfRes = $this->actingAs($referrer)->getJson('/api/referral/check?code=' . $referrer->referral_code);
        $selfRes->assertStatus(200)->assertJson([
            'success' => false,
        ]);

        $invalidRes = $this->getJson('/api/referral/check?code=NOPE123');
        $invalidRes->assertStatus(200)->assertJson([
            'success' => false,
        ]);
    }

    public function test_checkout_creates_pending_commission_and_transitions_to_available_when_completed()
    {
        $referrer = User::factory()->create();
        $buyer = User::factory()->create(['balance' => 200000]);
        $buyer->pin = bcrypt('123456');
        $buyer->save();
        $service = $this->createService([
            'referral_commission_type' => 'percentage',
            'referral_commission_value' => 0.3,
        ]);
        $product = $this->createProduct($service, 100000);

        // Self-referral rejected
        $selfAttempt = $this->actingAs($referrer)->postJson('/api/payment/make', [
            'product' => $service->name . ' - ' . $product->item,
            'pid' => $product->id,
            'item' => $product->provider_item,
            'payment_method' => 'kekowallet',
            'price' => 100000,
            'amount' => 100000,
            'fee' => 0,
            'total' => 100000,
            'phone' => '08123456789',
            'data' => ['12345'],
            'referral_code' => $referrer->referral_code,
        ]);
        $selfAttempt->assertStatus(200)->assertJson(['success' => false]);

        // Valid buyer checkout using referral code
        $orderRes = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'product' => $service->name . ' - ' . $product->item,
            'pid' => $product->id,
            'item' => $product->provider_item,
            'payment_method' => 'kekowallet',
            'price' => 100000,
            'amount' => 100000,
            'fee' => 0,
            'total' => 100000,
            'phone' => '08123456789',
            'data' => ['12345'],
            'pin' => '123456',
            'referral_code' => $referrer->referral_code,
        ]);
        $orderRes->assertStatus(200)->assertJson(['success' => true]);

        $invoice = $orderRes->json('invoice');
        $order = Orders::where('invoice', $invoice)->firstOrFail();
        $this->assertSame($referrer->id, (int) $order->referrer_id);
        $this->assertSame($referrer->referral_code, $order->referral_code);

        // Commission starts as pending while order_status is processing
        $commission = ReferralCommission::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(300, $commission->amount);
        $this->assertSame(ReferralCommission::STATUS_PENDING, $commission->status);

        $summaryBefore = ReferralService::getUserSummary($referrer);
        $this->assertSame(0, $summaryBefore['available']);
        $this->assertSame(300, $summaryBefore['pending']);

        // Admin marks order_status as completed -> commission becomes available
        $admin = $this->adminUser();
        $this->actingAs($admin)->post('/adminpanel/orders/status', [
            'type' => 'order',
            's' => 'completed',
            'id' => $order->id,
        ])
            ->assertRedirect('/adminpanel/orders');

        $commission->refresh();
        $this->assertSame(ReferralCommission::STATUS_AVAILABLE, $commission->status);
        $this->assertNotNull($commission->available_at);

        $summaryAfter = ReferralService::getUserSummary($referrer);
        $this->assertSame(300, $summaryAfter['available']);
        $this->assertSame(0, $summaryAfter['pending']);
    }

    public function test_cancelled_order_cancels_referral_commission()
    {
        $referrer = User::factory()->create();
        $service = $this->createService([
            'referral_commission_type' => 'fixed',
            'referral_commission_value' => 200,
        ]);
        $product = $this->createProduct($service, 50000);

        $order = new Orders();
        $order->invoice = 'INVCANCEL' . rand(100, 999);
        $order->user_id = 0;
        $order->referrer_id = $referrer->id;
        $order->referral_code = $referrer->referral_code;
        $order->product_id = $product->id;
        $order->quantity = 1;
        $order->data = json_encode(['user1']);
        $order->total = 50000;
        $order->fee = 0;
        $order->phone = '0811111111';
        $order->payment_method = 'QRIS';
        $order->status = 'pending';
        $order->order_status = 'pending';
        $order->save();

        $commission = ReferralCommission::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(200, $commission->amount);
        $this->assertSame(ReferralCommission::STATUS_PENDING, $commission->status);

        $order->status = 'cancelled';
        $order->order_status = 'cancelled';
        $order->save();

        $this->assertSame(ReferralCommission::STATUS_CANCELLED, $commission->fresh()->status);
    }

    public function test_user_dashboard_and_manual_withdrawal_to_bank_and_ewallet_admin_flow()
    {
        $referrer = User::factory()->create();
        $service = $this->createService([
            'referral_commission_type' => 'fixed',
            'referral_commission_value' => 200,
        ]);
        $product = $this->createProduct($service, 20000);

        // Create one completed order (available = 200) and one pending order (pending = 200)
        $completedOrder = new Orders();
        $completedOrder->invoice = 'INVAVAIL' . rand(100, 999);
        $completedOrder->user_id = 0;
        $completedOrder->referrer_id = $referrer->id;
        $completedOrder->referral_code = $referrer->referral_code;
        $completedOrder->product_id = $product->id;
        $completedOrder->quantity = 1;
        $completedOrder->data = json_encode(['111']);
        $completedOrder->total = 20000;
        $completedOrder->fee = 0;
        $completedOrder->phone = '0812345678';
        $completedOrder->payment_method = 'QRIS';
        $completedOrder->status = 'completed';
        $completedOrder->order_status = 'completed';
        $completedOrder->save();

        $pendingOrder = new Orders();
        $pendingOrder->invoice = 'INVPEND' . rand(100, 999);
        $pendingOrder->user_id = 0;
        $pendingOrder->referrer_id = $referrer->id;
        $pendingOrder->referral_code = $referrer->referral_code;
        $pendingOrder->product_id = $product->id;
        $pendingOrder->quantity = 1;
        $pendingOrder->data = json_encode(['222']);
        $pendingOrder->total = 20000;
        $pendingOrder->fee = 0;
        $pendingOrder->phone = '0812345678';
        $pendingOrder->payment_method = 'QRIS';
        $pendingOrder->status = 'pending';
        $pendingOrder->order_status = 'pending';
        $pendingOrder->save();

        // Dashboard shows referral code, link, available & pending overview
        $dashRes = $this->actingAs($referrer)->get('/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee($referrer->referral_code);
        $dashRes->assertSee('/ref/' . $referrer->referral_code);

        // Referral page shows overview
        $refPage = $this->actingAs($referrer)->get('/referral');
        $refPage->assertStatus(200);
        $refPage->assertSee($referrer->referral_code);

        // Cannot withdraw more than available (pending commission cannot be withdrawn)
        $overRes = $this->actingAs($referrer)->post('/referral/withdraw', [
            'amount' => 300,
            'method_type' => 'bank',
            'provider_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => $referrer->name,
        ]);
        $overRes->assertSessionHas('error');
        $this->assertSame(0, ReferralWithdrawal::where('user_id', $referrer->id)->count());

        // User requests withdrawal of 150 to E-WALLET
        $withdrawRes = $this->actingAs($referrer)->post('/referral/withdraw', [
            'amount' => 150,
            'method_type' => 'ewallet',
            'provider_name' => 'DANA',
            'account_number' => '081234567890',
            'account_name' => $referrer->name,
            'note' => 'Tolong proses',
        ]);
        $withdrawRes->assertRedirect('/referral');
        $withdrawRes->assertSessionHas('success');

        $withdrawal = ReferralWithdrawal::where('user_id', $referrer->id)->firstOrFail();
        $this->assertSame(ReferralWithdrawal::STATUS_PENDING, $withdrawal->status);
        $this->assertSame(50, ReferralService::getUserSummary($referrer)['available']);

        // Admin views referrals & rejects withdrawal -> restores 150 to available
        $admin = $this->adminUser();
        $adminView = $this->actingAs($admin)->get('/adminpanel/referrals');
        $adminView->assertStatus(200);
        $adminView->assertSee('DANA');
        $adminView->assertSee('081234567890');

        $rejectRes = $this->actingAs($admin)->post('/adminpanel/referrals/withdrawals/' . $withdrawal->id . '/reject', [
            'admin_note' => 'Nomor e-wallet salah',
        ]);
        $rejectRes->assertRedirect('/adminpanel/referrals');
        $this->assertSame(ReferralWithdrawal::STATUS_REJECTED, $withdrawal->fresh()->status);
        $this->assertSame(200, ReferralService::getUserSummary($referrer)['available']);

        // User requests full 200 to BANK and Admin approves
        $bankWithdraw = $this->actingAs($referrer)->post('/referral/withdraw', [
            'amount' => 200,
            'method_type' => 'bank',
            'provider_name' => 'BCA',
            'account_number' => '888999000',
            'account_name' => $referrer->name,
        ]);
        $bankWithdraw->assertRedirect('/referral');

        $bankReq = ReferralWithdrawal::where('user_id', $referrer->id)
            ->where('method_type', 'bank')
            ->firstOrFail();

        $approveRes = $this->actingAs($admin)->post('/adminpanel/referrals/withdrawals/' . $bankReq->id . '/approve', [
            'admin_note' => 'Sudah ditransfer',
        ]);
        $approveRes->assertRedirect('/adminpanel/referrals');
        $this->assertSame(ReferralWithdrawal::STATUS_APPROVED, $bankReq->fresh()->status);

        $finalSummary = ReferralService::getUserSummary($referrer);
        $this->assertSame(0, $finalSummary['available']);
        $this->assertSame(200, $finalSummary['withdrawn_approved']);
        $this->assertSame(200, $finalSummary['pending']);
    }
}
