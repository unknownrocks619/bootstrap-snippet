<?php

namespace Binod\BootstrapSnippet\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Models\SnippetLayout;
use Binod\BootstrapSnippet\Services\SectionService;

/**
 * ComponentController
 *
 * Primary controller for the Bootstrap Snippet page builder. Handles the full
 * lifecycle of a SnippetComponent — creation, editing, publishing, preview, and
 * deletion — as well as the per-component layout management sub-resource.
 *
 * @package Binod\BootstrapSnippet\Http\Controllers
 */
class ComponentController extends Controller
{
    protected SectionService $sectionService;

    public function __construct(SectionService $sectionService)
    {
        $this->sectionService = $sectionService;
    }

    /**
     * Determine whether the current request is made by an authenticated admin.
     */
    protected function isAdmin(): bool
    {
        $authConfig = config('bootstrap-snippet.auth', []);
        if (empty($authConfig['enabled'])) {
            return false;
        }
        $guard = $authConfig['guard'] ?? 'web';
        return Auth::guard($guard)->check();
    }

    /**
     * Display the component listing page.
     */
    public function index(): View
    {
        $isAdmin = $this->isAdmin();

        if ($isAdmin) {
            $published = SnippetComponent::withCount('layouts')
                ->where('status_bsc', 'published')
                ->latest('created_at_bsc')
                ->get();
            $drafts = SnippetComponent::withCount('layouts')
                ->where('status_bsc', 'draft')
                ->latest('created_at_bsc')
                ->get();
        } else {
            $published = SnippetComponent::withCount('layouts')
                ->where('status_bsc', 'published')
                ->where('is_active_bsc', true)
                ->latest('created_at_bsc')
                ->get();
            $drafts = collect();
        }

        return view('bootstrap-snippet::components.index', compact('published', 'drafts', 'isAdmin'));
    }

    /**
     * Show the form for creating a new component.
     */
    public function create(): View
    {
        return view('bootstrap-snippet::components.create');
    }

    /**
     * Store a newly created component in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $validated['status_bsc']      = 'draft';
        $validated['layout_type_bsc'] = config('bootstrap-snippet.defaults.layout_type', 'container');

        // Map from plain field names used in the form to the suffixed column names
        $component = SnippetComponent::create([
            'name_bsc'        => $validated['name'],
            'description_bsc' => $validated['description'] ?? null,
            'status_bsc'      => $validated['status_bsc'],
            'layout_type_bsc' => $validated['layout_type_bsc'],
        ]);

        return redirect()->route('snippet-builder.edit', $component)
            ->with('success', 'Component created as Draft. Build your page and publish when ready.');
    }

    /**
     * Show the page builder editor for an existing component.
     */
    public function edit(SnippetComponent $component): View
    {
        $component->load('layouts');
        $sections   = $this->sectionService->getAllSections();
        $categories = $this->sectionService->getCategories();

        return view('bootstrap-snippet::components.edit', compact('component', 'sections', 'categories'));
    }

    /**
     * Update the metadata / settings of an existing component.
     */
    public function update(Request $request, SnippetComponent $component): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
            'layout_type' => 'in:container,container-fluid',
            'bg_color'    => 'nullable|string|max:50',
            'bg_image'    => 'nullable|string|max:500',
            'bg_position' => 'nullable|string|max:100',
            'bg_size'     => 'nullable|string|max:50',
        ]);

        $component->update([
            'name_bsc'        => $validated['name'],
            'description_bsc' => $validated['description'] ?? $component->description_bsc,
            'is_active_bsc'   => $request->boolean('is_active'),
            'layout_type_bsc' => $validated['layout_type'] ?? $component->layout_type_bsc,
            'bg_color_bsc'    => $validated['bg_color'] ?? null,
            'bg_image_bsc'    => $validated['bg_image'] ?? null,
            'bg_position_bsc' => $validated['bg_position'] ?? null,
            'bg_size_bsc'     => $validated['bg_size'] ?? null,
        ]);

        return redirect()->route('snippet-builder.edit', $component)
            ->with('success', 'Settings saved.');
    }

    /**
     * Publish a draft component.
     */
    public function publish(SnippetComponent $component): JsonResponse
    {
        $component->update(['status_bsc' => 'published']);

        return response()->json([
            'success' => true,
            'status'  => 'published',
            'message' => '"' . $component->name_bsc . '" is now published.',
        ]);
    }

    /**
     * Revert a published component back to draft.
     */
    public function unpublish(SnippetComponent $component): JsonResponse
    {
        $component->update(['status_bsc' => 'draft']);

        return response()->json([
            'success' => true,
            'status'  => 'draft',
            'message' => '"' . $component->name_bsc . '" moved back to draft.',
        ]);
    }

    /**
     * Delete a component and all its associated layouts.
     */
    public function destroy(SnippetComponent $component): RedirectResponse
    {
        $component->delete();
        return redirect()->route('snippet-builder.index')
            ->with('success', 'Component deleted.');
    }

    /**
     * Render a full-page Bootstrap 5 preview of the component.
     */
    public function preview(SnippetComponent $component): View
    {
        $component->load('layouts');
        $sectionService = $this->sectionService;
        return view('bootstrap-snippet::components.preview', compact('component', 'sectionService'));
    }

    /**
     * Add a new section layout to a component.
     */
    public function addLayout(Request $request, SnippetComponent $component): JsonResponse
    {
        $validated = $request->validate([
            'section_key' => 'required|string',
        ]);

        $section = $this->sectionService->getSection($validated['section_key']);

        if (!$section) {
            return response()->json(['error' => 'Section not found'], 404);
        }

        $defaultConfig = [];
        foreach ($section['fields'] as $field) {
            $defaultConfig[$field['key']] = $field['default'] ?? '';
        }

        $maxOrder = $component->layouts()->max('sort_order_bsl') ?? -1;

        $layout = $component->layouts()->create([
            'section_key_bsl'      => $section['key'],
            'section_name_bsl'     => $section['name'],
            'section_category_bsl' => $section['category'],
            'sort_order_bsl'       => $maxOrder + 1,
            'layout_type_bsl'      => $component->layout_type_bsc ?? 'container',
            'config_bsl'           => $defaultConfig,
        ]);

        return response()->json([
            'success' => true,
            'layout'  => [
                'id'               => $layout->getKey(),
                'section_key'      => $layout->section_key_bsl,
                'section_name'     => $layout->section_name_bsl,
                'section_category' => $layout->section_category_bsl,
                'sort_order'       => $layout->sort_order_bsl,
                'layout_type'      => $layout->layout_type_bsl ?? 'container',
                'config'           => $layout->config_bsl ?? (object) [],
            ],
            'section' => $section,
        ]);
    }

    /**
     * Update the field config and/or layout_type of an existing layout.
     */
    public function updateLayout(Request $request, SnippetComponent $component, SnippetLayout $layout): JsonResponse
    {
        $validated = $request->validate([
            'config'      => 'sometimes|array',
            'layout_type' => 'sometimes|in:container,container-fluid',
        ]);

        $updateData = [];
        if (isset($validated['config'])) {
            $updateData['config_bsl'] = $validated['config'];
        }
        if (isset($validated['layout_type'])) {
            $updateData['layout_type_bsl'] = $validated['layout_type'];
        }

        $layout->update($updateData);

        $fresh = $layout->fresh();

        return response()->json([
            'success' => true,
            'layout'  => [
                'id'               => $fresh->getKey(),
                'section_key'      => $fresh->section_key_bsl,
                'section_name'     => $fresh->section_name_bsl,
                'section_category' => $fresh->section_category_bsl,
                'sort_order'       => $fresh->sort_order_bsl,
                'layout_type'      => $fresh->layout_type_bsl ?? 'container',
                'config'           => $fresh->config_bsl ?? (object) [],
            ],
        ]);
    }

    /**
     * Remove a single section layout from a component.
     */
    public function removeLayout(SnippetComponent $component, SnippetLayout $layout): JsonResponse
    {
        $layout->delete();
        return response()->json(['success' => true]);
    }

    /**
     * Bulk-update the sort order of all layouts within a component.
     */
    public function reorderLayouts(Request $request, SnippetComponent $component): JsonResponse
    {
        $validated = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($validated['order'] as $index => $layoutId) {
            $component->layouts()
                ->where('id_bsl', $layoutId)
                ->update(['sort_order_bsl' => $index]);
        }

        return response()->json(['success' => true]);
    }
}
