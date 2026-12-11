<?php

namespace Tests\Feature;

use App\Models\Orders;
use App\Models\Products;
use App\Models\Providers;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminHomeDashboardMetricsTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function ensureProvider(): Providers
    {
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        return $provider;
    }

    private function createProduct(Services $service, Providers $provider, string $code, int $price, ?int $costPrice): Products
    {
        $product = new Products();
        $product->service_id = $service->id;
        $product->provider_id = $provider->id;
        $product->provider_item = $code;
        $product->name = 'Test Game';
        $product->item = $code . ' Item';
        $product->price = $price;
        $product->cost_price = $costPrice;
        $product->save();

        return $product;
    }

    private function createOrder(Products $product, array $overrides = []): Orders
    {
        $order = new Orders();
        $order->invoice = $overrides['invoice'] ?? ('INV-TEST-' . uniqid());
        $order->reference = 'REF-TEST';
        $order->user_id = $overrides['user_id'] ?? 0;
        $order->product_id = $product->id;
        $order->quantity = $overrides['quantity'] ?? 1;
        $order->data = json_encode(['user_id' => '123456']);
        $order->fee = $overrides['fee'] ?? 0;
        $order->total = $overrides['total'] ?? $product->price;
        $order->phone = '081234567890';
        $order->note = '-';
        $order->payment_method = 'QRIS';
        $order->status = $overrides['status'] ?? 'completed';
        $order->order_status = $overrides['order_status'] ?? 'completed';
        if (isset($overrides['created_at'])) {
            $order->created_at = $overrides['created_at'];
            $order->updated_at = $overrides['created_at'];
        }
        $order->save();

        return $order;
    }

    public function test_admin_home_displays_accurate_omzet_profit_and_avg_margin_filtered_by_month()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $provider = $this->ensureProvider();

        // Pick a month with no existing orders (March = 3)
        Orders::whereMonth('created_at', 3)->delete();

        $prodA = $this->createProduct($service, $provider, 'KPI-A', 20000, 18000);
        $prodB = $this->createProduct($service, $provider, 'KPI-B', 50000, 40000);
        $prodNoCost = $this->createProduct($service, $provider, 'KPI-NOCOST', 15000, null);

        // Completed Order 1: total 20,500, fee 500 => net revenue 20,000, cost 18,000 => profit 2,000
        $this->createOrder($prodA, [
            'quantity' => 1,
            'fee' => 500,
            'total' => 20500,
            'status' => 'completed',
            'created_at' => '2026-03-10 10:00:00',
        ]);

        // Completed Order 2: qty 2, total 101,000, fee 1,000 => net revenue 100,000, cost 80,000 => profit 20,000
        $this->createOrder($prodB, [
            'quantity' => 2,
            'fee' => 1000,
            'total' => 101000,
            'status' => 'completed',
            'created_at' => '2026-03-12 12:00:00',
        ]);

        // Completed Order 3 (no cost_price): total 15,000, fee 0 => adds 15,000 to omzet, excluded from profit/margin
        $this->createOrder($prodNoCost, [
            'quantity' => 1,
            'fee' => 0,
            'total' => 15000,
            'status' => 'completed',
            'created_at' => '2026-03-15 15:00:00',
        ]);

        // Non-completed orders in March must be excluded from KPIs
        $this->createOrder($prodB, [
            'quantity' => 1,
            'fee' => 0,
            'total' => 50000,
            'status' => 'pending',
            'order_status' => 'pending',
            'created_at' => '2026-03-16 16:00:00',
        ]);
        $this->createOrder($prodB, [
            'quantity' => 1,
            'fee' => 0,
            'total' => 50000,
            'status' => 'cancelled',
            'order_status' => 'cancelled',
            'created_at' => '2026-03-17 17:00:00',
        ]);

        // Completed order in another month (April = 4) must be excluded when filter_month=3
        $this->createOrder($prodB, [
            'quantity' => 1,
            'fee' => 0,
            'total' => 50000,
            'status' => 'completed',
            'created_at' => '2026-04-01 09:00:00',
        ]);

        // Expected for March:
        // Completed Orders = 3
        // Total Income (gross) = 20,500 + 101,000 + 15,000 = 136,500
        // Omzet (net excl. fee) = 20,000 + 100,000 + 15,000 = 135,000
        // Cost (costed orders) = 18,000 + 80,000 = 98,000
        // Profit = 2,000 + 20,000 = 22,000
        // Avg Margin = round(22,000 / 120,000 * 100, 2) = 18.33%
        // Avg Profit/Order = 22,000 / 2 = 11,000
        $response = $this->actingAs($admin)->get('/adminpanel/home?filter_month=3');

        $response->assertStatus(200);
        $response->assertViewHas('allOrders', 3);
        $response->assertViewHas('omzet', 135000);
        $response->assertViewHas('totalCost', 98000);
        $response->assertViewHas('profit', 22000);
        $response->assertViewHas('avgMargin', 18.33);
        $response->assertViewHas('avgProfitPerOrder', 11000);
        $response->assertViewHas('costedOrdersCount', 2);

        $response->assertSee('Omzet', false);
        $response->assertSee('Profit', false);
        $response->assertSee('Avg Margin', false);
        $response->assertSee('Rp. 135.000', false);
        $response->assertSee('Rp. 22.000', false);
        $response->assertSee('18,33%', false);
        $response->assertSee('Rp. 11.000', false);
        $response->assertSee('2/3 order dgn cost_price', false);
    }

    public function test_admin_home_handles_month_with_zero_completed_orders_without_error()
    {
        $admin = $this->adminUser();
        Orders::whereMonth('created_at', 2)->delete();

        $response = $this->actingAs($admin)->get('/adminpanel/home?filter_month=2');

        $response->assertStatus(200);
        $response->assertViewHas('allOrders', 0);
        $response->assertViewHas('omzet', 0);
        $response->assertViewHas('profit', 0);
        $response->assertViewHas('avgMargin', 0.0);
        $response->assertSee('0,00%', false);
    }

    public function test_admin_home_default_route_loads_all_months_metrics()
    {
        $response = $this->actingAs($this->adminUser())->get('/adminpanel/home');

        $response->assertStatus(200);
        $response->assertViewHas('filterMonth', null);
        $response->assertSee('id="kpi-omzet"', false);
        $response->assertSee('id="kpi-profit"', false);
        $response->assertSee('id="kpi-avg-margin"', false);
        $response->assertSee('Semua Bulan', false);
    }
}
