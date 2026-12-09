<?php

namespace Tests\Feature;

use App\Models\Posts;
use Database\Seeders\PageSeeder;
use Tests\TestCase;

class FooterPagesTest extends TestCase
{
    private array $expectedPages = [
        'kebijakan-privasi' => 'Kebijakan Privasi',
        'syarat-ketentuan' => 'Syarat Ketentuan',
        'ketentuan-pengembalian-dana' => 'Ketentuan Pengembalian Dana',
        'panduan-program-referral' => 'Panduan Program Referral',
        'panduan-program-reseller' => 'Panduan Program Reseller',
    ];

    public function test_page_seeder_is_idempotent_and_creates_all_footer_pages()
    {
        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        foreach ($this->expectedPages as $slug => $title) {
            $pages = Posts::where('slug', $slug)->where('type', 'page')->get();
            $this->assertCount(1, $pages, "Expected exactly 1 page for slug {$slug}");
            $this->assertSame($title, $pages->first()->title);
        }
    }

    public function test_homepage_footer_contains_all_page_links()
    {
        $this->seed(PageSeeder::class);

        $response = $this->get('/');
        $response->assertStatus(200);

        foreach ($this->expectedPages as $slug => $title) {
            $response->assertSee('/p/' . $slug, false);
            $response->assertSee($title);
        }
    }

    public function test_all_seeded_footer_pages_render_successfully()
    {
        $this->seed(PageSeeder::class);

        foreach ($this->expectedPages as $slug => $title) {
            $response = $this->get('/p/' . $slug);
            $response->assertStatus(200);
            $response->assertSee($title);
            $response->assertSee('PAGE');
        }
    }

    public function test_unknown_page_slug_returns_404()
    {
        $response = $this->get('/p/halaman-tidak-ditemukan-xyz');
        $response->assertStatus(404);
    }
}
