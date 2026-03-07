<?php

namespace Binod\BootstrapSnippet\Models;

use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * SnippetLayout
 *
 * Represents a single section row within a SnippetComponent.
 *
 * Database table: `bsnippet_layout_bsl`  (prefix configurable via db_prefix)
 *
 * ### Columns (all suffixed with _bsl)
 * | Column                | Type    | Notes                                      |
 * |-----------------------|---------|--------------------------------------------|
 * | id_bsl                | bigint  | Auto-increment primary key                 |
 * | id_bsc_bsl            | bigint  | FK → bsnippet_component_bsc.id_bsc         |
 * | section_key_bsl       | string  | Key from section JSON                      |
 * | section_name_bsl      | string  | Human-readable label, denormalised         |
 * | section_category_bsl  | string  | Category slug, denormalised                |
 * | sort_order_bsl        | int     | Position within the component              |
 * | layout_type_bsl       | string  | `container` or `container-fluid`           |
 * | config_bsl            | json    | User-supplied field values                 |
 * | custom_html_bsl       | longText| Reserved for future free-form overrides    |
 * | created_user_id_bsl   | bigint  | Auth user ID at creation (nullable)        |
 * | deleted_user_id_bsl   | bigint  | Auth user ID at soft-delete (nullable)     |
 * | created_at_bsl        | timestamp |                                          |
 * | updated_at_bsl        | timestamp |                                          |
 * | deleted_at_bsl        | timestamp | SoftDeletes column                       |
 *
 * @package Binod\BootstrapSnippet\Models
 *
 * @property int                 $id_bsl
 * @property int                 $id_bsc_bsl
 * @property string              $section_key_bsl
 * @property string              $section_name_bsl
 * @property string|null         $section_category_bsl
 * @property int                 $sort_order_bsl
 * @property string              $layout_type_bsl  'container' | 'container-fluid'
 * @property array<string,mixed> $config_bsl
 * @property string|null         $custom_html_bsl
 * @property int|null            $created_user_id_bsl
 * @property int|null            $deleted_user_id_bsl
 * @property \Illuminate\Support\Carbon $created_at_bsl
 * @property \Illuminate\Support\Carbon $updated_at_bsl
 * @property \Illuminate\Support\Carbon|null $deleted_at_bsl
 *
 * @property-read string $rendered_html  Fully resolved Bootstrap 5 HTML (via accessor).
 */
class SnippetLayout extends Model
{
    use SoftDeletes;

    // ── Timestamp / PK constants ──────────────────────────────────────────
    const CREATED_AT = 'created_at_bsl';
    const UPDATED_AT = 'updated_at_bsl';
    const DELETED_AT = 'deleted_at_bsl';

    /** @var string  Suffixed primary key. */
    protected $primaryKey = 'id_bsl';

    /** @var array<int, string>  Mass-assignment guard — only primary key is protected. */
    protected $guarded = ['id_bsl'];

    /**
     * Attribute casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'config_bsl' => 'array',
    ];

    /**
     * Resolve the table name at construction time.
     *
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(TableName::layout());
    }

    /**
     * Boot hook — audit column auto-fill.
     */
    protected static function booted(): void
    {
        static::creating(function (self $layout) {
            static::fillAuditColumn($layout, 'created_user_id_bsl');
        });

        static::deleting(function (self $layout) {
            static::fillAuditColumn($layout, 'deleted_user_id_bsl');
        });
    }

    // ── Relationships ──────────────────────────────────────────────────────

    /**
     * The parent SnippetComponent this layout belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<SnippetComponent, SnippetLayout>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(SnippetComponent::class, 'id_bsc_bsl', 'id_bsc');
    }

    // ── Rendering ─────────────────────────────────────────────────────────

    /**
     * Render the section HTML with all field values substituted.
     *
     * Performs, in order:
     * 1. Repeater block expansion (`{{#key}}…{{/key}}`)
     * 2. Scalar placeholder substitution (`{{field_key}}`)
     * 3. Container type swap (bidirectional)
     *
     * @return string  Fully resolved Bootstrap 5 HTML.
     */
    public function getRenderedHtmlAttribute(): string
    {
        $sectionService = app(\Binod\BootstrapSnippet\Services\SectionService::class);
        $section = $sectionService->getSection($this->section_key_bsl);

        if (!$section) {
            return '<div class="alert alert-warning">Section not found: ' . e($this->section_key_bsl) . '</div>';
        }

        $html   = $section['html'];
        $config = $this->config_bsl ?? [];

        // ── 1. Repeater blocks: {{#key}}...template...{{/key}} ───────────
        preg_match_all('/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s', $html, $repeaterMatches, PREG_SET_ORDER);
        foreach ($repeaterMatches as $match) {
            $repeaterKey = $match[1];
            $template    = $match[2];

            $items = $config[$repeaterKey] ?? [];
            if (empty($items)) {
                foreach ($section['fields'] as $field) {
                    if ($field['key'] === $repeaterKey && isset($field['default'])) {
                        $items = $field['default'];
                        break;
                    }
                }
            }

            $rendered = '';
            foreach ((array) $items as $idx => $item) {
                $itemHtml = $template;
                foreach ((array) $item as $k => $v) {
                    $itemHtml = str_replace('{{' . $k . '}}', e((string) $v), $itemHtml);
                }
                $itemHtml = str_replace('{{_idx}}', (string) ($idx + 1), $itemHtml);
                $rendered .= $itemHtml;
            }

            $html = str_replace($match[0], $rendered, $html);
        }

        // ── 2. Scalar placeholder substitution ───────────────────────────
        foreach ($section['fields'] as $field) {
            if ($field['type'] === 'repeater') {
                continue;
            }
            $value = (string) ($config[$field['key']] ?? ($field['default'] ?? ''));
            if ($field['type'] === 'embed') {
                $value = static::normalizeEmbedUrl($value);
            }
            $safe = in_array($field['type'], ['textarea']) ? $value : e($value);
            $html = str_replace('{{' . $field['key'] . '}}', $safe, $html);
        }

        // ── 3. Apply layout_type: swap container class (bidirectional) ───
        $layoutType = $this->layout_type_bsl ?? 'container';
        if ($layoutType === 'container-fluid') {
            $html = preg_replace('/class="([^"]*)\bcontainer\b(?!-fluid)([^"]*)"/', 'class="$1container-fluid$2"', $html);
        } else {
            $html = preg_replace('/\bcontainer-fluid\b/', 'container', $html);
        }

        return $html;
    }

    /**
     * Convert a YouTube or Vimeo watch/share URL to its embeddable iframe URL.
     *
     * @param  string $url
     * @return string
     */
    public static function normalizeEmbedUrl(string $url): string
    {
        $url = trim($url);
        if (empty($url)) return $url;

        if (preg_match('/youtube\.com\/watch\?(?:.*&)?v=([a-zA-Z0-9_-]+)/', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        return $url;
    }

    // ── Audit helper ──────────────────────────────────────────────────────

    protected static function fillAuditColumn(self $layout, string $column): void
    {
        $authConfig = config('bootstrap-snippet.auth', []);
        if (empty($authConfig['enabled'])) {
            return;
        }
        $guard = $authConfig['guard'] ?? 'web';
        if (Auth::guard($guard)->check()) {
            $layout->{$column} = Auth::guard($guard)->id();
        }
    }
}
