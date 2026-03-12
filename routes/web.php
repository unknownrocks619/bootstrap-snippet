<?php

/**
 * bootstrap-snippet — publishable routes file
 *
 * Publish with:
 *   php artisan vendor:publish --tag=bootstrap-snippet-routes
 *
 * Once published to routes/bootstrap-snippet.php you can:
 *   - Change the URL prefix
 *   - Swap or add middleware (e.g. 'auth', 'role:admin')
 *   - Remove routes you don't need
 *   - Add extra routes alongside the package ones
 *
 * The route names (snippet-builder.*) are used internally by the package
 * views and helpers — rename them only if you also update your own views.
 */

use Illuminate\Support\Facades\Route;
use Binod\BootstrapSnippet\Http\Controllers\ComponentController;
use Binod\BootstrapSnippet\Http\Controllers\DesignController;
use Binod\BootstrapSnippet\Http\Controllers\MediaController;
use Binod\BootstrapSnippet\Http\Controllers\SectionController;

Route::prefix(config('bootstrap-snippet.prefix', 'snippet-builder'))
    ->middleware(config('bootstrap-snippet.middleware', ['web']))
    ->name('snippet-builder.')
    ->group(function () {

        // ── Component CRUD ────────────────────────────────────────────────
        Route::get('/',                         [ComponentController::class, 'index'])->name('index');
        Route::get('/create',                   [ComponentController::class, 'create'])->name('create');
        Route::post('/',                        [ComponentController::class, 'store'])->name('store');
        Route::get('/{component}/edit',         [ComponentController::class, 'edit'])->name('edit');
        Route::put('/{component}',              [ComponentController::class, 'update'])->name('update');
        Route::delete('/{component}',           [ComponentController::class, 'destroy'])->name('destroy');
        Route::get('/{component}/preview',      [ComponentController::class, 'preview'])->name('preview');

        // ── Publish / Unpublish ───────────────────────────────────────────
        Route::post('/{component}/publish',     [ComponentController::class, 'publish'])->name('publish');
        Route::post('/{component}/unpublish',   [ComponentController::class, 'unpublish'])->name('unpublish');

        // ── Section browser API ───────────────────────────────────────────
        Route::get('/api/sections',             [SectionController::class, 'index'])->name('sections.index');
        Route::get('/api/sections/{key}',       [SectionController::class, 'show'])->name('sections.show');

        // ── Layout management API ─────────────────────────────────────────
        Route::post('/{component}/layouts',                        [ComponentController::class, 'addLayout'])->name('layouts.store');
        Route::put('/{component}/layouts/{layout}',                [ComponentController::class, 'updateLayout'])->name('layouts.update');
        Route::delete('/{component}/layouts/{layout}',             [ComponentController::class, 'removeLayout'])->name('layouts.destroy');
        Route::post('/{component}/layouts/reorder',                [ComponentController::class, 'reorderLayouts'])->name('layouts.reorder');

        // ── Media upload ──────────────────────────────────────────────────
        Route::post('/media/upload',            [MediaController::class, 'upload'])->name('media.upload');

        // ── Generic page designer ─────────────────────────────────────────
        // Works with any Eloquent model that uses HasBootstrapSnippets.
        // {morphType} is a morph-map alias OR the FQCN with backslashes
        // replaced by dots (e.g. "App.Models.Page").
        // Use $model->designUrl() to build the correct link.
        Route::get('/design/{morphType}/{modelId}',                      [DesignController::class, 'show'])->name('design');
        Route::post('/design/{morphType}/{modelId}/attach',              [DesignController::class, 'attach'])->name('design.attach');
        Route::delete('/design/{morphType}/{modelId}/detach/{component}', [DesignController::class, 'detach'])->name('design.detach');
    });
