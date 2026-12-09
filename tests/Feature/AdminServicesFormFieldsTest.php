<?php

namespace Tests\Feature;

use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminServicesFormFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    public function test_admin_services_truncates_and_wraps_long_required_form_fields_with_view_more()
    {
        $longFields = 'User ID, Server|os_asia:Asia,os_usa:America,os_euro:Eropa,os_cht:TW_HK_MO';
        $shortFields = 'User ID, Zone ID';

        $response = $this->actingAs($this->adminUser())->get('/adminpanel/services');

        $response->assertStatus(200);
        $response->assertSee('form-fields-cell', false);
        $response->assertSee('max-width: 260px', false);
        $response->assertSee('overflow-wrap: anywhere', false);

        // Long field should be truncated in .fields-short with full text in .fields-full and View more button
        $response->assertSee('fields-short', false);
        $response->assertSee('fields-full d-none', false);
        $response->assertSee(Str::limit($longFields, 45), false);
        $response->assertSee($longFields, false);
        $response->assertSee('View more', false);
        $response->assertSee('toggleFormFields(this)', false);

        // Short field should appear normally
        $response->assertSee($shortFields, false);
    }

    public function test_admin_services_handles_empty_or_non_array_form_fields_safely()
    {
        $service = new Services();
        $service->name = 'Test Empty Fields';
        $service->category = 'game';
        $service->description = 'Test';
        $service->image = 'default.png';
        $service->slug = 'test-empty-fields';
        $service->required_form = 1;
        $service->form_fields = json_encode(null);
        $service->save();

        $response = $this->actingAs($this->adminUser())->get('/adminpanel/services');

        $response->assertStatus(200);
        $response->assertSee('Test Empty Fields');
    }
}
