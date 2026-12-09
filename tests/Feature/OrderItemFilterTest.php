<?php

namespace Tests\Feature;

use App\Models\Products;
use App\Models\Services;
use Tests\TestCase;

class OrderItemFilterTest extends TestCase
{
    public function test_order_page_displays_pilih_item_filters_search_and_load_more()
    {
        $service = Services::where('slug', 'mobile-legends')->firstOrFail();
        $productCount = Products::where('service_id', $service->id)->count();

        $response = $this->get('/order/mobile-legends');

        $response->assertStatus(200);
        $response->assertSee('Pilih Item');
        $response->assertDontSee('Pilih Nominal Layanan');

        // Filter buttons
        $response->assertSee('Termurah');
        $response->assertSee('Termahal');
        $response->assertSee('Terlaris');

        // Search bar & Load more
        $response->assertSee('id="itemSearchInput"', false);
        $response->assertSee('id="loadMoreItemsBtn"', false);
        $response->assertSee('Muat Lebih Banyak');

        if ($productCount > 12) {
            $response->assertSee('+' . ($productCount - 12));
        }

        // Data attributes for price, sold count, and search name
        $response->assertSee('data-price="', false);
        $response->assertSee('data-sold="', false);
        $response->assertSee('data-name="', false);
    }

    public function test_order_page_hides_load_more_when_items_fit_initial_limit()
    {
        $service = Services::where('slug', 'genshin-impact')->firstOrFail();
        $productCount = Products::where('service_id', $service->id)->count();
        $this->assertLessThanOrEqual(12, $productCount);

        $response = $this->get('/order/genshin-impact');
        $response->assertStatus(200);
        $response->assertSee('id="loadMoreWrap" class="text-center mt-3 d-none"', false);
    }

    public function test_unknown_service_slug_returns_404()
    {
        $this->get('/order/game-tidak-ada-xyz')->assertStatus(404);
    }
}
