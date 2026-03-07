<?php

namespace Binod\BootstrapSnippet\Tests\Feature;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Support\TableName;
use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Feature tests for SnippetComponent CRUD and publish/unpublish actions.
 *
 * Covers: index, create, store, edit, update, destroy, publish, unpublish,
 * and preview actions on ComponentController.
 */
#[CoversClass(\Binod\BootstrapSnippet\Http\Controllers\ComponentController::class)]
class ComponentCrudTest extends TestCase
{
    // ── GET / (index) ────────────────────────────────────────────────────

    #[Test]
    public function index_returns_200(): void
    {
        $this->get('/snippet-builder')->assertOk();
    }

    #[Test]
    public function index_only_shows_published_active_components_to_guests(): void
    {
        SnippetComponent::create(['name_bsc' => 'Draft One']);
        SnippetComponent::create(['name_bsc' => 'Published One', 'status_bsc' => 'published']);
        SnippetComponent::create(['name_bsc' => 'Inactive', 'status_bsc' => 'published', 'is_active_bsc' => false]);

        $response = $this->get('/snippet-builder');
        $response->assertSee('Published One');
        $response->assertDontSee('Draft One');
        $response->assertDontSee('Inactive');
    }

    // ── GET /create ──────────────────────────────────────────────────────

    #[Test]
    public function create_returns_200(): void
    {
        $this->get('/snippet-builder/create')->assertOk();
    }

    // ── POST / (store) ───────────────────────────────────────────────────

    #[Test]
    public function store_creates_a_draft_component_and_redirects_to_edit(): void
    {
        $response = $this->post('/snippet-builder', [
            'name'        => 'New Landing Page',
            'description' => 'A test page',
        ]);

        $response->assertRedirectContains('/edit');

        $this->assertDatabaseHas(TableName::component(), [
            'name_bsc'   => 'New Landing Page',
            'status_bsc' => 'draft',
        ]);
    }

    #[Test]
    public function store_auto_generates_slug_from_name(): void
    {
        $this->post('/snippet-builder', ['name' => 'About Us Page']);

        $this->assertDatabaseHas(TableName::component(), [
            'slug_bsc' => 'about-us-page',
        ]);
    }

    #[Test]
    public function store_validates_name_is_required(): void
    {
        $this->post('/snippet-builder', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    #[Test]
    public function store_validates_name_max_length(): void
    {
        $this->post('/snippet-builder', ['name' => str_repeat('a', 256)])
            ->assertSessionHasErrors('name');
    }

    // ── GET /{component}/edit ────────────────────────────────────────────

    #[Test]
    public function edit_returns_200_for_existing_component(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'My Page']);

        $this->get("/snippet-builder/{$component->getKey()}/edit")->assertOk();
    }

    #[Test]
    public function edit_returns_404_for_nonexistent_component(): void
    {
        $this->get('/snippet-builder/99999/edit')->assertNotFound();
    }

    // ── PUT /{component} (update) ────────────────────────────────────────

    #[Test]
    public function update_saves_component_settings_and_redirects_to_edit(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Old Name']);

        $response = $this->put("/snippet-builder/{$component->getKey()}", [
            'name'        => 'New Name',
            'description' => 'Updated description',
            'layout_type' => 'container-fluid',
        ]);

        $response->assertRedirectContains('/edit');

        $this->assertDatabaseHas(TableName::component(), [
            'id_bsc'          => $component->getKey(),
            'name_bsc'        => 'New Name',
            'layout_type_bsc' => 'container-fluid',
        ]);
    }

    #[Test]
    public function update_validates_layout_type_must_be_valid(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->put("/snippet-builder/{$component->getKey()}", [
            'name'        => 'Test',
            'layout_type' => 'invalid-type',
        ])->assertSessionHasErrors('layout_type');
    }

    #[Test]
    public function update_saves_background_color(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->put("/snippet-builder/{$component->getKey()}", [
            'name'     => 'Test',
            'bg_color' => '#123456',
        ]);

        $this->assertDatabaseHas(TableName::component(), [
            'id_bsc'       => $component->getKey(),
            'bg_color_bsc' => '#123456',
        ]);
    }

    // ── DELETE /{component} (destroy) ────────────────────────────────────

    #[Test]
    public function destroy_deletes_component_and_redirects_to_index(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'To Delete']);

        $this->delete("/snippet-builder/{$component->getKey()}")
            ->assertRedirectContains('/snippet-builder');

        $this->assertDatabaseMissing(TableName::component(), ['id_bsc' => $component->getKey()]);
    }

    #[Test]
    public function destroy_also_removes_associated_layouts(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Parent']);
        $component->layouts()->create([
            'section_key_bsl'  => 'hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->delete("/snippet-builder/{$component->getKey()}");

        $this->assertDatabaseMissing(TableName::layout(), [
            'id_bsc_bsl' => $component->getKey(),
        ]);
    }

    // ── POST /{component}/publish ─────────────────────────────────────────

    #[Test]
    public function publish_sets_status_to_published_and_returns_json(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Draft Page']);

        $response = $this->postJson("/snippet-builder/{$component->getKey()}/publish");

        $response->assertOk()
            ->assertJson(['success' => true, 'status' => 'published']);

        $this->assertDatabaseHas(TableName::component(), [
            'id_bsc'     => $component->getKey(),
            'status_bsc' => 'published',
        ]);
    }

    #[Test]
    public function publish_response_contains_component_name_in_message(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'My Special Page']);

        $response = $this->postJson("/snippet-builder/{$component->getKey()}/publish");

        $this->assertStringContainsString('My Special Page', $response->json('message'));
    }

    // ── POST /{component}/unpublish ──────────────────────────────────────

    #[Test]
    public function unpublish_sets_status_to_draft_and_returns_json(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Live Page', 'status_bsc' => 'published']);

        $response = $this->postJson("/snippet-builder/{$component->getKey()}/unpublish");

        $response->assertOk()
            ->assertJson(['success' => true, 'status' => 'draft']);

        $this->assertDatabaseHas(TableName::component(), [
            'id_bsc'     => $component->getKey(),
            'status_bsc' => 'draft',
        ]);
    }

    // ── GET /{component}/preview ─────────────────────────────────────────

    #[Test]
    public function preview_returns_200_for_existing_component(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Preview Test']);

        $this->get("/snippet-builder/{$component->getKey()}/preview")->assertOk();
    }
}
