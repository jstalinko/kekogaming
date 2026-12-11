<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminUsersBulkActionTest extends TestCase
{
    use DatabaseTransactions;

    private int $phoneSeq = 1000;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    private function createUser(string $name, string $email, string $level = 'user'): User
    {
        $this->phoneSeq++;
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->phone = '0899' . str_pad((string) $this->phoneSeq, 8, '0', STR_PAD_LEFT);
        $user->password = bcrypt('password');
        $user->level = $level;
        $user->balance = 0;
        $user->apikey = 'bulk-test-key-' . uniqid();
        $user->save();

        return $user;
    }

    public function test_admin_users_page_renders_multiselect_checkboxes_and_bulk_action_controls()
    {
        $admin = $this->adminUser();
        $userA = $this->createUser('Bulk Alpha', 'bulk-alpha@example.com', 'user');
        $userB = $this->createUser('Bulk Beta', 'bulk-beta@example.com', 'reseller');

        $response = $this->actingAs($admin)->get('/adminpanel/users');

        $response->assertStatus(200);
        $response->assertSee('id="selectAllUsers"', false);
        $response->assertSee('id="bulkTargetLevel"', false);
        $response->assertSee('id="btnBulkMoveLevel"', false);
        $response->assertSee('id="btnBulkDelete"', false);
        $response->assertSee(route('adminpanel.users.bulk'), false);
        $response->assertSee('value="' . $userA->id . '"', false);
        $response->assertSee('value="' . $userB->id . '"', false);
        $response->assertSee('Move to Reseller');
        $response->assertSee('Move to User');
        $response->assertSee('Move to Admin');
        $response->assertSee('Move to Banned');
    }

    public function test_admin_can_bulk_move_users_to_reseller_and_other_levels()
    {
        $admin = $this->adminUser();
        $u1 = $this->createUser('Move One', 'move-one@example.com', 'user');
        $u2 = $this->createUser('Move Two', 'move-two@example.com', 'user');
        $u3 = $this->createUser('Stay Untouched', 'stay-untouched@example.com', 'user');

        // Move u1 and u2 to reseller
        $resReseller = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'reseller',
            'user_ids' => [$u1->id, $u2->id],
        ]);
        $resReseller->assertRedirect('/adminpanel/users');
        $resReseller->assertSessionHas('success');

        $this->assertSame('reseller', $u1->fresh()->level);
        $this->assertSame('reseller', $u2->fresh()->level);
        $this->assertSame('user', $u3->fresh()->level);

        // Move u1 and u2 to admin
        $resAdmin = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'admin',
            'user_ids' => [$u1->id, $u2->id],
        ]);
        $resAdmin->assertRedirect('/adminpanel/users');
        $resAdmin->assertSessionHas('success');
        $this->assertSame('admin', $u1->fresh()->level);
        $this->assertSame('admin', $u2->fresh()->level);

        // Move u1 to banned
        $resBanned = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'banned',
            'user_ids' => [$u1->id],
        ]);
        $resBanned->assertRedirect('/adminpanel/users');
        $resBanned->assertSessionHas('success');
        $this->assertSame('banned', $u1->fresh()->level);

        // Move u1 and u2 back to user
        $resUser = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'user',
            'user_ids' => [$u1->id, $u2->id],
        ]);
        $resUser->assertRedirect('/adminpanel/users');
        $resUser->assertSessionHas('success');
        $this->assertSame('user', $u1->fresh()->level);
        $this->assertSame('user', $u2->fresh()->level);
    }

    public function test_admin_can_bulk_delete_selected_users()
    {
        $admin = $this->adminUser();
        $u1 = $this->createUser('Delete One', 'del-one@example.com', 'user');
        $u2 = $this->createUser('Delete Two', 'del-two@example.com', 'reseller');
        $keep = $this->createUser('Keep Me', 'keep-me@example.com', 'user');

        $response = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'delete',
            'user_ids' => [$u1->id, $u2->id],
        ]);

        $response->assertRedirect('/adminpanel/users');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $u1->id]);
        $this->assertDatabaseMissing('users', ['id' => $u2->id]);
        $this->assertDatabaseHas('users', ['id' => $keep->id]);
    }

    public function test_bulk_action_protects_logged_in_admin_from_self_delete_or_demotion()
    {
        $admin = $this->adminUser();
        $other = $this->createUser('Other User', 'other-protect@example.com', 'user');

        // Selecting only self for delete -> error, still exists
        $selfDeleteOnly = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'delete',
            'user_ids' => [$admin->id],
        ]);
        $selfDeleteOnly->assertRedirect('/adminpanel/users');
        $selfDeleteOnly->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Selecting only self for demotion -> error, still admin
        $selfDemoteOnly = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'reseller',
            'user_ids' => [$admin->id],
        ]);
        $selfDemoteOnly->assertRedirect('/adminpanel/users');
        $selfDemoteOnly->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->level);

        // Selecting self + another user for reseller -> other updated, self stays admin
        $mixedMove = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'reseller',
            'user_ids' => [$admin->id, $other->id],
        ]);
        $mixedMove->assertRedirect('/adminpanel/users');
        $mixedMove->assertSessionHas('success');
        $this->assertSame('reseller', $other->fresh()->level);
        $this->assertSame('admin', $admin->fresh()->level);

        // Selecting self + another user for delete -> other deleted, self preserved
        $mixedDelete = $this->actingAs($admin)->post('/adminpanel/users/bulk-action', [
            'action' => 'delete',
            'user_ids' => [$admin->id, $other->id],
        ]);
        $mixedDelete->assertRedirect('/adminpanel/users');
        $mixedDelete->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $other->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_single_user_level_change_supports_delete_banned_and_self_protection()
    {
        $admin = $this->adminUser();
        $target = $this->createUser('Single Target', 'single-target@example.com', 'user');

        // Change to banned
        $this->actingAs($admin)->post('/adminpanel/users/level', [
            's' => 'banned',
            'id' => $target->id,
        ])
            ->assertRedirect('/adminpanel/users')
            ->assertSessionHas('success');
        $this->assertSame('banned', $target->fresh()->level);

        // Single delete actually deletes record
        $this->actingAs($admin)->post('/adminpanel/users/level', [
            's' => 'delete',
            'id' => $target->id,
        ])
            ->assertRedirect('/adminpanel/users')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);

        // Cannot delete self via single action
        $this->actingAs($admin)->post('/adminpanel/users/level', [
            's' => 'delete',
            'id' => $admin->id,
        ])
            ->assertRedirect('/adminpanel/users')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_bulk_action_validates_selection_and_action_and_blocks_non_admins()
    {
        $admin = $this->adminUser();
        $regular = $this->createUser('Regular Guy', 'regular-guy@example.com', 'user');
        $victim = $this->createUser('Victim User', 'victim-user@example.com', 'user');

        // Empty selection rejected
        $this->actingAs($admin)->from('/adminpanel/users')->post('/adminpanel/users/bulk-action', [
            'action' => 'reseller',
            'user_ids' => [],
        ])->assertRedirect('/adminpanel/users')->assertSessionHasErrors('user_ids');

        // Invalid action rejected
        $this->actingAs($admin)->from('/adminpanel/users')->post('/adminpanel/users/bulk-action', [
            'action' => 'superadmin',
            'user_ids' => [$victim->id],
        ])->assertRedirect('/adminpanel/users')->assertSessionHasErrors('action');

        // Non-admin blocked by admin middleware
        $this->actingAs($regular)->post('/adminpanel/users/bulk-action', [
            'action' => 'delete',
            'user_ids' => [$victim->id],
        ])->assertRedirect('/?wtf');

        $this->assertDatabaseHas('users', ['id' => $victim->id, 'level' => 'user']);
    }
}
