<?php

namespace Binod\BootstrapSnippet\Models;

use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * SnippetComponent
 *
 * Represents a complete page component — a named, ordered collection of
 * Bootstrap 5 section layouts assembled through the page builder.
 *
 * Database table: `bsnippet_component_bsc`  (prefix configurable via db_prefix)
 *
 * ### Columns (all suffixed with _bsc)
 * | Column              | Type    | Notes                                        |
 * |---------------------|---------|----------------------------------------------|
 * | id_bsc              | bigint  | Auto-increment primary key                   |
 * | name_bsc            | string  | Human-readable label                         |
 * | slug_bsc            | string  | URL-safe unique identifier, auto-generated   |
 * | description_bsc     | text    | Optional description                         |
 * | status_bsc          | string  | `draft` or `published`                       |
 * | is_active_bsc       | bool    | Hides from public listing when false         |
 * | layout_type_bsc     | string  | Default container type for new sections      |
 * | bg_color_bsc        | string  | CSS background-color for the page            |
 * | bg_image_bsc        | string  | URL for a background image                   |
 * | bg_position_bsc     | string  | CSS background-position                      |
 * | bg_size_bsc         | string  | CSS background-size                          |
 * | created_user_id_bsc | bigint  | Auth user ID at creation (nullable)          |
 * | deleted_user_id_bsc | bigint  | Auth user ID at soft-delete (nullable)       |
 * | created_at_bsc      | timestamp |                                            |
 * | updated_at_bsc      | timestamp |                                            |
 * | deleted_at_bsc      | timestamp | SoftDeletes column                         |
 *
 * @package Binod\BootstrapSnippet\Models
 *
 * @property int         $id_bsc
 * @property string      $name_bsc
 * @property string      $slug_bsc
 * @property string|null $description_bsc
 * @property string      $status_bsc       'draft' | 'published'
 * @property bool        $is_active_bsc
 * @property string      $layout_type_bsc  'container' | 'container-fluid'
 * @property string|null $bg_color_bsc
 * @property string|null $bg_image_bsc
 * @property string|null $bg_position_bsc
 * @property string|null $bg_size_bsc
 * @property int|null    $created_user_id_bsc
 * @property int|null    $deleted_user_id_bsc
 * @property \Illuminate\Support\Carbon $created_at_bsc
 * @property \Illuminate\Support\Carbon $updated_at_bsc
 * @property \Illuminate\Support\Carbon|null $deleted_at_bsc
 */
class SnippetComponent extends Model
{
    use SoftDeletes;

    // ── Timestamp / PK constants ──────────────────────────────────────────
    const CREATED_AT = 'created_at_bsc';
    const UPDATED_AT = 'updated_at_bsc';
    const DELETED_AT = 'deleted_at_bsc';

    /** @var string  Suffixed primary key. */
    protected $primaryKey = 'id_bsc';

    /** @var array<int, string>  Mass-assignment guard — only primary key is protected. */
    protected $guarded = ['id_bsc'];

    /**
     * Resolve the table name (with optional db_prefix) at construction time.
     *
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(TableName::component());
    }

    /**
     * Boot hook — registers Eloquent event listeners.
     *
     * - **creating**: populates slug_bsc, status_bsc, layout_type_bsc defaults;
     *   fills created_user_id_bsc when auth.enabled = true and a user is logged in.
     * - **deleting**: fills deleted_user_id_bsc under the same conditions.
     */
    protected static function booted(): void
    {
        static::creating(function (self $component) {
            if (empty($component->slug_bsc)) {
                $component->slug_bsc = Str::slug($component->name_bsc);
            }
            if (empty($component->status_bsc)) {
                $component->status_bsc = config('bootstrap-snippet.defaults.status', 'draft');
            }
            if (empty($component->layout_type_bsc)) {
                $component->layout_type_bsc = config('bootstrap-snippet.defaults.layout_type', 'container');
            }

            // Audit: record who created this
            static::fillCreatedUserId($component, 'created_user_id_bsc');
        });

        static::deleting(function (self $component) {
            // Audit: record who deleted this
            static::fillDeletedUserId($component, 'deleted_user_id_bsc');
        });
    }

    // ── Relationships ──────────────────────────────────────────────────────

    /**
     * The ordered section layouts belonging to this component.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<SnippetLayout>
     */
    public function layouts(): HasMany
    {
        return $this->hasMany(SnippetLayout::class, 'id_bsc_bsl', 'id_bsc')
            ->orderBy('sort_order_bsl');
    }

    // ── Status helpers ─────────────────────────────────────────────────────

    /** @return bool  True when status_bsc === 'draft'. */
    public function isDraft(): bool
    {
        return $this->status_bsc === 'draft';
    }

    /** @return bool  True when status_bsc === 'published'. */
    public function isPublished(): bool
    {
        return $this->status_bsc === 'published';
    }

    // ── Styles ────────────────────────────────────────────────────────────

    /**
     * Build an inline CSS `style` string from the component's background settings.
     *
     * @return string  Semicolon-separated CSS properties, or empty string.
     */
    public function getPageStyles(): string
    {
        $styles = [];
        if (!empty($this->bg_color_bsc)) {
            $styles[] = 'background-color: ' . e($this->bg_color_bsc);
        }
        if (!empty($this->bg_image_bsc)) {
            $styles[] = "background-image: url('" . e($this->bg_image_bsc) . "')";
            $styles[] = 'background-position: ' . e($this->bg_position_bsc ?? 'center center');
            $styles[] = 'background-size: ' . e($this->bg_size_bsc ?? 'cover');
            $styles[] = 'background-repeat: no-repeat';
        }
        return implode('; ', $styles);
    }

    // ── Scopes ────────────────────────────────────────────────────────────

    /**
     * Scope: only published components.
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status_bsc', 'published');
    }

    /**
     * Scope: only active components (is_active_bsc = true).
     *
     * @param  Builder  $query
     * @return Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active_bsc', true);
    }

    // ── Inverse polymorphic relationship ──────────────────────────────────

    /**
     * All model instances of a given class that have this component attached.
     *
     * @param  class-string<Model>  $related
     * @return \Illuminate\Database\Eloquent\Relations\MorphToMany<Model>
     */
    public function attachedTo(string $related): MorphToMany
    {
        return $this->morphedByMany(
            $related,
            'snippetable_bss',
            TableName::snippetable(),
            'id_bsc_bss',
            'snippetable_bss_id'
        )->withPivot('sort_order_bss');
    }

    // ── Audit helpers ─────────────────────────────────────────────────────

    /**
     * Fill the created_user_id column when auth.enabled = true and user is logged in.
     *
     * @param  self    $model
     * @param  string  $column
     * @return void
     */
    protected static function fillCreatedUserId(self $model, string $column): void
    {
        $authConfig = config('bootstrap-snippet.auth', []);
        if (empty($authConfig['enabled'])) {
            return;
        }
        $guard = $authConfig['guard'] ?? 'web';
        if (Auth::guard($guard)->check()) {
            $model->{$column} = Auth::guard($guard)->id();
        }
    }

    /**
     * Fill the deleted_user_id column when auth.enabled = true and user is logged in.
     *
     * @param  self    $model
     * @param  string  $column
     * @return void
     */
    protected static function fillDeletedUserId(self $model, string $column): void
    {
        $authConfig = config('bootstrap-snippet.auth', []);
        if (empty($authConfig['enabled'])) {
            return;
        }
        $guard = $authConfig['guard'] ?? 'web';
        if (Auth::guard($guard)->check()) {
            $model->{$column} = Auth::guard($guard)->id();
        }
    }
}
