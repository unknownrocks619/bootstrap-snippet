<?php

namespace Binod\BootstrapSnippet\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Binod\BootstrapSnippet\Services\SectionService;

/**
 * SectionController
 *
 * Read-only JSON API for browsing the available Bootstrap 5 section library.
 * These endpoints are consumed by the client-side section picker in the
 * page-builder UI (edit.blade.php) and can also be used by external tooling.
 *
 * Routes (all under the configured prefix, default `/snippet-builder`):
 *   GET /api/sections          → index()  — list all sections (filterable by category)
 *   GET /api/sections/{key}    → show()   — retrieve a single section by key
 *
 * @package Binod\BootstrapSnippet\Http\Controllers
 */
class SectionController extends Controller
{
    /**
     * The section library service used to load and query section definitions.
     *
     * @var SectionService
     */
    protected SectionService $sectionService;

    /**
     * Inject the SectionService dependency.
     *
     * @param SectionService $sectionService  Service that loads section JSON files.
     */
    public function __construct(SectionService $sectionService)
    {
        $this->sectionService = $sectionService;
    }

    /**
     * List all available sections, optionally filtered by category.
     *
     * **Query parameters:**
     * - `category` (string, optional) — When provided, only sections whose
     *   `category` field matches this slug are returned.
     *
     * **Response body:**
     * ```json
     * {
     *   "sections":   [ { "key": "…", "name": "…", "category": "…", … } ],
     *   "categories": { "hero": { "name": "Hero", "slug": "hero", "count": 28 }, … }
     * }
     * ```
     *
     * @param  Request      $request  The incoming HTTP request.
     * @return JsonResponse           200 JSON response with sections and category index.
     */
    public function index(Request $request): JsonResponse
    {
        $category = $request->query('category');

        if ($category) {
            $sections = $this->sectionService->getSectionsByCategory($category);
        } else {
            $sections = $this->sectionService->getAllSections();
        }

        return response()->json([
            'sections'   => array_values($sections),
            'categories' => $this->sectionService->getCategories(),
        ]);
    }

    /**
     * Retrieve the full definition of a single section by its unique key.
     *
     * **URL parameter:**
     * - `key` (string) — The section key (e.g. `centered-hero`).
     *
     * **Success response (200):**
     * ```json
     * { "key": "centered-hero", "name": "…", "category": "…", "html": "…", "fields": […] }
     * ```
     *
     * **Error response (404):**
     * ```json
     * { "error": "Section not found" }
     * ```
     *
     * @param  string       $key  The section key to look up.
     * @return JsonResponse       200 with section data, or 404 if not found.
     */
    public function show(string $key): JsonResponse
    {
        $section = $this->sectionService->getSection($key);

        if (!$section) {
            return response()->json(['error' => 'Section not found'], 404);
        }

        return response()->json($section);
    }
}
