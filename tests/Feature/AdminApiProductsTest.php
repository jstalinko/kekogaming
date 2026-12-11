<?php

namespace Tests\Feature;

use App\Models\Products;
use App\Models\Providers;
use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminApiProductsTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function sampleRows(): array
    {
        return [
            [
                'product_code' => 'ML5',
                'product_name' => 'Mobile Legends A',
                'product_item' => '5 Diamonds (5 + 0 Bonus)',
                'cost_price' => 1400,
                'price' => 1540,
                'reseller_price' => 1463,
                'status' => 'available',
            ],
            [
                'product_code' => 'FF10',
                'product_name' => 'Free Fire',
                'product_item' => '10 Diamonds, Promo',
                'cost_price' => 1800,
                'price' => 2000,
                'reseller_price' => 1900,
                'status' => 'empty',
            ],
        ];
    }

    public function test_admin_api_products_page_displays_required_table_columns_and_export_buttons()
    {
        $response = $this->actingAs($this->adminUser())->get('/adminpanel/products/api');

        $response->assertStatus(200);
        $response->assertSee('<th>product_code</th>', false);
        $response->assertSee('<th>product_name</th>', false);
        $response->assertSee('<th>product_item</th>', false);
        $response->assertSee('<th>cost_price</th>', false);
        $response->assertSee('<th>price</th>', false);
        $response->assertSee('<th>reseller_price</th>', false);
        $response->assertSee('<th>status</th>', false);
        $response->assertSee('Export CSV', false);
        $response->assertSee('Export Excel', false);
        $response->assertSee('Get API Product', false);
        $response->assertDontSee('Auto Add (API)', false);
        $response->assertDontSee('Auto Add Product (VIP-API)', false);
        $response->assertDontSee('name="filter_type"', false);
        $response->assertDontSee('name="filter_value"', false);
        $response->assertSee('id="product_name_filter"', false);
        $response->assertSee('id="product_name_search"', false);
        $response->assertSee('id="status_filter"', false);
        $response->assertSee('id="btnResetFilter"', false);
        $response->assertSee('name="filter"', false);
        $response->assertSee(route('adminpanel.products.api.export'), false);
    }

    public function test_products_and_bulk_pages_show_get_api_product_label_and_import_input()
    {
        $productsPage = $this->actingAs($this->adminUser())->get('/adminpanel/products');
        $productsPage->assertStatus(200);
        $productsPage->assertSee('Get API Product', false);
        $productsPage->assertDontSee('Auto API', false);

        $bulkPage = $this->actingAs($this->adminUser())->get('/adminpanel/products/bulk');
        $bulkPage->assertStatus(200);
        $bulkPage->assertSee('Get API Product', false);
        $bulkPage->assertSee('name="import_file"', false);
        $bulkPage->assertSee('name="only_available"', false);
    }

    public function test_non_admin_cannot_access_api_products_or_export()
    {
        $user = User::where('level', 'user')->first();
        if (!$user) {
            $user = new User();
            $user->name = 'Regular User';
            $user->email = 'regular-api-test@example.com';
            $user->phone = '081234567890';
            $user->password = bcrypt('password');
            $user->level = 'user';
            $user->apikey = 'test-api-key';
            $user->save();
        }

        $this->actingAs($user)->get('/adminpanel/products/api')->assertRedirect('/?wtf');
        $this->actingAs($user)->post('/adminpanel/products/api/export', [
            'format' => 'csv',
            'rows' => json_encode($this->sampleRows()),
        ])->assertRedirect('/?wtf');
    }

    public function test_admin_can_export_api_products_to_csv()
    {
        $response = $this->actingAs($this->adminUser())->post('/adminpanel/products/api/export', [
            'format' => 'csv',
            'category' => 'game-streaming',
            'rows' => json_encode($this->sampleRows()),
        ]);

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.csv', (string) $response->headers->get('Content-Disposition'));

        $content = $response->streamedContent();
        // Strip UTF-8 BOM
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', trim($content))));

        $this->assertCount(2, $lines);
        $this->assertSame('product_code,product_name,product_item,cost_price,price,reseller_price,status', $lines[0]);
        $this->assertSame(['ML5', 'Mobile Legends A', '5 Diamonds (5 + 0 Bonus)', '1400', '1540', '1463', 'available'], str_getcsv($lines[1]));
        $this->assertStringNotContainsString('FF10', $content);
    }

    public function test_admin_can_export_api_products_to_excel_xlsx()
    {
        $response = $this->actingAs($this->adminUser())->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'prepaid',
            'rows' => json_encode($this->sampleRows()),
        ]);

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        $file = $response->getFile();
        $zip = new \ZipArchive();
        $opened = $zip->open($file->getPathname());
        $this->assertTrue($opened === true, 'Expected valid XLSX zip archive.');

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertNotFalse($sheetXml);
        $xml = simplexml_load_string($sheetXml);
        $this->assertNotFalse($xml);

        $rows = $xml->sheetData->row;
        $this->assertCount(2, $rows);

        $headerValues = [];
        foreach ($rows[0]->c as $cell) {
            $headerValues[] = (string) $cell->is->t;
        }
        $this->assertSame(['product_code', 'product_name', 'product_item', 'cost_price', 'price', 'reseller_price', 'status'], $headerValues);

        $firstRowCells = $rows[1]->c;
        $this->assertSame('ML5', (string) $firstRowCells[0]->is->t);
        $this->assertSame('Mobile Legends A', (string) $firstRowCells[1]->is->t);
        $this->assertSame('5 Diamonds (5 + 0 Bonus)', (string) $firstRowCells[2]->is->t);
        $this->assertSame('1400', (string) $firstRowCells[3]->v);
        $this->assertSame('1540', (string) $firstRowCells[4]->v);
        $this->assertSame('1463', (string) $firstRowCells[5]->v);
        $this->assertSame('available', (string) $firstRowCells[6]->is->t);
    }

    public function test_export_rejects_empty_rows()
    {
        $response = $this->actingAs($this->adminUser())->postJson('/adminpanel/products/api/export', [
            'format' => 'csv',
            'rows' => '[]',
        ]);

        $response->assertStatus(422);

        $onlyEmptyStatusResponse = $this->actingAs($this->adminUser())->postJson('/adminpanel/products/api/export', [
            'format' => 'csv',
            'rows' => json_encode([$this->sampleRows()[1]]),
        ]);

        $onlyEmptyStatusResponse->assertStatus(422);
    }

    public function test_admin_can_export_filtered_api_products_with_filter_slug_in_filename()
    {
        $filteredRows = [$this->sampleRows()[0]];

        $csvResponse = $this->actingAs($this->adminUser())->post('/adminpanel/products/api/export', [
            'format' => 'csv',
            'category' => 'game-streaming',
            'filter' => 'Mobile Legends A-available',
            'rows' => json_encode($filteredRows),
        ]);

        $csvResponse->assertStatus(200);
        $this->assertStringContainsString(
            'vipayment-products-game-streaming-mobile-legends-a-available-',
            (string) $csvResponse->headers->get('Content-Disposition')
        );

        $csvContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvResponse->streamedContent());
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', trim($csvContent))));
        $this->assertCount(2, $lines);
        $this->assertSame(['ML5', 'Mobile Legends A', '5 Diamonds (5 + 0 Bonus)', '1400', '1540', '1463', 'available'], str_getcsv($lines[1]));

        $xlsxResponse = $this->actingAs($this->adminUser())->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'game-streaming',
            'filter' => 'Mobile Legends A',
            'rows' => json_encode($filteredRows),
        ]);

        $xlsxResponse->assertStatus(200);
        $this->assertStringContainsString(
            'vipayment-products-game-streaming-mobile-legends-a-',
            (string) $xlsxResponse->headers->get('Content-Disposition')
        );
    }

    public function test_bulk_add_can_import_exported_xlsx_and_filter_available_only()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        // Export .xlsx using the Get API Product export endpoint
        $exportResponse = $this->actingAs($admin)->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'game-streaming',
            'rows' => json_encode($this->sampleRows()),
        ]);
        $exportResponse->assertStatus(200);

        $exportedPath = $exportResponse->getFile()->getPathname();
        $tmpCopy = tempnam(sys_get_temp_dir(), 'bulk_xlsx_') . '.xlsx';
        copy($exportedPath, $tmpCopy);

        try {
            $uploaded = new UploadedFile(
                $tmpCopy,
                'vipayment-products.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $importResponse = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'only_available' => '1',
                'import_file' => $uploaded,
            ]);

            $importResponse->assertRedirect('/adminpanel/products');
            $importResponse->assertSessionHas('success', '1 Product created successfully.');

            $this->assertDatabaseHas('products', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'provider_item' => 'ML5',
                'name' => 'Mobile Legends A',
                'item' => '5 Diamonds (5 + 0 Bonus)',
                'cost_price' => 1400,
                'price' => 1540,
                'reseller_price' => 1463,
            ]);

            $this->assertDatabaseMissing('products', [
                'service_id' => $service->id,
                'provider_item' => 'FF10',
            ]);
        } finally {
            @unlink($tmpCopy);
        }
    }

    public function test_bulk_add_can_import_all_statuses_from_xlsx_and_csv()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        // Export .xlsx (only available rows) and import with only_available unchecked
        $exportResponse = $this->actingAs($admin)->post('/adminpanel/products/api/export', [
            'format' => 'xlsx',
            'category' => 'prepaid',
            'rows' => json_encode($this->sampleRows()),
        ]);
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'bulk_all_') . '.xlsx';
        copy($exportResponse->getFile()->getPathname(), $tmpXlsx);

        try {
            $uploadedXlsx = new UploadedFile(
                $tmpXlsx,
                'all-products.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $resXlsx = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'import_file' => $uploadedXlsx,
            ]);

            $resXlsx->assertRedirect('/adminpanel/products');
            $resXlsx->assertSessionHas('success', '1 Product created successfully.');

            $this->assertDatabaseHas('products', [
                'service_id' => $service->id,
                'provider_item' => 'ML5',
                'price' => 1540,
            ]);
            $this->assertDatabaseMissing('products', [
                'service_id' => $service->id,
                'provider_item' => 'FF10',
            ]);
        } finally {
            @unlink($tmpXlsx);
        }

        // Also test CSV upload with both available and empty rows when only_available is unchecked
        $csvAllContent = "\xEF\xBB\xBFproduct_code,product_name,product_item,cost_price,price,reseller_price,status\n"
            . "PLN20,PLN,\"Token 20.000\",20100,21000,19950,available\n"
            . "PLN50,PLN,\"Token 50.000\",50100,51500,49900,empty\n";
        $tmpCsvAll = tempnam(sys_get_temp_dir(), 'bulk_csv_all_') . '.csv';
        file_put_contents($tmpCsvAll, $csvAllContent);

        try {
            $uploadedCsvAll = new UploadedFile($tmpCsvAll, 'products-all.csv', 'text/csv', null, true);

            $resCsvAll = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'import_file' => $uploadedCsvAll,
            ]);

            $resCsvAll->assertRedirect('/adminpanel/products');
            $resCsvAll->assertSessionHas('success', '2 Product created successfully.');

            $this->assertDatabaseHas('products', [
                'service_id' => $service->id,
                'provider_item' => 'PLN50',
                'price' => 51500,
            ]);
        } finally {
            @unlink($tmpCsvAll);
        }

        // Also test CSV upload exported from Get API Product with only_available=1
        $csvContent = "\xEF\xBB\xBFproduct_code,product_name,product_item,cost_price,price,reseller_price,status\n"
            . "PLN100,PLN,\"Token 100.000\",100100,101000,99950,available\n"
            . "PLN200,PLN,\"Token 200.000\",200100,201000,199950,empty\n";
        $tmpCsv = tempnam(sys_get_temp_dir(), 'bulk_csv_') . '.csv';
        file_put_contents($tmpCsv, $csvContent);

        try {
            $uploadedCsv = new UploadedFile($tmpCsv, 'products.csv', 'text/csv', null, true);

            $resCsv = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'only_available' => '1',
                'import_file' => $uploadedCsv,
            ]);

            $resCsv->assertRedirect('/adminpanel/products');
            $resCsv->assertSessionHas('success', '1 Product created successfully.');

            $this->assertDatabaseHas('products', [
                'service_id' => $service->id,
                'provider_item' => 'PLN100',
                'name' => 'PLN',
                'item' => 'Token 100.000',
                'price' => 101000,
            ]);
            $this->assertDatabaseMissing('products', [
                'service_id' => $service->id,
                'provider_item' => 'PLN200',
            ]);
        } finally {
            @unlink($tmpCsv);
        }
    }

    public function test_bulk_add_manual_textarea_still_works()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        $res = $this->actingAs($admin)->post('/adminpanel/products/bulk', [
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'bulk' => "313,diamond,86 diamond,19000\n314,diamond,172 diamond,38000",
        ]);

        $res->assertRedirect('/adminpanel/products');
        $res->assertSessionHas('success', '2 Product created successfully.');

        $this->assertDatabaseHas('products', [
            'service_id' => $service->id,
            'provider_item' => '313',
            'item' => '86 diamond',
            'price' => 19000,
        ]);
    }

    public function test_admin_products_displays_cost_sell_and_reseller_prices_and_crud_saves_them()
    {
        $admin = $this->adminUser();
        $service = Services::firstOrFail();
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        $storeRes = $this->actingAs($admin)->post('/adminpanel/products/add', [
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'provider_item' => 'COST-TEST-1',
            'name' => 'Test Brand',
            'item' => '100 Diamonds',
            'cost_price' => 25000,
            'price' => 28000,
            'reseller_price' => 26500,
        ]);
        $storeRes->assertRedirect('/adminpanel/products/add');

        $product = Products::where('provider_item', 'COST-TEST-1')->firstOrFail();
        $this->assertSame(25000, (int) $product->cost_price);
        $this->assertSame(28000, (int) $product->price);
        $this->assertSame(26500, (int) $product->reseller_price);

        $indexRes = $this->actingAs($admin)->get('/adminpanel/products');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('id="filter_service_id"', false);
        $indexRes->assertSee('Price (Cost / Sell / Reseller)', false);
        $indexRes->assertSee('<th>Last Updated</th>', false);
        $indexRes->assertDontSee('<th>Provider ID</th>', false);
        $indexRes->assertSee('Cost:', false);
        $indexRes->assertSee('Sell:', false);
        $indexRes->assertSee('Reseller:', false);
        $indexRes->assertSee('Rp. 25.000', false);
        $indexRes->assertSee('Rp. 28.000', false);
        $indexRes->assertSee('Rp. 26.500', false);

        $editForm = $this->actingAs($admin)->get('/adminpanel/products/' . $product->id . '/edit');
        $editForm->assertStatus(200);
        $editForm->assertSee('name="cost_price"', false);
        $editForm->assertSee('name="reseller_price"', false);

        $updateRes = $this->actingAs($admin)->post('/adminpanel/products/' . $product->id . '/edit', [
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'provider_item' => 'COST-TEST-1',
            'name' => 'Test Brand',
            'item' => '100 Diamonds',
            'cost_price' => 24500,
            'price' => 29000,
            'reseller_price' => 27000,
        ]);
        $updateRes->assertRedirect('/adminpanel/products');

        $product->refresh();
        $this->assertSame(24500, (int) $product->cost_price);
        $this->assertSame(29000, (int) $product->price);
        $this->assertSame(27000, (int) $product->reseller_price);
    }

    public function test_admin_products_can_filter_by_service()
    {
        $admin = $this->adminUser();
        $provider = Providers::first();
        if (!$provider) {
            $provider = new Providers();
            $provider->name = 'VIPayment';
            $provider->save();
        }

        $serviceA = new Services();
        $serviceA->name = 'Filter Service A';
        $serviceA->category = 'game';
        $serviceA->description = 'Test A';
        $serviceA->image = 'a.png';
        $serviceA->slug = 'filter-service-a';
        $serviceA->required_form = 0;
        $serviceA->form_fields = json_encode([]);
        $serviceA->save();

        $serviceB = new Services();
        $serviceB->name = 'Filter Service B';
        $serviceB->category = 'game';
        $serviceB->description = 'Test B';
        $serviceB->image = 'b.png';
        $serviceB->slug = 'filter-service-b';
        $serviceB->required_form = 0;
        $serviceB->form_fields = json_encode([]);
        $serviceB->save();

        $prodA = new Products();
        $prodA->service_id = $serviceA->id;
        $prodA->provider_id = $provider->id;
        $prodA->provider_item = 'FILT-A';
        $prodA->name = 'Filter Brand A';
        $prodA->item = 'Unique Item Alpha';
        $prodA->price = 10000;
        $prodA->save();

        $prodB = new Products();
        $prodB->service_id = $serviceB->id;
        $prodB->provider_id = $provider->id;
        $prodB->provider_item = 'FILT-B';
        $prodB->name = 'Filter Brand B';
        $prodB->item = 'Unique Item Beta';
        $prodB->price = 20000;
        $prodB->save();

        $filteredRes = $this->actingAs($admin)->get('/adminpanel/products?service_id=' . $serviceA->id);
        $filteredRes->assertStatus(200);
        $filteredRes->assertSee('Unique Item Alpha');
        $filteredRes->assertDontSee('Unique Item Beta');
    }
}
