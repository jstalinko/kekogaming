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

    public function test_homepage_categories_match_admin_add_service_categories()
    {
        $addResponse = $this->actingAs($this->adminUser())->get('/adminpanel/services/add');
        $addResponse->assertStatus(200);

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);

        foreach (Services::CATEGORIES as $key => $meta) {
            $addResponse->assertSee('value="' . $key . '"', false);
            $homeResponse->assertSee('data-cat-target="' . $key . '"', false);
            $homeResponse->assertSee('id="' . $key . '"', false);
            $homeResponse->assertSee($meta['label'], false);
        }

        $homeResponse->assertSee('data-cat-target="all"', false);
    }

    public function test_services_added_with_admin_categories_render_on_homepage()
    {
        $testCategories = ['voucher', 'pln', 'prepaid', 'postpaid', 'sosmed', 'internet'];

        foreach ($testCategories as $cat) {
            $service = new Services();
            $service->name = 'Layanan ' . strtoupper($cat);
            $service->category = $cat;
            $service->description = 'Deskripsi ' . $cat;
            $service->image = 'default.png';
            $service->slug = 'layanan-' . $cat;
            $service->required_form = 1;
            $service->form_fields = json_encode(['User ID']);
            $service->save();
        }

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);

        foreach ($testCategories as $cat) {
            $homeResponse->assertSee('Layanan ' . strtoupper($cat));
            $homeResponse->assertSee('/order/layanan-' . $cat, false);
        }
    }
}
