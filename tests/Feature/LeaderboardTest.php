<?php

namespace Tests\Feature;

use App\Models\Orders;
use App\Models\Products;
use App\Models\Services;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use DatabaseTransactions;

    private function createProduct(): Products
    {
        $service = new Services();
        $service->name = 'Leaderboard Game ' . uniqid();
        $service->category = 'game';
        $service->description = 'Leaderboard test';
        $service->image = 'test.png';
        $service->slug = 'lb-game-' . uniqid();
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = true;
        $service->save();

        $product = new Products();
        $product->item = 'Item LB';
        $product->name = $service->name;
        $product->price = 100000;
        $product->service_id = $service->id;
        $product->provider_id = 1;
        $product->provider_item = 'LB-ITEM-' . uniqid();
        $product->save();

        return $product;
    }

    private function createOrder(Products $product, int $userId, int $total, array $overrides = []): Orders
    {
        $order = new Orders();
        $order->invoice = 'INVLB' . strtoupper(substr(uniqid(), -6)) . mt_rand(10, 99);
        $order->user_id = $userId;
        $order->product_id = $product->id;
        $order->quantity = 1;
        $order->data = json_encode(['123456']);
        $order->total = $total;
        $order->status = $overrides['status'] ?? 'completed';
        $order->order_status = $overrides['order_status'] ?? 'completed';
        $order->payment_method = 'kekowallet';
        $order->phone = '081234567890';
        $order->reference = 'KEKOWALLET' . $order->invoice;
        $order->fee = 0;
        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->updated_at = $overrides['created_at'];
        }
        $order->save();

        return $order;
    }

    public function test_navigation_and_dashboard_sidebar_include_leaderboard_menu()
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee(url('/leaderboard'), false);
        $home->assertSee('Leaderboard');

        $user = User::factory()->create(['level' => 'user']);
        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('/leaderboard', false);
        $dashboard->assertSee('Leaderboard');
    }

    public function test_leaderboard_ranks_completed_user_spenders_and_excludes_invalid_or_banned()
    {
        $product = $this->createProduct();

        $topSpender = User::factory()->create([
            'name' => 'Sultan Whale',
            'email' => 'sultan-secret@example.com',
            'phone' => '081999888777',
            'level' => 'reseller',
        ]);
        $secondSpender = User::factory()->create([
            'name' => 'Pro Gamer',
            'email' => 'progamer-secret@example.com',
            'level' => 'user',
        ]);
        $pendingOnlyUser = User::factory()->create([
            'name' => 'Unpaid Pending User',
            'level' => 'user',
        ]);
        $cancelledOnlyUser = User::factory()->create([
            'name' => 'Cancelled Order User',
            'level' => 'user',
        ]);
        $bannedWhale = User::factory()->create([
            'name' => 'Banned Attacker Whale',
            'level' => 'banned',
        ]);

        // Top spender: 2 completed orders = 2,500,000
        $this->createOrder($product, $topSpender->id, 1500000);
        $this->createOrder($product, $topSpender->id, 1000000);

        // Second spender: 1 completed order = 900,000
        $this->createOrder($product, $secondSpender->id, 900000);

        // Excluded orders: pending, cancelled, guest (user_id=0), banned user
        $this->createOrder($product, $pendingOnlyUser->id, 9000000, ['status' => 'pending', 'order_status' => 'pending']);
        $this->createOrder($product, $cancelledOnlyUser->id, 8000000, ['status' => 'completed', 'order_status' => 'cancelled']);
        $this->createOrder($product, 0, 7000000);
        $this->createOrder($product, $bannedWhale->id, 50000000);

        $res = $this->get('/leaderboard');
        $res->assertStatus(200);
        $res->assertSee('Top Spender Leaderboard');
        $res->assertSeeInOrder(['Sultan Whale', 'Pro Gamer']);
        $res->assertSee('Rp. 2.500.000');
        $res->assertSee('Rp. 900.000');

        // Excluded entries must not appear
        $res->assertDontSee('Unpaid Pending User');
        $res->assertDontSee('Cancelled Order User');
        $res->assertDontSee('Banned Attacker Whale');

        // Sensitive fields must never leak
        $res->assertDontSee('sultan-secret@example.com');
        $res->assertDontSee('081999888777');
        $res->assertDontSee('progamer-secret@example.com');
    }

    public function test_leaderboard_period_filter_and_logged_in_user_rank_summary()
    {
        $product = $this->createProduct();

        $oldSpender = User::factory()->create(['name' => 'Old Month Spender', 'level' => 'user']);
        $todaySpender = User::factory()->create(['name' => 'Today Champion', 'level' => 'user']);

        // Old order from 2 months ago: 5,000,000
        $this->createOrder($product, $oldSpender->id, 5000000, [
            'created_at' => Carbon::now()->subMonths(2),
        ]);

        // Today's order: 350,000
        $this->createOrder($product, $todaySpender->id, 350000, [
            'created_at' => Carbon::now(),
        ]);

        // All time: Old Month Spender > Today Champion
        $allRes = $this->actingAs($todaySpender)->get('/leaderboard?period=all');
        $allRes->assertStatus(200);
        $allRes->assertSeeInOrder(['Old Month Spender', 'Today Champion']);
        $allRes->assertSee('PERINGKAT ANDA');

        // Today filter: includes Today Champion, excludes Old Month Spender
        $todayRes = $this->actingAs($todaySpender)->get('/leaderboard?period=today');
        $todayRes->assertStatus(200);
        $todayRes->assertSee('Today Champion');
        $todayRes->assertSee('Rp. 350.000');
        $todayRes->assertDontSee('Old Month Spender');
    }
}
