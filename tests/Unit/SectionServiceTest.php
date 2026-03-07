<?php

namespace Binod\BootstrapSnippet\Tests\Unit;

use Binod\BootstrapSnippet\Services\SectionService;
use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Unit tests for SectionService.
 *
 * Verifies section loading, category indexing, filtering, and single-section
 * lookup using the package's bundled JSON files (no mocking needed because the
 * service reads real files).
 *
 */
#[CoversClass(\Binod\BootstrapSnippet\Services\SectionService::class)]
class SectionServiceTest extends TestCase
{
    private SectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(SectionService::class);
    }

    // ── getAllSections ───────────────────────────────────────────────────

    #[Test]
    public function getAllSections_returns_a_non_empty_array(): void
    {
        $sections = $this->service->getAllSections();

        $this->assertNotEmpty($sections);
        $this->assertIsArray($sections);
    }

    #[Test]
    public function getAllSections_returns_sections_keyed_by_section_key(): void
    {
        $sections = $this->service->getAllSections();

        foreach ($sections as $key => $section) {
            $this->assertSame($key, $section['key']);
        }
    }

    #[Test]
    public function getAllSections_each_section_has_required_fields(): void
    {
        $sections = $this->service->getAllSections();

        foreach ($sections as $section) {
            $this->assertArrayHasKey('key',      $section, "Section missing 'key'");
            $this->assertArrayHasKey('name',     $section, "Section missing 'name'");
            $this->assertArrayHasKey('category', $section, "Section missing 'category'");
            $this->assertArrayHasKey('html',     $section, "Section missing 'html'");
            $this->assertArrayHasKey('fields',   $section, "Section missing 'fields'");
        }
    }

    #[Test]
    public function getAllSections_is_idempotent_across_multiple_calls(): void
    {
        $first  = $this->service->getAllSections();
        $second = $this->service->getAllSections();

        $this->assertSame($first, $second);
    }

    // ── getCategories ────────────────────────────────────────────────────

    #[Test]
    public function getCategories_returns_non_empty_array(): void
    {
        $categories = $this->service->getCategories();

        $this->assertNotEmpty($categories);
    }

    #[Test]
    public function getCategories_each_entry_has_name_slug_and_count(): void
    {
        $categories = $this->service->getCategories();

        foreach ($categories as $slug => $category) {
            $this->assertArrayHasKey('name',  $category);
            $this->assertArrayHasKey('slug',  $category);
            $this->assertArrayHasKey('count', $category);
            $this->assertSame($slug, $category['slug']);
            $this->assertGreaterThan(0, $category['count']);
        }
    }

    #[Test]
    public function getCategories_count_sums_to_total_section_count(): void
    {
        $totalSections   = count($this->service->getAllSections());
        $totalFromCounts = array_sum(array_column($this->service->getCategories(), 'count'));

        $this->assertSame($totalSections, $totalFromCounts);
    }

    #[Test]
    public function getCategories_name_is_ucfirst_of_slug(): void
    {
        $categories = $this->service->getCategories();

        foreach ($categories as $slug => $category) {
            $this->assertSame(ucfirst($slug), $category['name']);
        }
    }

    // ── getSectionsByCategory ────────────────────────────────────────────

    #[Test]
    public function getSectionsByCategory_returns_only_sections_for_given_category(): void
    {
        $categories = $this->service->getCategories();
        $firstSlug  = array_key_first($categories);

        $filtered = $this->service->getSectionsByCategory($firstSlug);

        $this->assertNotEmpty($filtered);
        foreach ($filtered as $section) {
            $this->assertSame($firstSlug, $section['category']);
        }
    }

    #[Test]
    public function getSectionsByCategory_returns_empty_array_for_unknown_category(): void
    {
        $filtered = $this->service->getSectionsByCategory('nonexistent-category-xyz');

        $this->assertEmpty($filtered);
    }

    #[Test]
    public function getSectionsByCategory_count_matches_category_count(): void
    {
        $categories = $this->service->getCategories();
        foreach ($categories as $slug => $meta) {
            $count = count($this->service->getSectionsByCategory($slug));
            $this->assertSame($meta['count'], $count, "Category '$slug' count mismatch");
        }
    }

    // ── getSection ───────────────────────────────────────────────────────

    #[Test]
    public function getSection_returns_section_data_for_a_valid_key(): void
    {
        $allSections = $this->service->getAllSections();
        $firstKey    = array_key_first($allSections);

        $section = $this->service->getSection($firstKey);

        $this->assertNotNull($section);
        $this->assertSame($firstKey, $section['key']);
    }

    #[Test]
    public function getSection_returns_null_for_an_unknown_key(): void
    {
        $this->assertNull($this->service->getSection('does-not-exist'));
    }

    #[Test]
    public function getSection_returns_complete_section_including_html_and_fields(): void
    {
        $allSections = $this->service->getAllSections();
        $firstKey    = array_key_first($allSections);

        $section = $this->service->getSection($firstKey);

        $this->assertArrayHasKey('html',   $section);
        $this->assertArrayHasKey('fields', $section);
        $this->assertIsArray($section['fields']);
    }
}
