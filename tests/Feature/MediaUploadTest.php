<?php

namespace Binod\BootstrapSnippet\Tests\Feature;

use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Feature tests for MediaController (image upload endpoint).
 *
 * Covers: successful upload, validation rules (file required, must be image,
 * max file size), and correct JSON response shape.
 *
 */
#[CoversClass(\Binod\BootstrapSnippet\Http\Controllers\MediaController::class)]
class MediaUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Fake the 'public' disk — matches the default upload_disk in
        // bootstrap-snippet.php ('public').  Nothing touches the real filesystem.
        Storage::fake('public');
    }

    // ── POST /media/upload ───────────────────────────────────────────────

    #[Test]
    public function upload_returns_200_with_url_and_path_for_valid_image(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 800, 600);

        $response = $this->postJson('/snippet-builder/media/upload', [
            'file' => $file,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['success', 'url', 'path'])
            ->assertJson(['success' => true]);
    }

    #[Test]
    public function upload_stores_file_on_the_configured_disk_and_path(): void
    {
        $file = UploadedFile::fake()->image('hero.png');

        $response = $this->postJson('/snippet-builder/media/upload', ['file' => $file]);

        $storedPath = $response->json('path');

        // Path must start with the configured upload_path
        $this->assertStringStartsWith('snippet-uploads/', $storedPath);

        // File must physically exist on the fake disk
        Storage::disk('public')->assertExists($storedPath);
    }

    #[Test]
    public function upload_returns_a_publicly_accessible_url(): void
    {
        $file = UploadedFile::fake()->image('banner.jpg');

        $response = $this->postJson('/snippet-builder/media/upload', ['file' => $file]);

        $url = $response->json('url');

        $this->assertNotEmpty($url);
        $this->assertIsString($url);
    }

    #[Test]
    public function upload_rejects_request_with_no_file(): void
    {
        $this->postJson('/snippet-builder/media/upload', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    #[Test]
    public function upload_rejects_non_image_files(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->postJson('/snippet-builder/media/upload', ['file' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    #[Test]
    public function upload_rejects_files_larger_than_5mb(): void
    {
        // Create a fake image slightly over the 5120 KB limit
        $file = UploadedFile::fake()->image('huge.jpg')->size(5200);

        $this->postJson('/snippet-builder/media/upload', ['file' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    #[Test]
    public function upload_accepts_files_exactly_at_the_5mb_limit(): void
    {
        $file = UploadedFile::fake()->image('ok.jpg')->size(5120);

        $this->postJson('/snippet-builder/media/upload', ['file' => $file])
            ->assertOk();
    }

    #[Test]
    public function upload_accepts_png_images(): void
    {
        $file = UploadedFile::fake()->image('icon.png');

        $this->postJson('/snippet-builder/media/upload', ['file' => $file])
            ->assertOk()
            ->assertJson(['success' => true]);
    }
}
