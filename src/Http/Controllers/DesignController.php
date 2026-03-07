<?php

namespace Binod\BootstrapSnippet\Http\Controllers;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Traits\HasBootstrapSnippets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\View\View;

/**
 * DesignController
 *
 * Generic page-designer for any Eloquent model that uses the
 * HasBootstrapSnippets trait.
 *
 * Routes (all share the snippet-builder. prefix):
 *   GET    /design/{morphType}/{modelId}                  → snippet-builder.design
 *   POST   /design/{morphType}/{modelId}/attach           → snippet-builder.design.attach
 *   DELETE /design/{morphType}/{modelId}/detach/{comp}   → snippet-builder.design.detach
 *
 * {morphType} is either a key from the Laravel morph map or the
 * fully-qualified class name with backslashes replaced by dots
 * (e.g. "App.Models.Page").  The HasBootstrapSnippets::designUrl()
 * helper builds the correct URL automatically.
 *
 * @package Binod\BootstrapSnippet\Http\Controllers
 */
class DesignController
{
    // ── Model resolution ──────────────────────────────────────────────────

    /**
     * Resolve a HasBootstrapSnippets model from its morph type and primary key.
     *
     * Resolution order:
     *  1. Looks up the class in Laravel's morph map.
     *  2. Falls back to interpreting {morphType} as a FQCN with dots
     *     substituted for backslashes (e.g. "App.Models.Page" → "App\Models\Page").
     *
     * Aborts with 404 if the class does not exist or the record is not found.
     * Aborts with 422 if the model does not use HasBootstrapSnippets.
     *
     * @param  string          $morphType  Morph alias or dot-encoded FQCN.
     * @param  int|string      $modelId    Primary key value.
     * @return Model&HasBootstrapSnippets
     */
    protected function resolveModel(string $morphType, int|string $modelId): Model
    {
        $class = Relation::getMorphedModel($morphType)
            ?? str_replace('.', '\\', $morphType);

        abort_unless(class_exists($class), 404, "Model type [{$morphType}] not found.");

        $model = $class::find($modelId);

        abort_if(is_null($model), 404, 'Model record not found.');

        abort_unless(
            method_exists($model, 'snippets'),
            422,
            "Model [{$class}] does not use the HasBootstrapSnippets trait."
        );

        return $model;
    }

    // ── Actions ───────────────────────────────────────────────────────────

    /**
     * Show the visual page designer for the given model.
     *
     * Auto-creates a SnippetComponent on first visit so the user always
     * lands on something they can start building with immediately.
     *
     * @param  string      $morphType  Morph alias or dot-encoded FQCN.
     * @param  int|string  $modelId    Primary key value.
     * @return View
     */
    public function show(string $morphType, int|string $modelId): View
    {
        $model = $this->resolveModel($morphType, $modelId);

        // Auto-create a starter component on first visit
        if ($model->snippets()->doesntExist()) {
            $label = $model->name
                ?? $model->title
                ?? class_basename($model) . " #{$modelId}";

            $component = SnippetComponent::create([
                'name_bsc'   => $label . ' - Layout',
                'status_bsc' => 'draft',
            ]);

            $model->attachSnippet($component);
        }

        $components = $model->snippets()->with('layouts')->get();

        return view('bootstrap-snippet::design.index', compact(
            'model', 'components', 'morphType', 'modelId'
        ));
    }

    /**
     * Create a new SnippetComponent and attach it to the model.
     *
     * @param  Request     $request
     * @param  string      $morphType
     * @param  int|string  $modelId
     * @return RedirectResponse
     */
    public function attach(Request $request, string $morphType, int|string $modelId): RedirectResponse
    {
        $request->validate(['name' => 'required|string|max:255']);

        $model = $this->resolveModel($morphType, $modelId);

        $component = SnippetComponent::create([
            'name_bsc'   => $request->input('name'),
            'status_bsc' => 'draft',
        ]);

        $model->attachSnippet($component);

        return redirect()
            ->route('snippet-builder.design', [$morphType, $modelId])
            ->with('success', 'Component "' . $component->name_bsc . '" added.');
    }

    /**
     * Detach a SnippetComponent from the model (the component is NOT deleted).
     *
     * @param  Request          $request
     * @param  string           $morphType
     * @param  int|string       $modelId
     * @param  SnippetComponent $component
     * @return RedirectResponse
     */
    public function detach(
        Request $request,
        string $morphType,
        int|string $modelId,
        SnippetComponent $component
    ): RedirectResponse {
        $model = $this->resolveModel($morphType, $modelId);

        $model->detachSnippet($component);

        return redirect()
            ->route('snippet-builder.design', [$morphType, $modelId])
            ->with('success', 'Component detached.');
    }
}
