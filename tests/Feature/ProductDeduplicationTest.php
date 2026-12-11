<?php

namespace Tests\Feature;

use App\Models\Products;
use App\Models\Providers;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductDeduplicationTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(string $name, string $slug): Services
    {
        $service = new Services();
        $service->name = $name;
        $service->category = 'game';
        $service->description = 'Desc ' . $name;
        $service->image = 'test.png';
        $service->slug = $slug;
        $service->required_form = 0;
        $service->form_fields = json_encode([]);
        $service->save();

        return $service;
    }

    private function createProvider(string $name): Providers
    {
        $provider = new Providers();
        $provider->name = $name;
        $provider->description = 'Description for ' . $name;
        $provider->status = 'active';
        $provider->save();

        return $provider;
    }

    public function test_single_add_prevents_duplicate_and_updates_price_only_when_changed()
    {
        $admin = $this->adminUser();
        $serviceA = $this->createService('Dedup Game A', 'dedup-game-a');
        $serviceB = $this->createService('Dedup Game B', 'dedup-game-b');
        $provider1 = $this->createProvider('Provider Alpha');
        $provider2 = $this->createProvider('Provider Beta');

        // 1. Initial single add -> creates product
        $res1 = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceA->id,
            'provider_id' => $provider1->id,
            'provider_item' => 'ML86',
            'name' => 'Custom Brand',
            'item' => '86 Diamonds Original',
            'cost_price' => 17000,
            'price' => 19000,
            'reseller_price' => 18000,
        ]);
        $res1->assertRedirect('/adminpanel/products/add');
        $res1->assertSessionHas('success', 'Product created successfully.');

        $this->assertSame(1, Products::where('provider_item', 'ML86')->count());

        // 2. Duplicate submit with same service, provider, code and SAME prices -> no duplicate, no changes
        $res2 = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceA->id,
            'provider_id' => $provider1->id,
            'provider_item' => 'ML86',
            'name' => 'Different Brand',
            'item' => '86 Diamonds Changed Label',
            'cost_price' => 17000,
            'price' => 19000,
            'reseller_price' => 18000,
        ]);
        $res2->assertRedirect('/adminpanel/products/add');
        $res2->assertSessionHas('success', 'Product already exists with the same price. No changes made.');

        $this->assertSame(1, Products::where('service_id', $serviceA->id)
            ->where('provider_id', $provider1->id)
            ->where('provider_item', 'ML86')
            ->count());

        // 3. Duplicate submit with same service, provider, code and CHANGED price -> updates price only
        $res3 = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceA->id,
            'provider_id' => $provider1->id,
            'provider_item' => 'ML86',
            'name' => 'Should Not Overwrite Name',
            'item' => 'Should Not Overwrite Item',
            'cost_price' => 17500,
            'price' => 20500,
            'reseller_price' => 19500,
        ]);
        $res3->assertRedirect('/adminpanel/products/add');
        $res3->assertSessionHas('success', 'Product already exists. Price updated successfully.');

        $products = Products::where('service_id', $serviceA->id)
            ->where('provider_id', $provider1->id)
            ->where('provider_item', 'ML86')
            ->get();
        $this->assertCount(1, $products);
        $existing = $products->first();
        $this->assertSame('Custom Brand', $existing->name);
        $this->assertSame('86 Diamonds Original', $existing->item);
        $this->assertSame(17500, (int) $existing->cost_price);
        $this->assertSame(20500, (int) $existing->price);
        $this->assertSame(19500, (int) $existing->reseller_price);

        // 4. Duplicate submit updating only sell price (optional cost/reseller blank) preserves existing cost/reseller
        $res4 = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceA->id,
            'provider_id' => $provider1->id,
            'provider_item' => 'ML86',
            'name' => 'Ignored',
            'item' => 'Ignored',
            'price' => 21000,
        ]);
        $res4->assertRedirect('/adminpanel/products/add');
        $res4->assertSessionHas('success', 'Product already exists. Price updated successfully.');

        $existing->refresh();
        $this->assertSame(17500, (int) $existing->cost_price);
        $this->assertSame(21000, (int) $existing->price);
        $this->assertSame(19500, (int) $existing->reseller_price);

        // 5. Same code & provider but DIFFERENT service -> allowed (creates new product)
        $resDiffService = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceB->id,
            'provider_id' => $provider1->id,
            'provider_item' => 'ML86',
            'name' => 'Brand B',
            'item' => '86 Diamonds B',
            'price' => 19000,
        ]);
        $resDiffService->assertRedirect('/adminpanel/products/add');
        $resDiffService->assertSessionHas('success', 'Product created successfully.');

        // 6. Same code & service but DIFFERENT provider -> allowed (creates new product)
        $resDiffProvider = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $serviceA->id,
            'provider_id' => $provider2->id,
            'provider_item' => 'ML86',
            'name' => 'Brand P2',
            'item' => '86 Diamonds P2',
            'price' => 19200,
        ]);
        $resDiffProvider->assertRedirect('/adminpanel/products/add');
        $resDiffProvider->assertSessionHas('success', 'Product created successfully.');

        $this->assertSame(3, Products::where('provider_item', 'ML86')->count());
    }

    public function test_bulk_csv_import_deduplicates_updates_prices_and_skips_unchanged()
    {
        $admin = $this->adminUser();
        $serviceA = $this->createService('Bulk CSV Service A', 'bulk-csv-service-a');
        $serviceB = $this->createService('Bulk CSV Service B', 'bulk-csv-service-b');
        $provider1 = $this->createProvider('Bulk Provider 1');
        $provider2 = $this->createProvider('Bulk Provider 2');

        // Seed two existing products for serviceA + provider1
        $unchangedProd = new Products();
        $unchangedProd->service_id = $serviceA->id;
        $unchangedProd->provider_id = $provider1->id;
        $unchangedProd->provider_item = 'CODE-SAME';
        $unchangedProd->name = 'Keep Name Same';
        $unchangedProd->item = 'Keep Item Same';
        $unchangedProd->cost_price = 10000;
        $unchangedProd->price = 12000;
        $unchangedProd->reseller_price = 11400;
        $unchangedProd->save();

        $priceChangedProd = new Products();
        $priceChangedProd->service_id = $serviceA->id;
        $priceChangedProd->provider_id = $provider1->id;
        $priceChangedProd->provider_item = 'CODE-UPDATE';
        $priceChangedProd->name = 'Keep Name Update';
        $priceChangedProd->item = 'Keep Item Update';
        $priceChangedProd->cost_price = 20000;
        $priceChangedProd->price = 22000;
        $priceChangedProd->reseller_price = 21000;
        $priceChangedProd->save();

        // CSV contains: 1 unchanged, 1 price changed, 1 brand new, and 1 duplicate within the same CSV
        $csvContent = "\xEF\xBB\xBFproduct_code,product_name,product_item,cost_price,price,reseller_price,status\n"
            . "CODE-SAME,New Brand,New Item,10000,12000,11400,available\n"
            . "CODE-UPDATE,New Brand,New Item,21000,23500,22300,available\n"
            . "CODE-NEW,Brand New,New Product Item,30000,33000,31500,available\n"
            . "CODE-NEW,Brand New,New Product Item,30500,34000,32000,available\n";

        $tmpCsv = tempnam(sys_get_temp_dir(), 'bulk_dedup_') . '.csv';
        file_put_contents($tmpCsv, $csvContent);

        try {
            $uploaded = new UploadedFile($tmpCsv, 'dedup.csv', 'text/csv', null, true);

            $res = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $serviceA->id,
                'provider_id' => $provider1->id,
                'only_available' => '1',
                'import_file' => $uploaded,
            ]);

            $res->assertRedirect('/adminpanel/products');
            $res->assertSessionHas('success', 'Bulk import completed: 1 created, 2 price updated, 1 skipped (already exists).');

            // Exactly 3 products total for serviceA + provider1 (zero duplicates)
            $this->assertSame(3, Products::where('service_id', $serviceA->id)
                ->where('provider_id', $provider1->id)
                ->count());

            // Unchanged product preserved
            $unchangedProd->refresh();
            $this->assertSame('Keep Name Same', $unchangedProd->name);
            $this->assertSame('Keep Item Same', $unchangedProd->item);
            $this->assertSame(12000, (int) $unchangedProd->price);

            // Updated product has new prices and preserved name/item
            $priceChangedProd->refresh();
            $this->assertSame('Keep Name Update', $priceChangedProd->name);
            $this->assertSame('Keep Item Update', $priceChangedProd->item);
            $this->assertSame(21000, (int) $priceChangedProd->cost_price);
            $this->assertSame(23500, (int) $priceChangedProd->price);
            $this->assertSame(22300, (int) $priceChangedProd->reseller_price);

            // In-file duplicate CODE-NEW exists only once with the latest price
            $newProducts = Products::where('service_id', $serviceA->id)
                ->where('provider_id', $provider1->id)
                ->where('provider_item', 'CODE-NEW')
                ->get();
            $this->assertCount(1, $newProducts);
            $this->assertSame(30500, (int) $newProducts->first()->cost_price);
            $this->assertSame(34000, (int) $newProducts->first()->price);
            $this->assertSame(32000, (int) $newProducts->first()->reseller_price);

            // Importing the same code for a different service OR different provider creates new rows
            $resOtherService = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $serviceB->id,
                'provider_id' => $provider1->id,
                'bulk' => 'CODE-SAME,Brand B,Item B,12500',
            ]);
            $resOtherService->assertRedirect('/adminpanel/products');
            $resOtherService->assertSessionHas('success', '1 Product created successfully.');

            $resOtherProvider = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $serviceA->id,
                'provider_id' => $provider2->id,
                'bulk' => 'CODE-SAME,Brand P2,Item P2,12600',
            ]);
            $resOtherProvider->assertRedirect('/adminpanel/products');
            $resOtherProvider->assertSessionHas('success', '1 Product created successfully.');

            $this->assertSame(3, Products::where('provider_item', 'CODE-SAME')->count());
        } finally {
            @unlink($tmpCsv);
        }
    }

    public function test_bulk_manual_textarea_deduplicates_and_updates_price_without_wiping_cost_or_reseller()
    {
        $admin = $this->adminUser();
        $service = $this->createService('Manual Bulk Service', 'manual-bulk-service');
        $provider = $this->createProvider('Manual Bulk Provider');

        $existing = new Products();
        $existing->service_id = $service->id;
        $existing->provider_id = $provider->id;
        $existing->provider_item = '313';
        $existing->name = 'Diamond Custom';
        $existing->item = '86 Diamond Custom';
        $existing->cost_price = 17000;
        $existing->price = 18500;
        $existing->reseller_price = 17800;
        $existing->save();

        // 4-column manual bulk updates 313 price, adds 314, and ignores duplicate 314 with same price
        $res = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'bulk' => "313,diamond,86 diamond,19500\n314,diamond,172 diamond,38000\n314,diamond,172 diamond,38000",
        ]);

        $res->assertRedirect('/adminpanel/products');
        $res->assertSessionHas('success', 'Bulk import completed: 1 created, 1 price updated, 1 skipped (already exists).');

        $this->assertSame(2, Products::where('service_id', $service->id)
            ->where('provider_id', $provider->id)
            ->count());

        $existing->refresh();
        $this->assertSame('Diamond Custom', $existing->name);
        $this->assertSame('86 Diamond Custom', $existing->item);
        $this->assertSame(19500, (int) $existing->price);
        $this->assertSame(17000, (int) $existing->cost_price);
        $this->assertSame(17800, (int) $existing->reseller_price);
    }

    public function test_bulk_xlsx_reimport_updates_price_without_creating_duplicates()
    {
        $admin = $this->adminUser();
        $service = $this->createService('Xlsx Dedup Service', 'xlsx-dedup-service');
        $provider = $this->createProvider('Xlsx Dedup Provider');

        $initialRows = [
            [
                'product_code' => 'XLSX10',
                'product_name' => 'Game X',
                'product_item' => '10 Gems',
                'cost_price' => 1000,
                'price' => 1200,
                'reseller_price' => 1140,
                'status' => 'available',
            ],
        ];

        $export1 = $this->actingAs($admin)->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'game-streaming',
            'rows' => json_encode($initialRows),
        ]);
        $export1->assertStatus(200);
        $tmp1 = tempnam(sys_get_temp_dir(), 'xlsx_dedup_1_') . '.xlsx';
        copy($export1->getFile()->getPathname(), $tmp1);

        $updatedRows = [
            [
                'product_code' => 'XLSX10',
                'product_name' => 'Game X Renamed',
                'product_item' => '10 Gems Renamed',
                'cost_price' => 1100,
                'price' => 1350,
                'reseller_price' => 1280,
                'status' => 'available',
            ],
        ];

        $export2 = $this->actingAs($admin)->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'game-streaming',
            'rows' => json_encode($updatedRows),
        ]);
        $export2->assertStatus(200);
        $tmp2 = tempnam(sys_get_temp_dir(), 'xlsx_dedup_2_') . '.xlsx';
        copy($export2->getFile()->getPathname(), $tmp2);

        try {
            $upload1 = new UploadedFile(
                $tmp1,
                'first.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $res1 = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'only_available' => '1',
                'import_file' => $upload1,
            ]);
            $res1->assertRedirect('/adminpanel/products');
            $res1->assertSessionHas('success', '1 Product created successfully.');

            $upload2 = new UploadedFile(
                $tmp2,
                'second.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $res2 = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'only_available' => '1',
                'import_file' => $upload2,
            ]);
            $res2->assertRedirect('/adminpanel/products');
            $res2->assertSessionHas('success', 'Bulk import completed: 1 price updated.');

            $products = Products::where('service_id', $service->id)
                ->where('provider_id', $provider->id)
                ->where('provider_item', 'XLSX10')
                ->get();
            $this->assertCount(1, $products);
            $this->assertSame('Game X', $products->first()->name);
            $this->assertSame('10 Gems', $products->first()->item);
            $this->assertSame(1100, (int) $products->first()->cost_price);
            $this->assertSame(1350, (int) $products->first()->price);
            $this->assertSame(1280, (int) $products->first()->reseller_price);
        } finally {
            @unlink($tmp1);
            @unlink($tmp2);
        }
    }
}
