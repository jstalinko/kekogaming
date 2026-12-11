<?php

namespace Tests\Feature;

use App\Models\Mutasi;
use App\Models\Orders;
use App\Models\PaymentGateway;
use App\Models\Products;
use App\Models\Services;
use App\Models\User;
use Ibnuhalimm\LaravelTripay\Facades\Tripay;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentGatewayFeatureTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(string $slug = null): Services
    {
        $service = new Services();
        $service->name = 'Payment Test Service ' . uniqid();
        $service->category = 'voucher';
        $service->description = 'Deskripsi test';
        $service->image = 'test.png';
        $service->slug = $slug ?? 'pay-test-' . uniqid();
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        $service->save();

        return $service;
    }

    private function createProduct(Services $service, int $price = 50000, ?int $resellerPrice = null): Products
    {
        $product = new Products();
        $product->item = 'Item ' . $price;
        $product->name = $service->name;
        $product->price = $price;
        $product->reseller_price = $resellerPrice;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'CODE-' . uniqid();
        $product->save();

        return $product;
    }

    public function test_payment_gateways_schema_and_builtin_balance_gateway_seeded()
    {
        $this->assertTrue(Schema::hasTable('payment_gateways'));

        $balance = PaymentGateway::where('code', PaymentGateway::BALANCE_CODE)->first();
        $this->assertNotNull($balance);
        $this->assertTrue($balance->isBalance());
        $this->assertTrue($balance->is_active);
    }

    public function test_non_admin_cannot_manage_payment_gateways()
    {
        $user = User::factory()->create(['level' => 'user']);
        $balance = PaymentGateway::where('code', PaymentGateway::BALANCE_CODE)->firstOrFail();

        $this->actingAs($user)->get('/adminpanel/payments')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/payments/add', ['code' => 'HACK', 'name' => 'Hack'])->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/payments/sync-tripay')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/payments/' . $balance->id . '/toggle')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/payments/' . $balance->id . '/delete')->assertRedirect('/?wtf');
    }

    public function test_admin_can_crud_manual_payment_gateway_and_cannot_delete_balance_gateway()
    {
        $admin = $this->adminUser();

        // Validation: manual gateway requires account_number or qr_image
        $invalidRes = $this->actingAs($admin)->from('/adminpanel/payments/add')->post('/adminpanel/payments/add', [
            'code' => 'MANUAL_EMPTY',
            'name' => 'No Destination',
            'group_name' => 'Transfer Bank',
        ]);
        $invalidRes->assertRedirect('/adminpanel/payments/add');
        $invalidRes->assertSessionHas('error');

        // Create manual bank transfer gateway
        $createRes = $this->actingAs($admin)->post('/adminpanel/payments/add', [
            'code' => 'manual_bca_test',
            'name' => 'Transfer Bank BCA',
            'group_name' => 'Transfer Bank',
            'account_number' => '1234567890',
            'account_name' => 'PT BeliItem',
            'fee_flat' => 1000,
            'fee_percent' => 0,
            'min_amount' => 10000,
            'instructions' => "Buka BCA Mobile\nTransfer sesuai total tagihan",
            'sort_order' => 5,
            'is_active' => '1',
        ]);
        $createRes->assertRedirect('/adminpanel/payments');
        $createRes->assertSessionHas('success');

        $gw = PaymentGateway::where('code', 'MANUAL_BCA_TEST')->firstOrFail();
        $this->assertTrue($gw->isManual());
        $this->assertSame('1234567890', $gw->account_number);
        $this->assertSame(1000, $gw->fee_flat);
        $this->assertCount(2, $gw->instructionSteps());

        // Index page displays the gateway
        $indexRes = $this->actingAs($admin)->get('/adminpanel/payments');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Transfer Bank BCA');
        $indexRes->assertSee('MANUAL_BCA_TEST');
        $indexRes->assertSee('Sync dari TriPay');

        // Toggle inactive then active
        $this->actingAs($admin)->post('/adminpanel/payments/' . $gw->id . '/toggle')
            ->assertRedirect('/adminpanel/payments');
        $this->assertFalse($gw->fresh()->is_active);

        $this->actingAs($admin)->post('/adminpanel/payments/' . $gw->id . '/toggle')
            ->assertRedirect('/adminpanel/payments');
        $this->assertTrue($gw->fresh()->is_active);

        // Update manual gateway with QRIS image upload
        $qrUpload = UploadedFile::fake()->image('qris-manual.png', 200, 200);
        $updateRes = $this->actingAs($admin)->post('/adminpanel/payments/' . $gw->id . '/edit', [
            'code' => 'MANUAL_BCA_TEST',
            'name' => 'Transfer BCA Updated',
            'group_name' => 'Transfer Bank',
            'account_number' => '9988776655',
            'account_name' => 'PT BeliItem Updated',
            'fee_flat' => 500,
            'fee_percent' => 0,
            'min_amount' => 10000,
            'qr_image' => $qrUpload,
            'is_active' => '1',
        ]);
        $updateRes->assertRedirect('/adminpanel/payments');

        $gw->refresh();
        $this->assertSame('Transfer BCA Updated', $gw->name);
        $this->assertSame('9988776655', $gw->account_number);
        $this->assertNotNull($gw->qr_image);
        $uploadedFullPath = public_path($gw->qr_image);
        $this->assertTrue(File::exists($uploadedFullPath));

        // Delete manual gateway also removes uploaded image
        $this->actingAs($admin)->post('/adminpanel/payments/' . $gw->id . '/delete')
            ->assertRedirect('/adminpanel/payments');
        $this->assertDatabaseMissing('payment_gateways', ['id' => $gw->id]);
        $this->assertFalse(File::exists($uploadedFullPath));

        // Built-in balance gateway cannot be deleted
        $balance = PaymentGateway::where('code', PaymentGateway::BALANCE_CODE)->firstOrFail();
        $delBalance = $this->actingAs($admin)->post('/adminpanel/payments/' . $balance->id . '/delete');
        $delBalance->assertRedirect('/adminpanel/payments');
        $delBalance->assertSessionHas('error');
        $this->assertDatabaseHas('payment_gateways', ['code' => PaymentGateway::BALANCE_CODE]);
    }

    public function test_admin_can_sync_tripay_channels_into_database_without_duplicates()
    {
        $admin = $this->adminUser();

        config([
            'laravel-tripay.merchant_code' => 'T0001',
            'laravel-tripay.api_key' => 'test-api-key',
            'laravel-tripay.private_key' => 'test-private-key',
        ]);

        $mockChannels1 = (object) [
            'success' => true,
            'data' => [
                (object) [
                    'code' => 'BRIVA_SYNC',
                    'name' => 'BRI Virtual Account',
                    'group' => 'Virtual Account',
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/briva.png',
                    'total_fee' => (object) ['flat' => 4250, 'percent' => 0],
                    'minimum_amount' => 10000,
                    'maximum_amount' => 50000000,
                    'active' => true,
                ],
                (object) [
                    'code' => 'QRIS_SYNC',
                    'name' => 'QRIS',
                    'group' => 'E-Wallet',
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/qris.png',
                    'total_fee' => (object) ['flat' => 750, 'percent' => 0.7],
                    'minimum_amount' => 1000,
                    'maximum_amount' => 5000000,
                    'active' => true,
                ],
            ],
        ];

        Tripay::shouldReceive('paymentChannels')->once()->andReturn($mockChannels1);

        $sync1 = $this->actingAs($admin)->post('/adminpanel/payments/sync-tripay');
        $sync1->assertRedirect('/adminpanel/payments');
        $sync1->assertSessionHas('success', 'Sync TriPay berhasil: 2 metode ditambahkan, 0 diperbarui.');

        $this->assertDatabaseHas('payment_gateways', [
            'code' => 'BRIVA_SYNC',
            'mode' => PaymentGateway::MODE_AUTOMATIC,
            'provider' => PaymentGateway::PROVIDER_TRIPAY,
            'fee_flat' => 4250,
            'min_amount' => 10000,
        ]);

        // Re-sync with updated fee -> updates existing rows, zero duplicates
        $mockChannels2 = (object) [
            'success' => true,
            'data' => [
                (object) [
                    'code' => 'BRIVA_SYNC',
                    'name' => 'BRI Virtual Account Updated',
                    'group' => 'Virtual Account',
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/briva.png',
                    'total_fee' => (object) ['flat' => 4500, 'percent' => 0],
                    'minimum_amount' => 10000,
                    'maximum_amount' => 50000000,
                    'active' => true,
                ],
            ],
        ];

        Tripay::shouldReceive('paymentChannels')->once()->andReturn($mockChannels2);

        $sync2 = $this->actingAs($admin)->post('/adminpanel/payments/sync-tripay');
        $sync2->assertRedirect('/adminpanel/payments');
        $sync2->assertSessionHas('success', 'Sync TriPay berhasil: 0 metode ditambahkan, 1 diperbarui.');

        $this->assertSame(1, PaymentGateway::where('code', 'BRIVA_SYNC')->count());
        $this->assertSame(4500, PaymentGateway::where('code', 'BRIVA_SYNC')->first()->fee_flat);
    }

    public function test_channels_api_shows_balance_only_when_logged_in_and_filters_by_active_and_amount()
    {
        PaymentGateway::create([
            'code' => 'AUTO_VA',
            'name' => 'Auto VA',
            'mode' => PaymentGateway::MODE_AUTOMATIC,
            'group_name' => 'Virtual Account',
            'provider' => PaymentGateway::PROVIDER_TRIPAY,
            'fee_flat' => 4000,
            'fee_percent' => 0,
            'min_amount' => 10000,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        PaymentGateway::create([
            'code' => 'MANUAL_DANA',
            'name' => 'DANA Manual',
            'mode' => PaymentGateway::MODE_MANUAL,
            'group_name' => 'E-Wallet',
            'provider' => PaymentGateway::PROVIDER_MANUAL,
            'account_number' => '08123456789',
            'account_name' => 'Admin Store',
            'fee_flat' => 0,
            'fee_percent' => 0,
            'min_amount' => 1000,
            'is_active' => true,
            'sort_order' => 20,
        ]);

        PaymentGateway::create([
            'code' => 'INACTIVE_PAY',
            'name' => 'Inactive Method',
            'mode' => PaymentGateway::MODE_MANUAL,
            'group_name' => 'Transfer Bank',
            'provider' => PaymentGateway::PROVIDER_MANUAL,
            'account_number' => '111',
            'is_active' => false,
            'sort_order' => 30,
        ]);

        // Guest: does NOT see kekowallet or inactive gateway
        $guestRes = $this->getJson('/api/payment/channels?amount=20000');
        $guestRes->assertStatus(200)->assertJson(['success' => true, 'authenticated' => false]);
        $guestCodes = array_column($guestRes->json('data'), 'code');
        $this->assertNotContains('kekowallet', $guestCodes);
        $this->assertNotContains('INACTIVE_PAY', $guestCodes);
        $this->assertContains('AUTO_VA', $guestCodes);
        $this->assertContains('MANUAL_DANA', $guestCodes);

        // Low amount (5000): AUTO_VA (min 10000) is filtered out
        $lowAmountRes = $this->getJson('/api/payment/channels?amount=5000');
        $lowCodes = array_column($lowAmountRes->json('data'), 'code');
        $this->assertNotContains('AUTO_VA', $lowCodes);
        $this->assertContains('MANUAL_DANA', $lowCodes);

        // Logged-in user: DOES see kekowallet with exact balance
        $user = User::factory()->create(['balance' => 175000]);
        $authRes = $this->actingAs($user)->getJson('/api/payment/channels?amount=20000');
        $authRes->assertStatus(200)->assertJson([
            'success' => true,
            'authenticated' => true,
            'user_balance' => 175000,
        ]);
        $authCodes = array_column($authRes->json('data'), 'code');
        $this->assertContains('kekowallet', $authCodes);
        $this->assertContains('AUTO_VA', $authCodes);
        $this->assertContains('MANUAL_DANA', $authCodes);
    }

    public function test_balance_payment_security_login_only_tamper_resistance_and_atomic_deduction()
    {
        $service = $this->createService();
        $product = $this->createProduct($service, 50000, 45000);
        $buyer = User::factory()->create(['balance' => 60000, 'level' => 'user']);
        $buyer->pin = bcrypt('123456');
        $buyer->save();
        $poorBuyer = User::factory()->create(['balance' => 10000, 'level' => 'user']);
        $poorBuyer->pin = bcrypt('123456');
        $poorBuyer->save();
        $reseller = User::factory()->create(['balance' => 50000, 'level' => 'reseller']);
        $reseller->pin = bcrypt('123456');
        $reseller->save();

        // 1. Guest cannot pay with balance
        $guestAttempt = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 50000,
            'fee' => 0,
            'total' => 50000,
            'phone' => '081234567890',
            'data' => ['123456'],
        ]);
        $guestAttempt->assertStatus(200)->assertJson([
            'success' => false,
            'message' => 'Login required for this payment method',
        ]);

        // 2. Tampering attack: attacker sends amount=1 instead of 50000 -> MUST BE REJECTED
        $tamperAmount = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 1,
            'fee' => 0,
            'total' => 50000,
            'phone' => '081234567890',
            'data' => ['123456'],
        ]);
        $tamperAmount->assertStatus(200)->assertJson(['success' => false]);
        $this->assertSame(60000, (int) $buyer->fresh()->balance);

        // 3. Tampering attack: negative fee -> MUST BE REJECTED
        $tamperFee = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 50000,
            'fee' => -49000,
            'total' => 1000,
            'phone' => '081234567890',
            'data' => ['123456'],
        ]);
        $tamperFee->assertStatus(200)->assertJson(['success' => false]);
        $this->assertSame(60000, (int) $buyer->fresh()->balance);

        // 4. Insufficient balance -> rejected & balance unchanged
        $poorAttempt = $this->actingAs($poorBuyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 50000,
            'fee' => 0,
            'total' => 50000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'pin' => '123456',
        ]);
        $poorAttempt->assertStatus(200)->assertJson(['success' => false, 'message' => 'Saldo tidak cukup']);
        $this->assertSame(10000, (int) $poorBuyer->fresh()->balance);

        // 5. Valid logged-in user balance checkout -> atomically deducts 50000, creates mutasi & order
        $validRes = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 50000,
            'fee' => 0,
            'total' => 50000,
            'phone' => '081234567890',
            'data' => ['123456'],
            'pin' => '123456',
        ]);
        $validRes->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_BALANCE,
        ]);

        $this->assertSame(10000, (int) $buyer->fresh()->balance);
        $invoice = $validRes->json('invoice');
        $this->assertDatabaseHas('orders', [
            'invoice' => $invoice,
            'user_id' => $buyer->id,
            'payment_method' => 'kekowallet',
            'total' => 50000,
            'fee' => 0,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('mutasis', [
            'user_id' => $buyer->id,
            'type' => Mutasi::TYPE_OUT,
            'amount' => 50000,
            'status' => Mutasi::STATUS_SUCCESS,
        ]);

        // Payment page renders balance confirmation cleanly
        $this->actingAs($buyer)->get('/payment/' . $invoice)
            ->assertStatus(200)
            ->assertSee('Saldo Akun')
            ->assertSee('Rp. 50.000');

        // 6. Reseller pays effectiveResellerPrice (45000)
        $resellerRes = $this->actingAs($reseller)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 45000,
            'amount' => 45000,
            'fee' => 0,
            'total' => 45000,
            'phone' => '081234567890',
            'data' => ['777888'],
            'pin' => '123456',
        ]);
        $resellerRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(5000, (int) $reseller->fresh()->balance);

        // 7. Disabled balance gateway blocks checkout
        PaymentGateway::where('code', PaymentGateway::BALANCE_CODE)->update(['is_active' => false]);
        $disabledAttempt = $this->actingAs($buyer)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'kekowallet',
            'price' => 50000,
            'amount' => 50000,
            'fee' => 0,
            'total' => 50000,
            'phone' => '081234567890',
            'data' => ['123456'],
        ]);
        $disabledAttempt->assertStatus(200)->assertJson(['success' => false]);
    }

    public function test_manual_transfer_checkout_invoice_page_and_callback_protection()
    {
        $service = $this->createService();
        $product = $this->createProduct($service, 40000);

        PaymentGateway::create([
            'code' => 'MANUAL_MANDIRI',
            'name' => 'Transfer Bank Mandiri',
            'mode' => PaymentGateway::MODE_MANUAL,
            'group_name' => 'Transfer Bank',
            'provider' => PaymentGateway::PROVIDER_MANUAL,
            'account_number' => '1440012345678',
            'account_name' => 'PT BeliItem Jaya',
            'fee_flat' => 1500,
            'fee_percent' => 0,
            'min_amount' => 10000,
            'instructions' => "Buka Livin by Mandiri\nTransfer tepat sesuai nominal",
            'is_active' => true,
        ]);

        // Tampering fee to 0 when server fee is 1500 -> rejected
        $tamperFee = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'MANUAL_MANDIRI',
            'price' => 40000,
            'amount' => 40000,
            'fee' => 0,
            'total' => 40000,
            'phone' => '081299988877',
            'data' => ['999000'],
        ]);
        $tamperFee->assertStatus(200)->assertJson(['success' => false, 'message' => 'Total not match']);

        // Valid manual checkout
        $res = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'MANUAL_MANDIRI',
            'price' => 40000,
            'amount' => 40000,
            'fee' => 1500,
            'total' => 41500,
            'phone' => '081299988877',
            'data' => ['999000'],
        ]);
        $res->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_MANUAL,
        ]);

        $invoice = $res->json('invoice');
        $order = Orders::where('invoice', $invoice)->firstOrFail();
        $this->assertSame('MANUAL-' . $invoice, $order->reference);
        $this->assertSame(41500, (int) $order->total);
        $this->assertSame(1500, (int) $order->fee);
        $this->assertSame('pending', $order->status);

        // Invoice page renders manual transfer details without needing TriPay
        $paymentPage = $this->get('/payment/' . $invoice);
        $paymentPage->assertStatus(200);
        $paymentPage->assertSee('MANUAL TRANSFER');
        $paymentPage->assertSee('Transfer Bank Mandiri');
        $paymentPage->assertSee('1440012345678');
        $paymentPage->assertSee('PT BeliItem Jaya');
        $paymentPage->assertSee('Rp. 41.500');
        $paymentPage->assertSee('Buka Livin by Mandiri');

        // Local check/detail APIs work cleanly for MANUAL-* references
        $this->getJson('/api/payment/detail/' . $order->reference)
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->getJson('/api/payment/check/' . $order->reference)
            ->assertStatus(200)
            ->assertJson(['success' => false, 'payment_status' => 'pending']);

        // TriPay webhook CANNOT spoof-approve a MANUAL-* order even with valid HMAC signature
        config(['laravel-tripay.private_key' => 'test-secret-key']);
        $payload = json_encode([
            'reference' => $order->reference,
            'merchant_ref' => $order->invoice,
            'status' => 'PAID',
            'is_closed_payment' => 1,
        ]);
        $validSig = hash_hmac('sha256', $payload, 'test-secret-key');

        $spoofRes = $this->call('POST', '/api/payment/callback', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => $validSig,
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $spoofRes->assertStatus(200)->assertJson(['success' => false]);
        $this->assertSame('pending', $order->fresh()->status);

        // Admin marks manual payment as completed -> transitions order_status to processing
        $admin = $this->adminUser();
        $this->actingAs($admin)->post('/adminpanel/orders/status', [
            'type' => 'payment',
            's' => 'completed',
            'id' => $order->id,
        ])
            ->assertRedirect('/adminpanel/orders');

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('processing', $order->order_status);

        // Local check API now reports paid
        $this->getJson('/api/payment/check/' . $order->reference)
            ->assertStatus(200)
            ->assertJson(['success' => true, 'payment_status' => 'completed']);
    }

    public function test_automatic_tripay_checkout_and_signed_callback_flow()
    {
        config([
            'laravel-tripay.merchant_code' => 'T0001',
            'laravel-tripay.api_key' => 'test-api-key',
            'laravel-tripay.private_key' => 'test-secret-key',
        ]);

        $service = $this->createService();
        $product = $this->createProduct($service, 30000);

        PaymentGateway::create([
            'code' => 'QRIS_AUTO',
            'name' => 'QRIS Otomatis',
            'mode' => PaymentGateway::MODE_AUTOMATIC,
            'group_name' => 'E-Wallet',
            'provider' => PaymentGateway::PROVIDER_TRIPAY,
            'fee_flat' => 750,
            'fee_percent' => 0.7,
            'min_amount' => 1000,
            'is_active' => true,
        ]);

        // Expected fee = round(750 + 30000 * 0.7 / 100) = 960; total = 30960
        Tripay::shouldReceive('createTransaction')->once()->andReturn((object) [
            'success' => true,
            'data' => (object) [
                'reference' => 'T1234567890AUTO',
                'amount' => 30960,
                'total_fee' => 960,
            ],
        ]);

        $res = $this->postJson('/api/payment/make', [
            'pid' => $product->id,
            'payment_method' => 'QRIS_AUTO',
            'price' => 30000,
            'amount' => 30000,
            'fee' => 960,
            'total' => 30960,
            'phone' => '081200011122',
            'data' => ['ACC123'],
        ]);

        $res->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_AUTOMATIC,
        ]);

        $invoice = $res->json('invoice');
        $order = Orders::where('invoice', $invoice)->firstOrFail();
        $this->assertSame('T1234567890AUTO', $order->reference);
        $this->assertSame('pending', $order->status);

        // Callback with invalid signature -> rejected
        config(['laravel-tripay.private_key' => 'test-secret-key']);
        $payload = json_encode([
            'reference' => 'T1234567890AUTO',
            'merchant_ref' => $invoice,
            'status' => 'PAID',
            'is_closed_payment' => 1,
        ]);

        $badSigRes = $this->call('POST', '/api/payment/callback', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => 'wrong-signature',
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $badSigRes->assertStatus(200)->assertJson(['success' => false, 'message' => 'Invalid Signature']);
        $this->assertSame('pending', $order->fresh()->status);

        // Callback with valid HMAC signature -> marks order completed
        $validSig = hash_hmac('sha256', $payload, 'test-secret-key');
        $goodSigRes = $this->call('POST', '/api/payment/callback', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => $validSig,
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $goodSigRes->assertStatus(200)->assertJson(['success' => true, 'message' => 'Order paid']);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('processing', $order->fresh()->order_status);

        // Duplicate callback -> idempotently rejected
        $dupSigRes = $this->call('POST', '/api/payment/callback', [], [], [], [
            'HTTP_X_CALLBACK_SIGNATURE' => $validSig,
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $dupSigRes->assertStatus(200)->assertJson(['success' => false, 'message' => 'Order not found or already paid']);
    }

    public function test_real_browser_cookie_session_sees_kekowallet_on_channels_and_can_checkout()
    {
        $service = $this->createService();
        $product = $this->createProduct($service, 20000);
        $user = User::factory()->create([
            'email' => 'real-cookie-user@example.com',
            'password' => bcrypt('secret123'),
            'level' => 'user',
            'balance' => 150000,
        ]);
        $user->pin = bcrypt('654321');
        $user->save();

        // Log in via real HTTP POST /auth/login (no actingAs) to get real encrypted session cookie
        $loginRes = $this->post('/auth/login', [
            'email' => 'real-cookie-user@example.com',
            'password' => 'secret123',
        ]);
        $loginRes->assertRedirect('dashboard');

        $sessionCookieName = config('session.cookie');
        $rawCookie = collect($loginRes->headers->getCookies())
            ->first(fn ($c) => $c->getName() === $sessionCookieName);
        $this->assertNotNull($rawCookie, 'Expected real encrypted session cookie from login');

        // Reset in-memory auth guard so request MUST authenticate via the encrypted cookie + StartSession
        auth()->forgetGuards();

        $channelsRes = $this->withUnencryptedCookie($sessionCookieName, $rawCookie->getValue())
            ->getJson('/api/payment/channels?amount=20000');

        $channelsRes->assertStatus(200)->assertJson([
            'success' => true,
            'authenticated' => true,
            'user_balance' => 150000,
        ]);
        $codes = array_column($channelsRes->json('data'), 'code');
        $this->assertContains('kekowallet', $codes);

        // Also verify real cookie checkout works with kekowallet
        auth()->forgetGuards();

        $checkoutRes = $this->withUnencryptedCookie($sessionCookieName, $rawCookie->getValue())
            ->postJson('/api/payment/make', [
                'pid' => $product->id,
                'payment_method' => 'kekowallet',
                'price' => 20000,
                'amount' => 20000,
                'fee' => 0,
                'total' => 20000,
                'phone' => '081234567890',
                'data' => ['123456'],
                'pin' => '654321',
            ]);

        $checkoutRes->assertStatus(200)->assertJson([
            'success' => true,
            'payment_mode' => PaymentGateway::MODE_BALANCE,
        ]);
        $this->assertSame(130000, (int) $user->fresh()->balance);
    }
}
