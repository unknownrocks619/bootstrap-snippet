<?php

namespace Binod\BootstrapSnippet\Tests\Feature;

use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Feature tests for the Section JSON API.
 *
 * Covers: GET /api/sections (list all + filter by category) and
 * GET /api/sections/{key} (show single section).
 *
 */
#[CoversClass(\Binod\BootstrapSnippet\Http\Controllers\SectionController::class)]
class SectionApiTest extends TestCase
{
    // ── GET /api/sections ────────────────────────────────────────────────

    #[Test]
    public function sections_index_returns_200_with_sections_and_categories(): void
    {
        $response = $this->getJson('/snippet-builder/api/sections');

        $response->assertOk()
            ->assertJsonStructure([
                'sections'   => [['key', 'name', 'category', 'html', 'fields']],
                'categories' => [],
            ]);
    }

    #[Test]
    public function sections_index_returns_all_sections_when_no_category_filter(): void
    {
        $response = $this->getJson('/snippet-builder/api/sections');

        $data = $response->json('sections');
        $this->assertNotEmpty($data);
    }

    #[Test]
    public function sections_index_filters_by_category_query_parameter(): void
    {
        // First get all categories so we can pick one that definitely exists
        $all        = $this->getJson('/snippet-builder/api/sections')->json('categories');
        $firstSlug  = array_key_first($all);

        $response = $this->getJson('/snippet-builder/api/sections?category=' . $firstSlug);

        $response->assertOk();

        $sections = $response->json('sections');
        $this->assertNotEmpty($sections);

        foreach ($sections as $section) {
            $this->assertSame($firstSlug, $section['category']);
        }
    }

    #[Test]
    public function sections_index_returns_empty_sections_array_for_unknown_category(): void
    {
        $response = $this->getJson('/snippet-builder/api/sections?category=nonexistent-xyz');

        $response->assertOk();
        $this->assertEmpty($response->json('sections'));
    }

    #[Test]
    public function sections_index_always_includes_category_summary(): void
    {
        $response = $this->getJson('/snippet-builder/api/sections?category=hero');

        $categories = $response->json('categories');
        $this->assertIsArray($categories);
        $this->assertNotEmpty($categories);
    }

    // ── GET /api/sections/{key} ──────────────────────────────────────────

    #[Test]
    public function sections_show_returns_200_for_a_valid_key(): void
    {
        $firstKey = array_key_first(
            $this->getJson('/snippet-builder/api/sections')->json('sections')
        );
        // Sections are returned as a re-indexed array; grab the first item's key
        $key = $this->getJson('/snippet-builder/api/sections')->json('sections.0.key');

        $response = $this->getJson('/snippet-builder/api/sections/' . $key);

        $response->assertOk()
            ->assertJsonFragment(['key' => $key]);
    }

    #[Test]
    public function sections_show_returns_full_section_structure(): void
    {
        $key = $this->getJson('/snippet-builder/api/sections')->json('sections.0.key');

        $response = $this->getJson('/snippet-builder/api/sections/' . $key);

        $response->assertJsonStructure(['key', 'name', 'category', 'html', 'fields']);
    }

    #[Test]
    public function sections_show_returns_404_for_unknown_key(): void
    {
        $this->getJson('/snippet-builder/api/sections/nonexistent-key-xyz')
            ->assertNotFound()
            ->assertJsonFragment(['error' => 'Section not found']);
    }
}
