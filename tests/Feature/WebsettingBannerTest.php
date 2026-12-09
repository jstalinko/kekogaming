<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WebsettingBannerTest extends TestCase
{
    private ?string $originalBannersJson = null;
    private bool $hadBannersJson = false;
    private array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $jsonPath = storage_path('app/banners.json');
        $this->hadBannersJson = file_exists($jsonPath);
        if ($this->hadBannersJson) {
            $this->originalBannersJson = file_get_contents($jsonPath);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $jsonPath = storage_path('app/banners.json');
        if ($this->hadBannersJson && $this->originalBannersJson !== null) {
            file_put_contents($jsonPath, $this->originalBannersJson);
        } elseif (!$this->hadBannersJson && file_exists($jsonPath)) {
            unlink($jsonPath);
        }

        parent::tearDown();
    }

    private function adminUser(): User
    {
        return User::where('level', 'admin')->firstOrFail();
    }

    public function test_websetting_page_renders_direct_delete_and_upload_save_controls()
    {
        $response = $this->actingAs($this->adminUser())->get('/adminpanel/websetting');

        $response->assertStatus(200);
        $response->assertSee('/adminpanel/websetting/banner/save', false);
        $response->assertSee('/adminpanel/websetting/banner/delete', false);
        $response->assertSee('Upload &amp; Simpan Banner', false);
        $response->assertSee('banner-auto-compress', false);
        $response->assertDontSee('delete_banners[]', false);
    }

    public function test_banner_image_at_or_above_2mb_is_auto_compressed_to_at_most_50_percent()
    {
        $tmpPath = sys_get_temp_dir() . '/big_banner_' . uniqid() . '.png';
        $im = imagecreatetruecolor(1200, 800);
        for ($y = 0; $y < 800; $y += 2) {
            for ($x = 0; $x < 1200; $x += 2) {
                $color = imagecolorallocate($im, ($x * 7 + $y) % 256, ($y * 13 + $x) % 256, (($x ^ $y) * 5) % 256);
                imagefilledrectangle($im, $x, $y, $x + 1, $y + 1, $color);
            }
        }
        // Save with compression level 0 (uncompressed PNG) so size is > 2MB
        imagepng($im, $tmpPath, 0);
        imagedestroy($im);

        $originalSize = filesize($tmpPath);
        $this->assertGreaterThanOrEqual(2 * 1024 * 1024, $originalSize);

        $uploadedFile = new UploadedFile($tmpPath, 'big-banner.png', 'image/png', null, true);

        $response = $this->actingAs($this->adminUser())->post('/adminpanel/websetting/banner/save', [
            'banners_submitted' => '1',
            'new_banners' => [$uploadedFile],
            'new_banner_title' => 'Banner Besar',
            'new_banner_url' => '',
        ]);

        if (file_exists($tmpPath)) {
            unlink($tmpPath);
        }

        $response->assertRedirect('/adminpanel/websetting');
        $response->assertSessionHas('success');

        $banners = getWebBanners();
        $this->assertCount(1, $banners);
        $savedPath = public_path($banners[0]['image']);
        $this->createdFiles[] = $savedPath;

        $this->assertFileExists($savedPath);
        $compressedSize = filesize($savedPath);
        $this->assertLessThanOrEqual((int) floor($originalSize * 0.5), $compressedSize);
        $this->assertNotFalse(@imagecreatefromstring(file_get_contents($savedPath)));
    }

    public function test_admin_can_upload_and_save_banner_directly()
    {
        $file = UploadedFile::fake()->image('promo.png', 800, 300);

        $response = $this->actingAs($this->adminUser())->post('/adminpanel/websetting/banner/save', [
            'banners_submitted' => '1',
            'existing_banners' => ['assets/frontend/img/banner2.jpg'],
            'banner_titles' => ['Banner 2'],
            'banner_urls' => [''],
            'new_banners' => [$file],
            'new_banner_title' => 'Promo Baru',
            'new_banner_url' => '/order/mobile-legends',
        ]);

        $response->assertRedirect('/adminpanel/websetting');
        $response->assertSessionHas('success');

        $banners = getWebBanners();
        $this->assertCount(2, $banners);
        $this->assertSame('Promo Baru', $banners[1]['title']);
        $this->assertSame('/order/mobile-legends', $banners[1]['url']);
        $this->assertFileExists(public_path($banners[1]['image']));

        $this->createdFiles[] = public_path($banners[1]['image']);
    }

    public function test_admin_can_delete_all_banners_down_to_zero_without_default_fallback()
    {
        $file = UploadedFile::fake()->image('temp.jpg', 600, 200);

        $this->actingAs($this->adminUser())->post('/adminpanel/websetting/banner/save', [
            'banners_submitted' => '1',
            'new_banners' => [$file],
            'new_banner_title' => 'Single Banner',
            'new_banner_url' => '',
        ])->assertRedirect('/adminpanel/websetting');

        $banners = getWebBanners();
        $this->assertCount(1, $banners);
        $uploadedPath = public_path($banners[0]['image']);
        $this->createdFiles[] = $uploadedPath;
        $this->assertFileExists($uploadedPath);

        $deleteResponse = $this->actingAs($this->adminUser())->post('/adminpanel/websetting/banner/delete', [
            'index' => 0,
        ]);

        $deleteResponse->assertRedirect('/adminpanel/websetting');
        $deleteResponse->assertSessionHas('success');
        $this->assertCount(0, getWebBanners());
        $this->assertFileDoesNotExist($uploadedPath);

        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('cyberHeroCarousel', false);
    }

    public function test_invalid_banner_file_type_returns_error()
    {
        $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

        $response = $this->actingAs($this->adminUser())->post('/adminpanel/websetting/banner/save', [
            'banners_submitted' => '1',
            'existing_banners' => ['assets/frontend/img/banner2.jpg'],
            'banner_titles' => ['Banner 2'],
            'banner_urls' => [''],
            'new_banners' => [$badFile],
        ]);

        $response->assertRedirect('/adminpanel/websetting');
        $response->assertSessionHas('error');
    }
}
