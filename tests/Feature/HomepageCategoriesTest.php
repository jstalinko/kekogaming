<?php

namespace Tests\Feature;

use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomepageCategoriesTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(string $category, string $name, string $slug, bool $active = true): Services
    {
        $service = new Services();
        $service->name = $name;
        $service->category = $category;
        $service->description = 'Deskripsi ' . $category;
        $service->image = 'default.png';
        $service->slug = $slug;
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = $active;
        $service->save();

        return $service;
    }

    public function test_homepage_only_displays_categories_with_available_active_services()
    {
        $addResponse = $this->actingAs($this->adminUser())->get('/adminpanel/services/add');
        $addResponse->assertStatus(200);

        // Admin add-service form must still list all supported categories
        foreach (Services::CATEGORIES as $key => $meta) {
            $addResponse->assertSee('value="' . $key . '"', false);
        }

        // Determine which categories currently have active services in DB
        $activeCategories = Services::active()
            ->pluck('category')
            ->unique()
            ->all();

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);

        foreach (Services::CATEGORIES as $key => $meta) {
            if (in_array($key, $activeCategories, true)) {
                $homeResponse->assertSee('data-cat-target="' . $key . '"', false);
                $homeResponse->assertSee('id="' . $key . '"', false);
                $homeResponse->assertSee($meta['label'], false);
            } else {
                $homeResponse->assertDontSee('data-cat-target="' . $key . '"', false);
                $homeResponse->assertDontSee('id="' . $key . '"', false);
            }
        }

        if (count($activeCategories) > 1) {
            $homeResponse->assertSee('data-cat-target="all"', false);
        } else {
            $homeResponse->assertDontSee('data-cat-target="all"', false);
        }

        if (in_array('lainnya', $activeCategories, true)) {
            $homeResponse->assertSee('href="#lainnya"', false);
        } else {
            $homeResponse->assertDontSee('href="#lainnya"', false);
        }
    }

    public function test_category_menu_appears_only_when_service_is_active_and_hides_when_inactive()
    {
        // Inactive service in pulsa should NOT display the pulsa menu on homepage
        $inactivePulsa = $this->createService('pulsa', 'Pulsa Nonaktif', 'pulsa-nonaktif', false);

        $beforeResponse = $this->get('/');
        $beforeResponse->assertStatus(200);
        $beforeResponse->assertDontSee('data-cat-target="pulsa"', false);
        $beforeResponse->assertDontSee('id="pulsa"', false);

        // Activating the pulsa service makes the pulsa menu and "Semua" button appear
        $inactivePulsa->active = true;
        $inactivePulsa->save();

        $afterResponse = $this->get('/');
        $afterResponse->assertStatus(200);
        $afterResponse->assertSee('data-cat-target="pulsa"', false);
        $afterResponse->assertSee('id="pulsa"', false);
        $afterResponse->assertSee('Pulsa Nonaktif');
        $afterResponse->assertSee('data-cat-target="all"', false);
    }

    public function test_services_added_with_admin_categories_render_on_homepage()
    {
        $testCategories = ['voucher', 'pln', 'prepaid', 'postpaid', 'sosmed', 'internet', 'lainnya'];

        foreach ($testCategories as $cat) {
            $this->createService($cat, 'Layanan ' . strtoupper($cat), 'layanan-' . $cat, true);
        }

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);

        foreach ($testCategories as $cat) {
            $homeResponse->assertSee('data-cat-target="' . $cat . '"', false);
            $homeResponse->assertSee('Layanan ' . strtoupper($cat));
            $homeResponse->assertSee('/order/layanan-' . $cat, false);
        }

        $homeResponse->assertSee('data-cat-target="all"', false);
        $homeResponse->assertSee('href="#lainnya"', false);
    }
}
