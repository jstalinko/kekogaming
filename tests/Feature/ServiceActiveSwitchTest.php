<?php

namespace Tests\Feature;

use App\Models\Services;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceActiveSwitchTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createService(string $name, bool $active = true): Services
    {
        $service = new Services();
        $service->name = $name;
        $service->category = 'game';
        $service->description = 'Deskripsi ' . $name;
        $service->image = 'default.png';
        $service->slug = strtolower(str_replace(' ', '-', $name));
        $service->required_form = 1;
        $service->form_fields = json_encode(['User ID']);
        $service->active = $active;
        $service->save();

        return $service;
    }

    public function test_services_table_has_active_boolean_column()
    {
        $this->assertTrue(Schema::hasColumn('services', 'active'));
    }

    public function test_admin_can_toggle_service_active_switch()
    {
        $service = $this->createService('Toggle Service Test', true);
        $admin = $this->adminUser();

        $listResponse = $this->actingAs($admin)->get('/adminpanel/services');
        $listResponse->assertStatus(200);
        $listResponse->assertSee('serviceSwitch' . $service->id, false);
        $listResponse->assertSee('toggleServiceActive(this)', false);

        $offResponse = $this->actingAs($admin)->postJson('/adminpanel/services/' . $service->id . '/toggle', [
            'active' => 0,
        ]);
        $offResponse->assertStatus(200)->assertJson([
            'success' => true,
            'active' => false,
        ]);
        $this->assertFalse($service->fresh()->active);

        $onResponse = $this->actingAs($admin)->postJson('/adminpanel/services/' . $service->id . '/toggle', [
            'active' => 1,
        ]);
        $onResponse->assertStatus(200)->assertJson([
            'success' => true,
            'active' => true,
        ]);
        $this->assertTrue($service->fresh()->active);
    }

    public function test_admin_can_create_and_update_service_active_status_via_form()
    {
        $admin = $this->adminUser();

        $createResponse = $this->actingAs($admin)->post('/adminpanel/services/add', [
            'name' => 'Inactive Form Service',
            'category' => 'game',
            'description' => 'Test',
            'required_form' => 1,
            'form_fields' => ['User ID'],
            'active' => '0',
        ]);
        $createResponse->assertRedirect('/adminpanel/services/add');

        $created = Services::where('slug', 'inactive-form-service')->firstOrFail();
        $this->assertFalse($created->active);

        $updateResponse = $this->actingAs($admin)->post('/adminpanel/services/' . $created->id . '/edit', [
            'name' => 'Inactive Form Service',
            'category' => 'game',
            'description' => 'Test updated',
            'required_form' => 1,
            'form_fields' => ['User ID'],
            'active' => '1',
        ]);
        $updateResponse->assertRedirect('/adminpanel/services');
        $this->assertTrue($created->fresh()->active);
    }

    public function test_homepages_and_search_only_show_active_services()
    {
        $activeService = $this->createService('Active Unique Game XYZ', true);
        $inactiveService = $this->createService('Hidden Inactive Game ABC', false);
        $admin = $this->adminUser();

        // Public homepage (/)
        $publicHome = $this->get('/');
        $publicHome->assertStatus(200);
        $publicHome->assertSee($activeService->name);
        $publicHome->assertDontSee($inactiveService->name);

        // User/Member homepage (/dashboard)
        $userHome = $this->actingAs($admin)->get('/dashboard');
        $userHome->assertStatus(200);
        $userHome->assertSee($activeService->name);
        $userHome->assertDontSee($inactiveService->name);

        // Search API (/api/search)
        $searchRes = $this->getJson('/api/search?q=Game');
        $searchRes->assertStatus(200);
        $searchRes->assertSee($activeService->name);
        $searchRes->assertDontSee($inactiveService->name);

        // Admin services list still displays both so admin can switch them back on
        $adminServices = $this->actingAs($admin)->get('/adminpanel/services');
        $adminServices->assertStatus(200);
        $adminServices->assertSee($activeService->name);
        $adminServices->assertSee($inactiveService->name);
    }
}
