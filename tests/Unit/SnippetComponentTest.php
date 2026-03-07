<?php

namespace Binod\BootstrapSnippet\Tests\Unit;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Models\SnippetLayout;
use Binod\BootstrapSnippet\Support\TableName;
use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Unit tests for the SnippetComponent Eloquent model.
 *
 * Covers: auto-slug generation, status helpers, page-style builder,
 * layouts relationship, and model event defaults.
 */
#[CoversClass(\Binod\BootstrapSnippet\Models\SnippetComponent::class)]
class SnippetComponentTest extends TestCase
{
    // ── Slug auto-generation ─────────────────────────────────────────────

    #[Test]
    public function it_auto_generates_a_slug_from_the_name_on_create(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'My Home Page']);

        $this->assertSame('my-home-page', $component->slug_bsc);
    }

    #[Test]
    public function it_does_not_overwrite_a_manually_set_slug(): void
    {
        $component = SnippetComponent::create([
            'name_bsc' => 'My Home Page',
            'slug_bsc' => 'custom-slug',
        ]);

        $this->assertSame('custom-slug', $component->slug_bsc);
    }

    // ── Default attribute injection ──────────────────────────────────────

    #[Test]
    public function it_defaults_status_to_draft_on_create(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->assertSame('draft', $component->status_bsc);
    }

    #[Test]
    public function it_defaults_layout_type_to_container_on_create(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->assertSame('container', $component->layout_type_bsc);
    }

    // ── Status helpers ───────────────────────────────────────────────────

    #[Test]
    public function isDraft_returns_true_when_status_is_draft(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->assertTrue($component->isDraft());
        $this->assertFalse($component->isPublished());
    }

    #[Test]
    public function isPublished_returns_true_when_status_is_published(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test', 'status_bsc' => 'published']);

        $this->assertTrue($component->isPublished());
        $this->assertFalse($component->isDraft());
    }

    // ── getPageStyles ────────────────────────────────────────────────────

    #[Test]
    public function getPageStyles_returns_empty_string_when_no_styles_set(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->assertSame('', $component->getPageStyles());
    }

    #[Test]
    public function getPageStyles_includes_background_color_when_set(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test', 'bg_color_bsc' => '#ff0000']);

        $this->assertStringContainsString('background-color: #ff0000', $component->getPageStyles());
    }

    #[Test]
    public function getPageStyles_includes_full_image_styles_when_bg_image_set(): void
    {
        $component = SnippetComponent::create([
            'name_bsc'        => 'Test',
            'bg_image_bsc'    => 'https://example.com/bg.jpg',
            'bg_position_bsc' => 'top left',
            'bg_size_bsc'     => 'contain',
        ]);

        $styles = $component->getPageStyles();

        $this->assertStringContainsString("background-image: url('https://example.com/bg.jpg')", $styles);
        $this->assertStringContainsString('background-position: top left', $styles);
        $this->assertStringContainsString('background-size: contain', $styles);
        $this->assertStringContainsString('background-repeat: no-repeat', $styles);
    }

    #[Test]
    public function getPageStyles_uses_default_position_and_size_when_image_set_without_them(): void
    {
        $component = SnippetComponent::create([
            'name_bsc'     => 'Test',
            'bg_image_bsc' => 'https://example.com/bg.jpg',
        ]);

        $styles = $component->getPageStyles();

        $this->assertStringContainsString('background-position: center center', $styles);
        $this->assertStringContainsString('background-size: cover', $styles);
    }

    #[Test]
    public function getPageStyles_escapes_xss_in_bg_color(): void
    {
        $component = SnippetComponent::create([
            'name_bsc'     => 'Test',
            'bg_color_bsc' => '"><script>alert(1)</script>',
        ]);

        $this->assertStringNotContainsString('<script>', $component->getPageStyles());
    }

    // ── Relationships ────────────────────────────────────────────────────

    #[Test]
    public function layouts_relationship_returns_has_many(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $component->layouts()
        );
    }

    #[Test]
    public function layouts_are_ordered_by_sort_order(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);

        $component->layouts()->create([
            'section_key_bsl'  => 'hero-a', 'section_name_bsl' => 'Hero A',
            'sort_order_bsl'   => 2, 'layout_type_bsl' => 'container', 'config_bsl' => [],
        ]);
        $component->layouts()->create([
            'section_key_bsl'  => 'hero-b', 'section_name_bsl' => 'Hero B',
            'sort_order_bsl'   => 0, 'layout_type_bsl' => 'container', 'config_bsl' => [],
        ]);
        $component->layouts()->create([
            'section_key_bsl'  => 'hero-c', 'section_name_bsl' => 'Hero C',
            'sort_order_bsl'   => 1, 'layout_type_bsl' => 'container', 'config_bsl' => [],
        ]);

        $keys = $component->layouts->pluck('section_key_bsl')->toArray();

        $this->assertSame(['hero-b', 'hero-c', 'hero-a'], $keys);
    }

    #[Test]
    public function deleting_a_component_cascades_to_its_layouts(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Test']);
        $component->layouts()->create([
            'section_key_bsl'  => 'hero', 'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0, 'layout_type_bsl' => 'container', 'config_bsl' => [],
        ]);

        $this->assertCount(1, $component->layouts);

        $component->delete();

        $this->assertDatabaseMissing(TableName::layout(), ['id_bsc_bsl' => $component->getKey()]);
    }

    // ── Table name ───────────────────────────────────────────────────────

    #[Test]
    public function model_uses_the_correct_table_name(): void
    {
        $component = new SnippetComponent();

        $this->assertSame('bsnippet_component_bsc', $component->getTable());
    }
}
