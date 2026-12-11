<?php

namespace Tests\Feature;

use App\Models\Mutasi;
use App\Models\Orders;
use App\Models\PaymentGateway;
use App\Models\Posts;
use App\Models\Products;
use App\Models\Promo;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityIncidentRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createUser(string $level = 'user', int $balance = 0, ?string $email = null, ?string $phone = null): User
    {
        $suffix = uniqid();
        $user = new User();
        $user->name = 'Security Test ' . $suffix;
        $user->email = $email ?? 'sec-' . $suffix . '@example.com';
        $user->phone = $phone ?? '0812' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        $user->password = Hash::make('secret123');
        $user->level = $level;
        $user->balance = $balance;
        $user->apikey = 'sec-key-' . $suffix;
        $user->save();

        return $user;
    }

    private function createServiceAndProduct(): array
    {
        $service = new Services();
        $service->name = 'Sec Test Game ' . uniqid();
        $service->category = 'game';
        $service->description = 'Security test service';
        $service->image = 'test.png';
        $service->slug = 'sec-test-game-' . uniqid();
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        $service->save();

        $product = new Products();
        $product->item = '100 Diamonds';
        $product->name = $service->name;
        $product->price = 25000;
        $product->reseller_price = 23000;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'SEC-ITEM-' . uniqid();
        $product->save();

        return [$service, $product];
    }

    private function createOrder(Products $product, int $userId = 0, array $overrides = []): Orders
    {
        $order = new Orders();
        $order->invoice = $overrides['invoice'] ?? ('INVSEC' . strtoupper(substr(uniqid(), -6)));
        $order->user_id = $userId;
        $order->product_id = $product->id;
        $order->quantity = 1;
        $order->data = json_encode(['12345678', '1234']);
        $order->total = 25000;
        $order->status = $overrides['status'] ?? 'completed';
        $order->payment_method = $overrides['payment_method'] ?? PaymentGateway::BALANCE_CODE;
        $order->order_status = $overrides['order_status'] ?? 'completed';
        $order->phone = $overrides['phone'] ?? '081234567890';
        $order->reference = $overrides['reference'] ?? ('KEKOWALLET' . $order->invoice);
        $order->fee = 0;
        $order->trxid = $overrides['trxid'] ?? ('TRXSEC' . uniqid());
        $order->note = $overrides['note'] ?? 'VOUCHER-PIN-9999-SECRET';
        $order->save();

        return $order;
    }

    public function test_deposit_confirm_endpoint_returns_404_and_never_credits_balance()
    {
        $attacker = $this->createUser('user', 0);

        $pending = Mutasi::create([
            'user_id' => $attacker->id,
            'type' => Mutasi::TYPE_IN,
            'amount' => 5000000,
            'unique_code' => 111,
            'total_transfer' => 5000111,
            'sender_name' => 'Attacker',
            'description' => 'Deposit saldo Rp. 5.000.000 (QRIS - A/N Attacker)',
            'status' => Mutasi::STATUS_PENDING,
        ]);

        $sig = md5($pending->id . 'xdroid');
        $response = $this->get('/api/deposit-confirm?id=' . $pending->id . '&signature=' . $sig);

        $response->assertStatus(404);

        $pending->refresh();
        $attacker->refresh();
        $this->assertSame(Mutasi::STATUS_PENDING, $pending->status);
        $this->assertSame(0, (int) $attacker->balance);
    }

    public function test_guests_and_regular_users_are_blocked_from_provider_and_orders_apis()
    {
        $regularUser = $this->createUser('user');
        $admin = $this->adminUser();

        $protectedGetRoutes = [
            '/api/profile',
            '/api/services/game-streaming',
            '/api/services/prepaid',
            '/api/services/postpaid',
            '/api/services/sosmed',
        ];

        // --- Guest checks ---
        $this->get('/api/orders')->assertStatus(404);
        $this->get('/api/services/refresh-game')->assertStatus(405);

        foreach ($protectedGetRoutes as $uri) {
            $this->get($uri)->assertRedirect(route('auth.login'));
            $this->getJson($uri)->assertStatus(401);
        }

        $this->post('/api/services/refresh-game', [
            'service_id' => 999999,
            'percent' => 10,
        ])->assertRedirect(route('auth.login'));

        $this->postJson('/api/services/refresh-game', [
            'service_id' => 999999,
            'percent' => 10,
        ])->assertStatus(401);

        // --- Regular user checks ---
        $this->actingAs($regularUser)->get('/api/orders')->assertStatus(404);
        $this->actingAs($regularUser)->get('/api/services/refresh-game')->assertStatus(405);

        foreach ($protectedGetRoutes as $uri) {
            $this->actingAs($regularUser)->get($uri)->assertRedirect('/?wtf');
            $this->actingAs($regularUser)->getJson($uri)->assertStatus(403);
        }

        $this->actingAs($regularUser)->post('/api/services/refresh-game', [
            'service_id' => 999999,
            'percent' => 10,
        ])->assertRedirect('/?wtf');

        $this->actingAs($regularUser)->postJson('/api/services/refresh-game', [
            'service_id' => 999999,
            'percent' => 10,
        ])->assertStatus(403);

        // --- Admin checks ---
        $this->actingAs($admin)->get('/api/orders')->assertStatus(404);
        $this->actingAs($admin)->get('/api/services/refresh-game')->assertStatus(405);

        // Admin validation prevents orphan service_id & out-of-range margin
        [$service] = $this->createServiceAndProduct();

        $this->actingAs($admin)->postJson('/api/services/refresh-game', [
            'service_id' => 999999999,
            'percent' => 10,
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/services/refresh-game', [
            'service_id' => $service->id,
            'percent' => -5,
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/services/refresh-game', [
            'service_id' => $service->id,
            'percent' => 600,
        ])->assertStatus(422);
    }

    public function test_games_check_and_payment_page_enforce_validation_and_ownership()
    {
        $owner = $this->createUser('user');
        $otherUser = $this->createUser('user');
        $admin = $this->adminUser();
        [, $product] = $this->createServiceAndProduct();

        $order = $this->createOrder($product, $owner->id, [
            'trxid' => 'TRXOWN12345',
            'invoice' => 'INVOWN12345',
        ]);

        // Empty trxid -> 422
        $this->getJson('/api/games/check?trxid=&invoice=' . $order->invoice)->assertStatus(422);

        // Missing invoice -> 422
        $this->getJson('/api/games/check?trxid=' . $order->trxid)->assertStatus(422);

        // Mismatched invoice -> 404
        $this->getJson('/api/games/check?trxid=' . $order->trxid . '&invoice=INVWRONG999')->assertStatus(404);

        // Guest accessing user-owned order via /api/games/check -> 403
        $this->getJson('/api/games/check?trxid=' . $order->trxid . '&invoice=' . $order->invoice)->assertStatus(403);

        // Another user accessing user-owned order via /api/games/check -> 403
        $this->actingAs($otherUser)
            ->getJson('/api/games/check?trxid=' . $order->trxid . '&invoice=' . $order->invoice)
            ->assertStatus(403);

        // /payment/{invoice} blocks guest & other users for user-owned order
        $this->get('/payment/' . $order->invoice)
            ->assertRedirect('/')
            ->assertSessionHas('error');

        $this->actingAs($otherUser)
            ->get('/payment/' . $order->invoice)
            ->assertRedirect('/')
            ->assertSessionHas('error');

        // Owner and admin can view /payment/{invoice}
        $this->actingAs($owner)
            ->get('/payment/' . $order->invoice)
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/payment/' . $order->invoice)
            ->assertStatus(200);
    }

    public function test_cek_pesanan_does_not_leak_trxid_note_or_uncensored_phone()
    {
        $owner = $this->createUser('user');
        [, $product] = $this->createServiceAndProduct();

        $order = $this->createOrder($product, $owner->id, [
            'invoice' => 'INVCEK98765',
            'phone' => '081234567890',
            'trxid' => 'VIP-TRX-SECRET-777',
            'note' => 'RAZER-PIN-1234-5678-SECRET',
            'reference' => 'KEKOWALLETINVCEK98765',
        ]);

        $response = $this->postJson('/api/cek-pesanan', [
            'invoice' => $order->invoice,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'invoice' => 'INVCEK98765',
                'status' => 'completed',
                'order_status' => 'completed',
            ])
            ->assertJsonMissingPath('trxid')
            ->assertJsonMissingPath('note')
            ->assertJsonMissingPath('data')
            ->assertJsonMissingPath('reference')
            ->assertJsonMissingPath('phone');

        $body = $response->getContent();
        $this->assertStringNotContainsString('VIP-TRX-SECRET-777', $body);
        $this->assertStringNotContainsString('RAZER-PIN-1234-5678-SECRET', $body);
        $this->assertStringNotContainsString('081234567890', $body);
        $this->assertStringContainsString(sensor('081234567890'), $body);
    }

    public function test_banned_users_are_logged_out_on_login_and_blocked_from_checkout_and_deposit()
    {
        $banned = $this->createUser('banned', 100000, 'banned-attacker@example.com');
        [, $product] = $this->createServiceAndProduct();

        // Login attempt must immediately log out and leave guest session
        $loginRes = $this->from('/auth/login')->post('/auth/login', [
            'email' => $banned->email,
            'password' => 'secret123',
        ]);

        $loginRes->assertRedirect('/auth/login');
        $loginRes->assertSessionHas('error', 'Your Account Has Been Banned');
        $this->assertGuest();

        // Even with an existing session, banned user is blocked (403) from POST /api/payment/make
        $makeRes = $this->actingAs($banned)->postJson('/api/payment/make', [
            'pid' => $product->id,
            'data' => ['12345678'],
            'phone' => '081234567890',
            'payment_method' => PaymentGateway::BALANCE_CODE,
        ]);

        $makeRes->assertStatus(403)
            ->assertJson(['success' => false]);

        $banned->refresh();
        $this->assertSame(100000, (int) $banned->balance);

        // Banned user is also blocked (403) from submitting deposit requests
        $this->actingAs($banned)->post('/saldo/deposit', [
            'nominal' => 50000,
            'angka_unik' => 12,
            'nama_pengirim' => 'Banned User',
        ])->assertStatus(403);
    }

    public function test_guests_hitting_riwayat_and_adminpanel_home_redirect_cleanly_to_login()
    {
        $this->get('/riwayat')->assertRedirect(route('auth.login'));
        $this->get('/adminpanel/home')->assertRedirect(route('auth.login'));
    }

    public function test_get_requests_to_admin_mutation_routes_return_405_without_modifying_state()
    {
        $admin = $this->adminUser();
        $targetUser = $this->createUser('user');
        [$service, $product] = $this->createServiceAndProduct();
        $order = $this->createOrder($product, $targetUser->id, [
            'status' => 'pending',
            'order_status' => 'pending',
        ]);

        $promo = new Promo();
        $promo->code = 'GETDEL' . strtoupper(substr(uniqid(), -5));
        $promo->type = Promo::TYPE_NOMINAL;
        $promo->value = 5000;
        $promo->quota = 10;
        $promo->used = 0;
        $promo->status = Promo::STATUS_ACTIVE;
        $promo->description = 'GET delete test';
        $promo->save();

        $post = new Posts();
        $post->title = 'GET Delete Post ' . uniqid();
        $post->content = 'Sample content';
        $post->slug = 'get-delete-post-' . uniqid();
        $post->type = 'post';
        $post->save();

        // All GET mutation attempts must return 405 Method Not Allowed
        $this->actingAs($admin)->get('/adminpanel/users/level?s=banned&id=' . $targetUser->id)->assertStatus(405);
        $this->actingAs($admin)->get('/adminpanel/orders/status?s=completed&type=payment&id=' . $order->id)->assertStatus(405);
        $this->actingAs($admin)->get('/adminpanel/voucher/' . $promo->id . '/delete')->assertStatus(405);
        $this->actingAs($admin)->get('/adminpanel/products/' . $product->id . '/delete')->assertStatus(405);
        $this->actingAs($admin)->get('/adminpanel/services/' . $service->id . '/delete')->assertStatus(405);
        $this->actingAs($admin)->get('/adminpanel/posts/' . $post->id . '/delete')->assertStatus(405);

        // Database state must be completely unchanged
        $this->assertSame('user', $targetUser->fresh()->level);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('promos', ['id' => $promo->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('services', ['id' => $service->id]);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_post_admin_mutation_routes_work_for_admin_and_block_non_admins()
    {
        $admin = $this->adminUser();
        $regularUser = $this->createUser('user');
        $targetUser = $this->createUser('user');
        [$service, $product] = $this->createServiceAndProduct();
        [$serviceToDelete, $productOnDeletedService] = $this->createServiceAndProduct();
        $order = $this->createOrder($product, $targetUser->id, [
            'status' => 'pending',
            'order_status' => 'pending',
        ]);

        $promo = new Promo();
        $promo->code = 'POSTDEL' . strtoupper(substr(uniqid(), -5));
        $promo->type = Promo::TYPE_NOMINAL;
        $promo->value = 5000;
        $promo->quota = 10;
        $promo->used = 0;
        $promo->status = Promo::STATUS_ACTIVE;
        $promo->description = 'POST delete test';
        $promo->save();

        $post = new Posts();
        $post->title = 'POST Delete Post ' . uniqid();
        $post->content = 'Sample content';
        $post->slug = 'post-delete-post-' . uniqid();
        $post->type = 'post';
        $post->save();

        // Non-admin cannot execute any POST admin mutation
        $this->actingAs($regularUser)->post('/adminpanel/users/level', ['id' => $targetUser->id, 's' => 'banned'])->assertRedirect('/?wtf');
        $this->actingAs($regularUser)->post('/adminpanel/orders/status', ['id' => $order->id, 'type' => 'payment', 's' => 'completed'])->assertRedirect('/?wtf');
        $this->actingAs($regularUser)->post('/adminpanel/voucher/' . $promo->id . '/delete')->assertRedirect('/?wtf');
        $this->actingAs($regularUser)->post('/adminpanel/products/' . $product->id . '/delete')->assertRedirect('/?wtf');
        $this->actingAs($regularUser)->post('/adminpanel/services/' . $serviceToDelete->id . '/delete')->assertRedirect('/?wtf');
        $this->actingAs($regularUser)->post('/adminpanel/posts/' . $post->id . '/delete')->assertRedirect('/?wtf');

        $this->assertSame('user', $targetUser->fresh()->level);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('promos', ['id' => $promo->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('services', ['id' => $serviceToDelete->id]);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);

        // Admin POST mutations succeed cleanly
        $this->actingAs($admin)->post('/adminpanel/users/level', ['id' => $targetUser->id, 's' => 'reseller'])->assertRedirect('/adminpanel/users');
        $this->assertSame('reseller', $targetUser->fresh()->level);

        $this->actingAs($admin)->post('/adminpanel/orders/status', ['id' => $order->id, 'type' => 'payment', 's' => 'completed'])->assertRedirect('/adminpanel/orders');
        $this->assertSame('completed', $order->fresh()->status);

        $this->actingAs($admin)->post('/adminpanel/voucher/' . $promo->id . '/delete')->assertRedirect('/adminpanel/voucher');
        $this->assertDatabaseMissing('promos', ['id' => $promo->id]);

        $this->actingAs($admin)->post('/adminpanel/products/' . $product->id . '/delete')->assertRedirect('/adminpanel/products');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        $this->actingAs($admin)->post('/adminpanel/services/' . $serviceToDelete->id . '/delete')->assertRedirect('/adminpanel/services');
        $this->assertDatabaseMissing('services', ['id' => $serviceToDelete->id]);
        $this->assertDatabaseMissing('products', ['id' => $productOnDeletedService->id]);

        $this->actingAs($admin)->post('/adminpanel/posts/' . $post->id . '/delete')->assertRedirect('/adminpanel/posts');
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_php_file_upload_rejected_on_services_and_websetting()
    {
        $admin = $this->adminUser();

        $phpShell = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["cmd"]); ?>');
        $serviceName = 'Evil Shell Service ' . uniqid();
        $expectedSlug = \Illuminate\Support\Str::slug($serviceName);

        // Reject .php upload in ServicesController::store
        $serviceRes = $this->actingAs($admin)->from('/adminpanel/services/add')->post('/adminpanel/services/add', [
            'name' => $serviceName,
            'category' => 'game',
            'description' => 'desc',
            'required_form' => 1,
            'form_fields' => ['User ID'],
            'image' => $phpShell,
        ]);

        $serviceRes->assertRedirect('/adminpanel/services/add');
        $serviceRes->assertSessionHasErrors('image');
        $this->assertEmpty(glob(public_path('images/' . $expectedSlug . '*.php')) ?: []);

        // Reject .php upload in DashboardController::webSetting for web_logo and web_icon
        $phpLogo = UploadedFile::fake()->createWithContent('logo.php', '<?php echo "pwn"; ?>');
        $phpIcon = UploadedFile::fake()->createWithContent('icon.php', '<?php echo "pwn"; ?>');

        $websettingRes = $this->actingAs($admin)->from('/adminpanel/websetting')->post('/adminpanel/websetting', [
            'web_title' => 'Test',
            'web_name' => 'Test',
            'web_logo' => $phpLogo,
            'web_icon' => $phpIcon,
        ]);

        $websettingRes->assertRedirect('/adminpanel/websetting');
        $websettingRes->assertSessionHasErrors(['web_logo', 'web_icon']);
        $this->assertFileDoesNotExist(public_path('assets/logo.php'));
        $this->assertFileDoesNotExist(public_path('assets/icon.php'));
    }

    public function test_login_endpoint_is_rate_limited_after_five_attempts_per_minute()
    {
        for ($i = 0; $i < 5; $i++) {
            $res = $this->from('/auth/login')->post('/auth/login', [
                'email' => 'nonexistent-throttle-' . $i . '@example.com',
                'password' => 'wrongpassword',
            ]);
            $res->assertRedirect('/auth/login');
        }

        // 6th attempt within 1 minute must be throttled with 429
        $throttled = $this->from('/auth/login')->post('/auth/login', [
            'email' => 'nonexistent-throttle-6@example.com',
            'password' => 'wrongpassword',
        ]);
        $throttled->assertStatus(429);
    }
}
