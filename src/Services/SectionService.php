<?php

namespace Binod\BootstrapSnippet\Services;

use Illuminate\Support\Facades\File;

/**
 * SectionService
 *
 * Loads and indexes all Bootstrap 5 section definitions from JSON files on
 * disk.  Sections are the building-blocks of the page builder — each JSON
 * file can contain multiple section objects.
 *
 * Loading is lazy and cached in memory for the lifetime of a single request.
 * Two directories are checked in priority order:
 *  1. The application's published location: resource_path('bootstrap-snippet/sections')
 *  2. The package's bundled fallback:        package_root/resources/sections
 *
 * This lets application developers override any bundled section by publishing
 * the section files and editing them, without touching the package itself.
 *
 * Each section object has the shape:
 * ```json
 * {
 *   "key":      "centered-hero",
 *   "name":     "Centered Hero",
 *   "category": "hero",
 *   "thumbnail": "...",
 *   "html":     "...",
 *   "fields":   [{ "key": "title", "label": "Title", "type": "text", "default": "..." }]
 * }
 * ```
 *
 * Supported field types: text, textarea, url, color, image, video, embed,
 * datetime, repeater.
 *
 * @package Binod\BootstrapSnippet\Services
 */
class SectionService
{
    /**
     * In-memory index of all loaded sections, keyed by section key.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $sections = [];

    /**
     * Whether section data has already been loaded from disk.
     *
     * Used to prevent redundant file-system reads within a single request.
     *
     * @var bool
     */
    protected bool $loaded = false;

    /**
     * Return every available section as an associative array keyed by section key.
     *
     * Triggers a lazy load from disk on first call; subsequent calls return
     * the already-hydrated in-memory index.
     *
     * @return array<string, array<string, mixed>>  All sections indexed by their key.
     */
    public function getAllSections(): array
    {
        $this->loadSections();
        return $this->sections;
    }

    /**
     * Build and return a summary of all unique categories present in the loaded sections.
     *
     * Each entry in the returned array contains:
     *  - `name`  (string) Human-readable category label (ucfirst of the slug).
     *  - `slug`  (string) The raw category identifier used in section JSON files.
     *  - `count` (int)    Number of sections belonging to this category.
     *
     * @return array<string, array{name: string, slug: string, count: int}>
     *         Associative array keyed by category slug.
     */
    public function getCategories(): array
    {
        $this->loadSections();
        $categories = [];
        foreach ($this->sections as $section) {
            $cat = $section['category'];
            if (!isset($categories[$cat])) {
                $categories[$cat] = [
                    'name'  => ucfirst($cat),
                    'slug'  => $cat,
                    'count' => 0,
                ];
            }
            $categories[$cat]['count']++;
        }
        return $categories;
    }

    /**
     * Return only the sections that belong to a specific category.
     *
     * @param  string $category  The category slug to filter by (e.g. "hero", "faq").
     * @return array<string, array<string, mixed>>  Filtered sections, keyed by section key.
     */
    public function getSectionsByCategory(string $category): array
    {
        $this->loadSections();
        return array_filter($this->sections, fn($s) => $s['category'] === $category);
    }

    /**
     * Retrieve a single section definition by its unique key.
     *
     * @param  string     $key  The section key (e.g. "centered-hero").
     * @return array<string, mixed>|null  The section data array, or null if not found.
     */
    public function getSection(string $key): ?array
    {
        $this->loadSections();
        return $this->sections[$key] ?? null;
    }

    /**
     * Load all section JSON files from disk into the in-memory index.
     *
     * Walks two directories in priority order (published app path first, then
     * the package's bundled default path).  Stops after the first directory
     * that yields at least one section, so published overrides take full
     * precedence.
     *
     * Each JSON file must have a top-level "sections" array.  Sections are
     * indexed by their "key" field; later files can override earlier ones.
     *
     * This method is idempotent — calling it more than once has no effect.
     *
     * @return void
     */
    protected function loadSections(): void
    {
        if ($this->loaded) {
            return;
        }

        // Load from published location first, then package default
        $paths = [
            resource_path('bootstrap-snippet/sections'),
            __DIR__ . '/../../resources/sections',
        ];

        foreach ($paths as $path) {
            if (!is_dir($path)) continue;

            foreach (glob($path . '/*.json') as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data && isset($data['sections'])) {
                    foreach ($data['sections'] as $section) {
                        $this->sections[$section['key']] = $section;
                    }
                }
            }

            if (!empty($this->sections)) break;
        }

        $this->loaded = true;
    }
}
