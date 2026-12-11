<?php

namespace Tests\Feature;

use App\Models\Mutasi;
use App\Models\Orders;
use App\Models\PaymentGateway;
use App\Models\Products;
use App\Models\Promo;
use App\Models\ReferralCommission;
use App\Models\Services;
use App\Models\User;
use Ibnuhalimm\LaravelTripay\Facades\Tripay;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderVoucherPromoTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(string $slugSuffix = ''): Services
    {
        $suffix = $slugSuffix ?: uniqid();
        $service = new Services();
        $service->name = 'Voucher Test Game ' . $suffix;
        $service->category = 'game';
        $service->description = 'Deskripsi test';
        $service->image = 'default.png';
        $service->slug = 'voucher-test-game-' . $suffix;
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        $service->save();

        return $service;
    }

    private function createProduct(Services $service, int $price = 50000, ?int $resellerPrice = 45000): Products
    {
        $product = new Products();
        $product->item = '100 Diamonds';
        $product->name = $service->name;
        $product->price = $price;
        $product->reseller_price = $resellerPrice;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'DM100-' . uniqid();
        $product->save();

        return $product;
    }

    private function createPromo(array $overrides = []): Promo
    {
        return Promo::create(array_merge([
            'code' => 'PROMO' . strtoupper(uniqid()),
            'type' => Promo::TYPE_NOMINAL,
            'value' => 5000,
            'quota' => 5,
            'used' => 0,
            'status' => Promo::STATUS_ACTIVE,
            'description' => 'Diskon promo test',
        ], $overrides));
    }

    public function test_admin_can_create_edit_voucher_without_resetting_used_count()
    {
        $admin = $this->adminUser();

        // Create custom nominal voucher
        $createRes = $this->actingAs($admin)->post('/adminpanel/voucher/add', [
            'code' => 'hemat5k',
            'type' => 'nominal',
            'value' => 5000,
            'quota' => 10,
            'status' => 'active',
            'desc' => 'Potongan 5rb',
        ]);
        $createRes->assertRedirect('/adminpanel/voucher');
        $createRes->assertSessionHas('success');

        $promo = Promo::findByCode('HEMAT5K');
        $this->assertNotNull($promo);
        $this->assertSame('HEMAT5K', $promo->code);
        $this->assertSame('active', $promo->status);
        $this->assertSame(0, (int) $promo->used);

        // Simulate 3 redemptions then edit voucher -> used MUST remain 3
        $promo->used = 3;
        $promo->save();

        $editRes = $this->actingAs($admin)->post('/adminpanel/voucher/' . $promo->id . '/edit', [
            'code' => 'HEMAT5K',
            'type' => 'percent',
            'value' => 15,
            'quota' => 20,
            'status' => 'inactive',
            'desc' => 'Diskon 15%',
        ]);
        $editRes->assertRedirect('/adminpanel/voucher');

        $promo->refresh();
        $this->assertSame('percent', $promo->type);
        $this->assertSame(15, (int) $promo->value);
        $this->assertSame(20, (int) $promo->quota);
        $this->assertSame(3, (int) $promo->used);
        $this->assertSame('inactive', $promo->status);

        // Percent > 99 rejected
        $invalidPercent = $this->actingAs($admin)->from('/adminpanel/voucher/add')->post('/adminpanel/voucher/add', [
            'code' => 'FREE100',
            'type' => 'percent',
            'value' => 100,
            'quota' => 5,
        ]);
        $invalidPercent->assertRedirect('/adminpanel/voucher/add')->assertSessionHasErrors('value');
    }

    public function test_order_page_renders_voucher_input_and_cek_promo_calculates_exact_discounts()
    {
        $service = $this->createService('cek');
        $product = $this->createProduct($service, 1555, 1400);
        $cheapProduct = $this->createProduct($service, 5000, 4500);

        $percentPromo = $this->createPromo([
            'code' => 'PERSEN10',
            'type' => Promo::TYPE_PERCENT,
            'value' => 10,
            'quota' => 3,
        ]);
        $nominalPromo = $this->createPromo([
            'code' => 'POTONG5K',
            'type' => Promo::TYPE_NOMINAL,
            'value' => 5000,
            'quota' => 3,
        ]);
        $inactivePromo = $this->createPromo([
            'code' => 'NONAKTIF',
            'status' => Promo::STATUS_INACTIVE,
        ]);
        $exhaustedPromo = $this->createPromo([
            'code' => 'HABIS1',
            'quota' => 1,
            'used' => 1,
        ]);

        // Order page includes voucher UI
        $orderPage = $this->get('/order/' . $service->slug);
        $orderPage->assertStatus(200);
        $orderPage->assertSee('id="promo_code"', false);
        $orderPage->assertSee('id="applyPromoBtn"', false);
        $orderPage->assertSee('id="orderSummaryBox"', false);

        // Percent discount uses deterministic floor integer math: floor(1555 * 10 / 100) = 155 -> final 1400
        $guestPercent = $this->getJson('/api/cek-promo?code=persen10&pid=' . $product->id);
        $guestPercent->assertStatus(200)->assertJson([
            'success' => true,
            'code' => 'PERSEN10',
            'type' => 'percent',
            'value' => 10,
            'original_price' => 1555,
            'discount' => 155,
            'final_price' => 1400,
        ]);

        // Logged-in reseller gets discount computed on reseller price (1400): floor(1400 * 10 / 100) = 140 -> final 1260
        $reseller = User::factory()->create(['level' => 'reseller', 'balance' => 50000]);
        $resellerPercent = $this->actingAs($reseller)->getJson('/api/cek-promo?code=PERSEN10&pid=' . $product->id);
        $resellerPercent->assertStatus(200)->assertJson([
            'success' => true,
            'original_price' => 1400,
            'discount' => 140,
            'final_price' => 1260,
        ]);

        // Nominal discount >= item price must be rejected (prevents free Rp 0 orders)
        $tooBig = $this->getJson('/api/cek-promo?code=POTONG5K&pid=' . $cheapProduct->id);
        $tooBig->assertStatus(200)->assertJson(['success' => false]);

        // Inactive & exhausted & unknown codes rejected
        $this->getJson('/api/cek-promo?code=' . $inactivePromo->code . '&pid=' . $product->id)
            ->assertStatus(200)->assertJson(['success' => false]);
        $this->getJson('/api/cek-promo?code=' . $exhaustedPromo->code . '&pid=' . $product->id)
            ->assertStatus(200)->assertJson(['success' => false]);
        $this->getJson('/api/cek-promo?code=TIDAKADA999&pid=' . $product->id)
            ->assertStatus(200)->assertJson(['success' => false]);
    }

    public function test_balance_checkout_with_voucher_deducts_discounted_price_and_respects_quota()
    {
        $service = $this->createService('bal');
        $product = $this->createProduct($service, 50000, 45000);
        $promo = $this->createPromo([
            'code' => 'SALDO10',
            'type' => Promo::TYPE_PERCENT,
            'value' => 10, // 5000 off -> 45000
            'quota' => 1,
            'used' => 0,
        ]);

        // Buyer with insufficient balance (44999 < 45000) -> rejected and promo quota NOT consumed
        $poorBuyer = User::factory()->create(['level' => 'user', 'balance' => 44999]);
        $poorBuyer->pin = bcrypt('123456');
        $poorBuyer->save();
        $poorRes = $this->actingAs($poorBuyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'discount' => 5000,
            'amount' => 45000,
            'fee' => 0,
            'total' => 45000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'pin' => '123456',
            'promo_code' => 'SALDO10',
        ]);
        $poorRes->assertStatus(200)->assertJson(['success' => false, 'message' => 'Saldo tidak cukup']);
        $this->assertSame(0, (int) $promo->fresh()->used);
        $this->assertSame(44999, (int) $poorBuyer->fresh()->balance);

        // Buyer with exact discounted balance (45000) -> succeeds!
        $buyer = User::factory()->create(['level' => 'user', 'balance' => 45000]);
        $buyer->pin = bcrypt('123456');
        $buyer->save();
        $okRes = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'discount' => 5000,
            'amount' => 45000,
            'fee' => 0,
            'total' => 45000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'pin' => '123456',
            'promo_code' => 'saldo10',
        ]);
        $okRes->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_BALANCE,
            'discount' => 5000,
            'total' => 45000,
        ]);

        $this->assertSame(0, (int) $buyer->fresh()->balance);
        $this->assertSame(1, (int) $promo->fresh()->used);

        $invoice = $okRes->json('invoice');
        $this->assertDatabaseHas('orders', [
            'invoice' => $invoice,
            'promo_id' => $promo->id,
            'promo_code' => 'SALDO10',
            'discount_amount' => 5000,
            'fee' => 0,
            'total' => 45000,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('mutasis', [
            'user_id' => $buyer->id,
            'type' => Mutasi::TYPE_OUT,
            'amount' => 45000,
        ]);

        // Second checkout with quota=1 now rejected
        $buyer2 = User::factory()->create(['level' => 'user', 'balance' => 100000]);
        $exhaustedRes = $this->actingAs($buyer2)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'discount' => 5000,
            'amount' => 45000,
            'fee' => 0,
            'total' => 45000,
            'phone' => '081234567891',
            'data' => ['654321'],
            'promo_code' => 'SALDO10',
        ]);
        $exhaustedRes->assertStatus(200)->assertJson([
            'success' => false,
            'message' => 'Kuota kode voucher sudah habis.',
        ]);
        $this->assertSame(100000, (int) $buyer2->fresh()->balance);
    }

    public function test_manual_transfer_calculates_fee_on_discounted_subtotal_renders_invoice_and_releases_quota_on_cancel()
    {
        $admin = $this->adminUser();
        $service = $this->createService('man');
        $product = $this->createProduct($service, 50000, 45000);

        $gateway = PaymentGateway::create([
            'code' => 'MANUAL_VOUCHER_TEST',
            'name' => 'Transfer BCA Voucher',
            'mode' => PaymentGateway::MODE_MANUAL,
            'group_name' => 'Transfer Bank',
            'provider' => PaymentGateway::PROVIDER_MANUAL,
            'account_number' => '1234567890',
            'account_name' => 'PT Keko',
            'fee_flat' => 1000,
            'fee_percent' => 1.0, // 1% of 40000 = 400 -> fee = 1400, total = 41400
            'min_amount' => 10000,
            'is_active' => true,
            'sort_order' => 5,
        ]);

        $promo = $this->createPromo([
            'code' => 'MANUAL10K',
            'type' => Promo::TYPE_NOMINAL,
            'value' => 10000, // 50000 - 10000 = 40000
            'quota' => 2,
            'used' => 0,
        ]);

        // Tampering attempt: attacker claims discount=20000 instead of 10000 -> rejected
        $tamperRes = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => $gateway->code,
            'price' => 50000,
            'discount' => 20000,
            'amount' => 30000,
            'fee' => 1300,
            'total' => 31300,
            'phone' => '081234567890',
            'data' => ['123456'],
            'promo_code' => 'MANUAL10K',
        ]);
        $tamperRes->assertStatus(200)->assertJson(['success' => false, 'message' => 'Discount not match']);
        $this->assertSame(0, (int) $promo->fresh()->used);

        // Valid manual checkout with exact fee on discounted subtotal (40000 * 1% + 1000 = 1400 -> total 41400)
        $res = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => $gateway->code,
            'price' => 50000,
            'discount' => 10000,
            'amount' => 40000,
            'fee' => 1400,
            'total' => 41400,
            'phone' => '081234567890',
            'data' => ['123456'],
            'promo_code' => 'MANUAL10K',
        ]);
        $res->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_MANUAL,
            'discount' => 10000,
        ]);
        $this->assertSame(1, (int) $promo->fresh()->used);

        $invoice = $res->json('invoice');
        $order = Orders::where('invoice', $invoice)->firstOrFail();
        $this->assertSame(10000, (int) $order->discount_amount);
        $this->assertSame(1400, (int) $order->fee);
        $this->assertSame(41400, (int) $order->total);

        // Payment invoice page shows original price (Rp. 50.000), discount (- Rp. 10.000), fee (Rp. 1.400), and total (Rp. 41.400)
        $paymentPage = $this->get('/payment/' . $invoice);
        $paymentPage->assertStatus(200);
        $paymentPage->assertSee('MANUAL10K');
        $paymentPage->assertSee('Rp. 50.000');
        $paymentPage->assertSee('- Rp. 10.000');
        $paymentPage->assertSee('Rp. 1.400');
        $paymentPage->assertSee('Rp. 41.400');

        // Cancelling the pending order releases promo quota back to 0
        $this->actingAs($admin)->post('/adminpanel/orders/status', [
            'type' => 'payment',
            's' => 'cancelled',
            'id' => $order->id,
        ])
            ->assertRedirect('/adminpanel/orders');
        $this->assertSame(0, (int) $promo->fresh()->used);
    }

    public function test_tripay_receives_discounted_amount_and_rolls_back_quota_on_failure_and_respects_min_amount()
    {
        config([
            'laravel-tripay.merchant_code' => 'T0001',
            'laravel-tripay.api_key' => 'test-api-key',
            'laravel-tripay.private_key' => 'test-secret-key',
        ]);

        $service = $this->createService('tp');
        $product = $this->createProduct($service, 12000, 11000);
        $expensiveProduct = $this->createProduct($service, 30000, 28000);

        $vaGateway = PaymentGateway::create([
            'code' => 'VA_VOUCHER_TEST',
            'name' => 'Test VA',
            'mode' => PaymentGateway::MODE_AUTOMATIC,
            'group_name' => 'Virtual Account',
            'provider' => PaymentGateway::PROVIDER_TRIPAY,
            'fee_flat' => 4000,
            'fee_percent' => 0,
            'min_amount' => 10000,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $promo = $this->createPromo([
            'code' => 'TP5K',
            'type' => Promo::TYPE_NOMINAL,
            'value' => 5000,
            'quota' => 2,
            'used' => 0,
        ]);

        // 12000 - 5000 = 7000 < min_amount 10000 -> rejected before hitting TriPay
        $belowMin = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => $vaGateway->code,
            'price' => 12000,
            'discount' => 5000,
            'amount' => 7000,
            'fee' => 4000,
            'total' => 11000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'promo_code' => 'TP5K',
        ]);
        $belowMin->assertStatus(200)->assertJson(['success' => false]);
        $this->assertStringContainsString('Minimal transaksi', (string) $belowMin->json('message'));
        $this->assertSame(0, (int) $promo->fresh()->used);

        // If TriPay createTransaction fails, reserved quota must be rolled back
        Tripay::shouldReceive('createTransaction')->once()->andReturn((object) [
            'success' => false,
            'message' => 'Gateway error',
        ]);

        $failRes = $this->postJson('/api/payment/make', [
            'pid' => $expensiveProduct->id,
            'payment_method' => $vaGateway->code,
            'price' => 30000,
            'discount' => 5000,
            'amount' => 25000,
            'fee' => 4000,
            'total' => 29000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'promo_code' => 'TP5K',
        ]);
        $failRes->assertStatus(200)->assertJson(['success' => false]);
        $this->assertSame(0, (int) $promo->fresh()->used);

        // On TriPay success, amount & order_items[0].price MUST equal discounted subtotal (25000)
        Tripay::shouldReceive('createTransaction')
            ->once()
            ->withArgs(function (array $params) {
                return (int) $params['amount'] === 25000
                    && (int) $params['order_items'][0]['price'] === 25000;
            })
            ->andReturn((object) [
                'success' => true,
                'data' => (object) [
                    'reference' => 'DEV-VOUCHER-REF-1',
                    'amount' => 29000,
                    'total_fee' => 4000,
                ],
            ]);

        $okRes = $this->postJson('/api/payment/make', [
            'pid' => $expensiveProduct->id,
            'payment_method' => $vaGateway->code,
            'price' => 30000,
            'discount' => 5000,
            'amount' => 25000,
            'fee' => 4000,
            'total' => 29000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'promo_code' => 'TP5K',
        ]);
        $okRes->assertStatus(200)->assertJson(['success' => true, 'discount' => 5000]);
        $this->assertSame(1, (int) $promo->fresh()->used);

        $this->assertDatabaseHas('orders', [
            'invoice' => $okRes->json('invoice'),
            'promo_id' => $promo->id,
            'promo_code' => 'TP5K',
            'discount_amount' => 5000,
            'fee' => 4000,
            'total' => 29000,
        ]);

        // Signed TriPay EXPIRED webhook releases reserved promo quota back to 0
        $expiredPayload = json_encode([
            'reference' => 'DEV-VOUCHER-REF-1',
            'merchant_ref' => $okRes->json('invoice'),
            'status' => 'EXPIRED',
            'is_closed_payment' => 1,
        ]);
        $expiredSig = hash_hmac('sha256', $expiredPayload, 'test-secret-key');
        $this->call('POST', '/api/payment/callback', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CALLBACK_SIGNATURE' => $expiredSig,
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
        ], $expiredPayload)->assertStatus(200)->assertJson(['success' => true]);

        $this->assertSame(0, (int) $promo->fresh()->used);
    }

    public function test_referral_commission_uses_net_discounted_amount_when_voucher_applied()
    {
        $referrer = User::factory()->create(['level' => 'user']);
        $buyer = User::factory()->create(['level' => 'user', 'balance' => 100000]);
        $buyer->pin = bcrypt('123456');
        $buyer->save();

        $service = $this->createService('refv');
        $service->referral_commission_type = Services::REFERRAL_TYPE_PERCENTAGE;
        $service->referral_commission_value = 10; // 10%
        $service->save();

        $product = $this->createProduct($service, 100000, 95000);
        $promo = $this->createPromo([
            'code' => 'REFDIS20',
            'type' => Promo::TYPE_PERCENT,
            'value' => 20, // 20000 off -> net paid 80000
            'quota' => 5,
        ]);

        $res = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 100000,
            'discount' => 20000,
            'amount' => 80000,
            'fee' => 0,
            'total' => 80000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'pin' => '123456',
            'promo_code' => $promo->code,
            'referral_code' => $referrer->referral_code,
        ]);
        $res->assertStatus(200)->assertJson(['success' => true]);

        $order = Orders::where('invoice', $res->json('invoice'))->firstOrFail();
        $commission = ReferralCommission::where('order_id', $order->id)->firstOrFail();

        // 10% of net discounted amount (80000) = 8000 (not 10000)
        $this->assertSame(80000, (int) $commission->order_amount);
        $this->assertSame(8000, (int) $commission->amount);
    }
}
