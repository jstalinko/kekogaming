<?php

namespace Tests\Feature;

use App\Models\Posts;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminPostsEditorTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    public function test_admin_post_add_and_edit_pages_render_textarea_and_rich_editor_modes()
    {
        $admin = $this->adminUser();

        $addRes = $this->actingAs($admin)->get('/adminpanel/posts/add');
        $addRes->assertStatus(200);
        $addRes->assertSee('id="btnModeTextarea"', false);
        $addRes->assertSee('id="btnModeRich"', false);
        $addRes->assertSee('Textarea');
        $addRes->assertSee('Rich Editor');
        $addRes->assertSee('id="richEditorWrapper"', false);

        // Create a post with rich HTML content
        $createRes = $this->actingAs($admin)->post('/adminpanel/posts/add', [
            'type' => 'post',
            'title' => 'Rich Editor Test Post',
            'content' => '<h3>Judul</h3><p>Konten <strong>tebal</strong></p>',
        ]);
        $createRes->assertRedirect('/adminpanel/posts');

        $post = Posts::where('title', 'Rich Editor Test Post')->firstOrFail();
        $this->assertSame('<h3>Judul</h3><p>Konten <strong>tebal</strong></p>', $post->content);

        // Edit page also renders both modes and loads existing content
        $editRes = $this->actingAs($admin)->get('/adminpanel/posts/' . $post->id . '/edit');
        $editRes->assertStatus(200);
        $editRes->assertSee('id="btnModeTextarea"', false);
        $editRes->assertSee('id="btnModeRich"', false);
        $editRes->assertSee('Rich Editor Test Post');
    }
}
