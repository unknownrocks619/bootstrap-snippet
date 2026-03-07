<?php

namespace Binod\BootstrapSnippet\Traits;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\HtmlString;

/**
 * HasBootstrapSnippets
 *
 * Add this trait to any Eloquent model to give it a polymorphic relationship
 * with SnippetComponent, so each model instance can own an ordered set of
 * Bootstrap 5 page-builder components that render directly to HTML.
 *
 * ## Quick Start
 *
 * ```php
 * use Binod\BootstrapSnippet\Traits\HasBootstrapSnippets;
 *
 * class Page extends Model
 * {
 *     use HasBootstrapSnippets;
 * }
 * ```
 *
 * ## Attaching components
 *
 * ```php
 * $page = Page::first();
 * $hero = SnippetComponent::where('slug_bsc', 'hero-banner')->first();
 * $page->attachSnippet($hero);
 * ```
 *
 * ## Rendering in Blade
 *
 * ```blade
 * @snippets($page)
 * ```
 *
 * @package Binod\BootstrapSnippet\Traits
 */
trait HasBootstrapSnippets
{
    // ── Designer helpers ───────────────────────────────────────────────────

    /**
     * Indicates that this model supports the Bootstrap Snippet page designer.
     * Always returns true when the trait is present.
     *
     * @return bool
     */
    public function designer(): bool
    {
        return true;
    }

    /**
     * Build the URL to the package's generic page-designer for this model.
     *
     * Resolution order for {morphType}:
     *  1. Checks Laravel's morph map for a registered alias.
     *  2. Falls back to the FQCN with backslashes replaced by dots
     *     (e.g. "App\Models\Page" → "App.Models.Page").
     *
     * Usage in Blade:
     * ```blade
     * <a href="{{ $page->designUrl() }}">Design</a>
     * ```
     *
     * @return string
     */
    public function designUrl(): string
    {
        $morphMap  = Relation::morphMap();
        $morphType = array_search(static::class, $morphMap, true);

        if ($morphType === false) {
            // Encode FQCN as a URL-safe dot-separated string
            $morphType = str_replace('\\', '.', static::class);
        }

        return route('snippet-builder.design', [$morphType, $this->getKey()]);
    }

    // ── Relationship ──────────────────────────────────────────────────────

    /**
     * The SnippetComponents attached to this model (ordered by sort_order_bss).
     *
     * Pivot table: bsnippet_snippetable_bss
     * Morph name:  snippetable_bss → columns snippetable_bss_type + snippetable_bss_id
     * FK for component: id_bsc_bss
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphToMany<SnippetComponent>
     */
    public function snippets(): MorphToMany
    {
        return $this->morphToMany(
            SnippetComponent::class,
            'snippetable_bss',          // morph name → _type/_id columns
            TableName::snippetable(),   // pivot table
            'snippetable_bss_id',       // FK for *this* model in pivot
            'id_bsc_bss'                // FK for SnippetComponent in pivot
        )
            ->withPivot('sort_order_bss')
            ->orderByPivot('sort_order_bss');
    }

    // ── Rendering ─────────────────────────────────────────────────────────

    /**
     * Render all published, active components attached to this model as HTML.
     *
     * @return \Illuminate\Support\HtmlString
     */
    public function renderSnippets(): HtmlString
    {
        $html = '';

        $components = $this->snippets()
            ->where('status_bsc', 'published')
            ->where('is_active_bsc', true)
            ->with('layouts')
            ->get();

        foreach ($components as $component) {
            foreach ($component->layouts as $layout) {
                $html .= $layout->rendered_html;
            }
        }

        return new HtmlString($html);
    }

    // ── Attach / Detach helpers ───────────────────────────────────────────

    /**
     * Attach a SnippetComponent to this model.
     *
     * @param  SnippetComponent  $component
     * @param  int|null          $sortOrder  Null = append at end.
     * @return void
     */
    public function attachSnippet(SnippetComponent $component, ?int $sortOrder = null): void
    {
        if ($sortOrder === null) {
            $maxOrder = DB::table(TableName::snippetable())
                ->where('snippetable_bss_type', $this->getMorphClass())
                ->where('snippetable_bss_id', $this->getKey())
                ->max('sort_order_bss');
            $sortOrder = $maxOrder !== null ? $maxOrder + 1 : 0;
        }

        $this->snippets()->syncWithoutDetaching([
            $component->getKey() => ['sort_order_bss' => $sortOrder],
        ]);
    }

    /**
     * Detach a SnippetComponent from this model.
     *
     * @param  SnippetComponent  $component
     * @return void
     */
    public function detachSnippet(SnippetComponent $component): void
    {
        $this->snippets()->detach($component->getKey());
    }

    /**
     * Reorder attached components by providing an ordered array of id_bsc values.
     *
     * @param  array<int>  $orderedIds  Component id_bsc values in desired order.
     * @return void
     */
    public function reorderSnippets(array $orderedIds): void
    {
        foreach ($orderedIds as $position => $componentId) {
            DB::table(TableName::snippetable())
                ->where('snippetable_bss_type', $this->getMorphClass())
                ->where('snippetable_bss_id', $this->getKey())
                ->where('id_bsc_bss', $componentId)
                ->update(['sort_order_bss' => $position]);
        }
    }

    /**
     * Detach all SnippetComponents from this model.
     *
     * @return void
     */
    public function clearSnippets(): void
    {
        $this->snippets()->detach();
    }
}
