<?php

namespace Binod\BootstrapSnippet\Tests\Feature;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Models\SnippetLayout;
use Binod\BootstrapSnippet\Services\SectionService;
use Binod\BootstrapSnippet\Support\TableName;
use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;
use Mockery;

/**
 * Feature tests for the Layout sub-resource API.
 *
 * Covers: addLayout, updateLayout, removeLayout, and reorderLayouts actions
 * on ComponentController.
 */
#[CoversClass(\Binod\BootstrapSnippet\Http\Controllers\ComponentController::class)]
class LayoutManagementTest extends TestCase
{
    private SnippetComponent $component;

    /** Stub section returned by the mocked SectionService. */
    private array $stubSection = [
        'key'      => 'centered-hero',
        'name'     => 'Centered Hero',
        'category' => 'hero',
        'html'     => '<section><div class="container"><h1>{{title}}</h1></div></section>',
        'fields'   => [
            ['key' => 'title',      'label' => 'Title',      'type' => 'text', 'default' => 'Hello World'],
            ['key' => 'button_url', 'label' => 'Button URL', 'type' => 'url',  'default' => '#'],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->component = SnippetComponent::create(['name_bsc' => 'Test Component']);

        // Stub the SectionService so tests don't depend on specific JSON files
        $mock = Mockery::mock(SectionService::class);
        $mock->shouldReceive('getSection')
            ->with('centered-hero')
            ->andReturn($this->stubSection);
        $mock->shouldReceive('getSection')
            ->with(Mockery::not('centered-hero'))
            ->andReturn(null);
        $mock->shouldReceive('getAllSections')->andReturn(['centered-hero' => $this->stubSection]);
        $mock->shouldReceive('getCategories')->andReturn([
            'hero' => ['name' => 'Hero', 'slug' => 'hero', 'count' => 1],
        ]);

        $this->app->instance(SectionService::class, $mock);
    }

    // ── POST /{component}/layouts (addLayout) ────────────────────────────

    #[Test]
    public function addLayout_creates_layout_with_default_config_and_returns_json(): void
    {
        $response = $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts",
            ['section_key' => 'centered-hero']
        );

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'layout' => ['id', 'section_key', 'sort_order', 'config'],
                'section' => ['key', 'fields'],
            ]);

        $this->assertDatabaseHas(TableName::layout(), [
            'id_bsc_bsl'      => $this->component->getKey(),
            'section_key_bsl' => 'centered-hero',
        ]);
    }

    #[Test]
    public function addLayout_populates_config_with_field_defaults(): void
    {
        $response = $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts",
            ['section_key' => 'centered-hero']
        );

        $config = $response->json('layout.config');

        $this->assertSame('Hello World', $config['title']);
        $this->assertSame('#', $config['button_url']);
    }

    #[Test]
    public function addLayout_appends_at_end_of_sort_order(): void
    {
        // Create a layout at sort_order_bsl = 0
        $this->postJson("/snippet-builder/{$this->component->getKey()}/layouts", ['section_key' => 'centered-hero']);

        // Add a second one — should get sort_order_bsl = 1
        $response = $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts",
            ['section_key' => 'centered-hero']
        );

        $this->assertSame(1, $response->json('layout.sort_order'));
    }

    #[Test]
    public function addLayout_returns_404_for_unknown_section_key(): void
    {
        $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts",
            ['section_key' => 'nonexistent-section']
        )->assertNotFound()
         ->assertJsonFragment(['error' => 'Section not found']);
    }

    #[Test]
    public function addLayout_validates_section_key_is_required(): void
    {
        $this->postJson("/snippet-builder/{$this->component->getKey()}/layouts", [])
            ->assertUnprocessable();
    }

    #[Test]
    public function addLayout_inherits_layout_type_from_component(): void
    {
        $this->component->update(['layout_type_bsc' => 'container-fluid']);

        $response = $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts",
            ['section_key' => 'centered-hero']
        );

        $this->assertSame('container-fluid', $response->json('layout.layout_type'));
    }

    // ── PUT /{component}/layouts/{layout} (updateLayout) ─────────────────

    #[Test]
    public function updateLayout_saves_new_config_and_returns_fresh_layout(): void
    {
        $layout = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Centered Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => ['title' => 'Old Title', 'button_url' => '#'],
        ]);

        $response = $this->putJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/{$layout->getKey()}",
            ['config' => ['title' => 'New Title', 'button_url' => '/contact']]
        );

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('New Title', $response->json('layout.config.title'));

        $this->assertDatabaseHas(TableName::layout(), ['id_bsl' => $layout->getKey()]);
    }

    #[Test]
    public function updateLayout_can_change_layout_type(): void
    {
        $layout = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->putJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/{$layout->getKey()}",
            ['layout_type' => 'container-fluid']
        )->assertOk();

        $this->assertDatabaseHas(TableName::layout(), [
            'id_bsl'          => $layout->getKey(),
            'layout_type_bsl' => 'container-fluid',
        ]);
    }

    #[Test]
    public function updateLayout_rejects_invalid_layout_type(): void
    {
        $layout = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->putJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/{$layout->getKey()}",
            ['layout_type' => 'full-bleed']
        )->assertUnprocessable();
    }

    // ── DELETE /{component}/layouts/{layout} (removeLayout) ──────────────

    #[Test]
    public function removeLayout_deletes_the_layout_and_returns_success(): void
    {
        $layout = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->deleteJson("/snippet-builder/{$this->component->getKey()}/layouts/{$layout->getKey()}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing(TableName::layout(), ['id_bsl' => $layout->getKey()]);
    }

    #[Test]
    public function removeLayout_returns_404_for_nonexistent_layout(): void
    {
        $this->deleteJson("/snippet-builder/{$this->component->getKey()}/layouts/99999")
            ->assertNotFound();
    }

    // ── POST /{component}/layouts/reorder (reorderLayouts) ───────────────

    #[Test]
    public function reorderLayouts_updates_sort_order_for_each_layout(): void
    {
        $layoutA = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);
        $layoutB = $this->component->layouts()->create([
            'section_key_bsl'  => 'centered-hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 1,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        // Reverse the order: B at 0, A at 1
        $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/reorder",
            ['order' => [$layoutB->getKey(), $layoutA->getKey()]]
        )->assertOk()
         ->assertJson(['success' => true]);

        $this->assertDatabaseHas(TableName::layout(), ['id_bsl' => $layoutB->getKey(), 'sort_order_bsl' => 0]);
        $this->assertDatabaseHas(TableName::layout(), ['id_bsl' => $layoutA->getKey(), 'sort_order_bsl' => 1]);
    }

    #[Test]
    public function reorderLayouts_validates_order_is_required(): void
    {
        $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/reorder",
            []
        )->assertUnprocessable();
    }

    #[Test]
    public function reorderLayouts_validates_order_must_be_an_array(): void
    {
        $this->postJson(
            "/snippet-builder/{$this->component->getKey()}/layouts/reorder",
            ['order' => 'not-an-array']
        )->assertUnprocessable();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
