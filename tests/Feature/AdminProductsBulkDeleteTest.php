<?php

namespace Tests\Feature;

use App\Models\Products;
use App\Models\Providers;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminProductsBulkDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createProduct(int $serviceId, int $providerId, string $code, string $item, int $price = 10000): Products
    {
        $product = new Products();
        $product->service_id = $serviceId;
        $product->provider_id = $providerId;
        $product->provider_item = $code;
        $product->name = 'Bulk Test Service';
        $product->item = $item;
        $product->price = $price;
        $product->save();

        return $product;
    }

    private function providerId(): int
    {
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'Test Provider';
            $provider->save();
        }

        return (int) $provider->id;
    }

    public function test_admin_products_page_renders_multiselect_checkboxes_and_bulk_delete_controls()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $providerId = $this->providerId();

        $p1 = $this->createProduct($service->id, $providerId, 'BULK-DEL-UI-1', '10 Diamonds Bulk UI');
        $p2 = $this->createProduct($service->id, $providerId, 'BULK-DEL-UI-2', '20 Diamonds Bulk UI');

        $response = $this->actingAs($admin)->get('/adminpanel/products?service_id=' . $service->id);

        $response->assertStatus(200);
        $response->assertSee('id="selectAllProducts"', false);
        $response->assertSee('id="btnSelectAllProducts"', false);
        $response->assertSee('id="btnBulkDeleteProducts"', false);
        $response->assertSee(route('adminpanel.products.bulk_delete'), false);
        $response->assertSee('value="' . $p1->id . '"', false);
        $response->assertSee('value="' . $p2->id . '"', false);
        $response->assertSee('name="service_id" value="' . $service->id . '"', false);
    }

    public function test_admin_can_bulk_delete_selected_products_and_keep_unselected()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $providerId = $this->providerId();

        $p1 = $this->createProduct($service->id, $providerId, 'BULK-DEL-1', '50 Diamonds');
        $p2 = $this->createProduct($service->id, $providerId, 'BULK-DEL-2', '100 Diamonds');
        $keep = $this->createProduct($service->id, $providerId, 'BULK-KEEP-3', '250 Diamonds');

        $response = $this->actingAs($admin)->post('/adminpanel/products/bulk-delete', [
            'product_ids' => [$p1->id, $p2->id],
        ]);

        $response->assertRedirect('/adminpanel/products');
        $response->assertSessionHas('success', '2 produk berhasil dihapus.');

        $this->assertDatabaseMissing('products', ['id' => $p1->id]);
        $this->assertDatabaseMissing('products', ['id' => $p2->id]);
        $this->assertDatabaseHas('products', ['id' => $keep->id]);
    }

    public function test_bulk_delete_preserves_service_filter_redirect()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $providerId = $this->providerId();

        $p1 = $this->createProduct($service->id, $providerId, 'BULK-FILT-1', '75 Diamonds');

        $response = $this->actingAs($admin)->post('/adminpanel/products/bulk-delete', [
            'product_ids' => [$p1->id],
            'service_id' => $service->id,
        ]);

        $response->assertRedirect('/adminpanel/products?service_id=' . $service->id);
        $response->assertSessionHas('success', '1 produk berhasil dihapus.');
        $this->assertDatabaseMissing('products', ['id' => $p1->id]);
    }

    public function test_bulk_delete_validates_selection_handles_missing_ids_and_blocks_non_admins()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $providerId = $this->providerId();

        $p1 = $this->createProduct($service->id, $providerId, 'BULK-VAL-1', '90 Diamonds');

        // Empty selection rejected
        $this->actingAs($admin)->from('/adminpanel/products')->post('/adminpanel/products/bulk-delete', [
            'product_ids' => [],
        ])->assertRedirect('/adminpanel/products')->assertSessionHasErrors('product_ids');

        // Non-existent product IDs return error message
        $this->actingAs($admin)->post('/adminpanel/products/bulk-delete', [
            'product_ids' => [999999999],
        ])->assertRedirect('/adminpanel/products')->assertSessionHas('error');

        // Non-admin blocked
        $regular = new User();
        $regular->name = 'Non Admin Prod';
        $regular->email = 'non-admin-prod@example.com';
        $regular->phone = '089988776655';
        $regular->password = bcrypt('password');
        $regular->level = 'user';
        $regular->balance = 0;
        $regular->apikey = 'non-admin-prod-key-' . uniqid();
        $regular->save();

        $this->actingAs($regular)->post('/adminpanel/products/bulk-delete', [
            'product_ids' => [$p1->id],
        ])->assertRedirect('/?wtf');

        $this->assertDatabaseHas('products', ['id' => $p1->id]);
    }
}
