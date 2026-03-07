<?php

namespace Binod\BootstrapSnippet\Tests\Unit;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Models\SnippetLayout;
use Binod\BootstrapSnippet\Services\SectionService;
use Binod\BootstrapSnippet\Support\TableName;
use Binod\BootstrapSnippet\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\CoversClass;
use Mockery;

/**
 * Unit tests for the SnippetLayout Eloquent model.
 *
 * Covers: normalizeEmbedUrl(), getRenderedHtmlAttribute (scalar substitution,
 * repeater expansion, XSS escaping, container-type swap, missing section
 * fallback), and the component() relationship.
 */
#[CoversClass(\Binod\BootstrapSnippet\Models\SnippetLayout::class)]
class SnippetLayoutTest extends TestCase
{
    // ── normalizeEmbedUrl ────────────────────────────────────────────────

    #[Test]
    public function normalizeEmbedUrl_converts_youtube_watch_url(): void
    {
        $result = SnippetLayout::normalizeEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $result);
    }

    #[Test]
    public function normalizeEmbedUrl_converts_youtube_watch_url_with_extra_params(): void
    {
        $result = SnippetLayout::normalizeEmbedUrl('https://www.youtube.com/watch?list=PLxxx&v=abc123xyz');

        $this->assertSame('https://www.youtube.com/embed/abc123xyz', $result);
    }

    #[Test]
    public function normalizeEmbedUrl_converts_youtube_short_url(): void
    {
        $result = SnippetLayout::normalizeEmbedUrl('https://youtu.be/dQw4w9WgXcQ');

        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ', $result);
    }

    #[Test]
    public function normalizeEmbedUrl_converts_vimeo_url(): void
    {
        $result = SnippetLayout::normalizeEmbedUrl('https://vimeo.com/123456789');

        $this->assertSame('https://player.vimeo.com/video/123456789', $result);
    }

    #[Test]
    public function normalizeEmbedUrl_returns_already_embedded_youtube_url_unchanged(): void
    {
        $embed = 'https://www.youtube.com/embed/dQw4w9WgXcQ';

        $this->assertSame($embed, SnippetLayout::normalizeEmbedUrl($embed));
    }

    #[Test]
    public function normalizeEmbedUrl_returns_unrecognised_url_unchanged(): void
    {
        $url = 'https://example.com/some-video';

        $this->assertSame($url, SnippetLayout::normalizeEmbedUrl($url));
    }

    #[Test]
    public function normalizeEmbedUrl_returns_empty_string_unchanged(): void
    {
        $this->assertSame('', SnippetLayout::normalizeEmbedUrl(''));
    }

    #[Test]
    public function normalizeEmbedUrl_trims_whitespace_from_input(): void
    {
        $result = SnippetLayout::normalizeEmbedUrl('  https://youtu.be/abc123  ');

        $this->assertSame('https://www.youtube.com/embed/abc123', $result);
    }

    // ── getRenderedHtmlAttribute ─────────────────────────────────────────

    /**
     * Build a minimal SnippetLayout and stub the SectionService in the IoC
     * container so tests are isolated from the file system.
     *
     * @param  array<string,mixed> $sectionOverrides  Merge into the base section stub.
     * @param  array<string,mixed> $layoutAttrs       Extra layout attributes (suffixed column names).
     * @return SnippetLayout
     */
    private function makeLayout(array $sectionOverrides = [], array $layoutAttrs = []): SnippetLayout
    {
        $section = array_merge([
            'key'      => 'test-section',
            'name'     => 'Test Section',
            'category' => 'test',
            'html'     => '<div class="container"><h1>{{title}}</h1></div>',
            'fields'   => [
                ['key' => 'title', 'label' => 'Title', 'type' => 'text', 'default' => 'Default Title'],
            ],
        ], $sectionOverrides);

        $mockService = Mockery::mock(SectionService::class);
        $mockService->shouldReceive('getSection')
            ->with('test-section')
            ->andReturn($section);

        $this->app->instance(SectionService::class, $mockService);

        $component = SnippetComponent::create(['name_bsc' => 'Test Component']);

        return $component->layouts()->create(array_merge([
            'section_key_bsl'  => 'test-section',
            'section_name_bsl' => 'Test Section',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ], $layoutAttrs));
    }

    #[Test]
    public function rendered_html_uses_default_field_values_when_config_is_empty(): void
    {
        $layout = $this->makeLayout();

        $this->assertStringContainsString('Default Title', $layout->rendered_html);
    }

    #[Test]
    public function rendered_html_substitutes_config_values_over_defaults(): void
    {
        $layout = $this->makeLayout([], ['config_bsl' => ['title' => 'Custom Title']]);

        $this->assertStringContainsString('Custom Title', $layout->rendered_html);
        $this->assertStringNotContainsString('Default Title', $layout->rendered_html);
    }

    #[Test]
    public function rendered_html_escapes_xss_in_text_fields(): void
    {
        $layout = $this->makeLayout([], ['config_bsl' => ['title' => '<script>alert(1)</script>']]);

        $html = $layout->rendered_html;

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function rendered_html_does_not_escape_textarea_fields(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '<div>{{body}}</div>',
                'fields' => [
                    ['key' => 'body', 'label' => 'Body', 'type' => 'textarea', 'default' => ''],
                ],
            ],
            ['config_bsl' => ['body' => '<p><strong>Bold</strong> text</p>']]
        );

        $this->assertStringContainsString('<p><strong>Bold</strong> text</p>', $layout->rendered_html);
    }

    #[Test]
    public function rendered_html_normalizes_embed_field_watch_url(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '<iframe src="{{video}}"></iframe>',
                'fields' => [
                    ['key' => 'video', 'label' => 'Video', 'type' => 'embed', 'default' => ''],
                ],
            ],
            ['config_bsl' => ['video' => 'https://www.youtube.com/watch?v=abc123']]
        );

        $this->assertStringContainsString('https://www.youtube.com/embed/abc123', $layout->rendered_html);
    }

    #[Test]
    public function rendered_html_expands_repeater_blocks_from_config(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '<ul>{{#items}}<li>{{label}}</li>{{/items}}</ul>',
                'fields' => [
                    [
                        'key'     => 'items',
                        'label'   => 'Items',
                        'type'    => 'repeater',
                        'default' => [],
                    ],
                ],
            ],
            [
                'config_bsl' => [
                    'items' => [
                        ['label' => 'Alpha'],
                        ['label' => 'Beta'],
                        ['label' => 'Gamma'],
                    ],
                ],
            ]
        );

        $html = $layout->rendered_html;

        $this->assertStringContainsString('<li>Alpha</li>', $html);
        $this->assertStringContainsString('<li>Beta</li>', $html);
        $this->assertStringContainsString('<li>Gamma</li>', $html);
        $this->assertStringNotContainsString('{{#items}}', $html);
        $this->assertStringNotContainsString('{{/items}}', $html);
    }

    #[Test]
    public function rendered_html_expands_repeater_blocks_from_default_when_config_empty(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '<ul>{{#items}}<li>{{label}}</li>{{/items}}</ul>',
                'fields' => [
                    [
                        'key'     => 'items',
                        'label'   => 'Items',
                        'type'    => 'repeater',
                        'default' => [
                            ['label' => 'Default One'],
                            ['label' => 'Default Two'],
                        ],
                    ],
                ],
            ]
        );

        $html = $layout->rendered_html;

        $this->assertStringContainsString('<li>Default One</li>', $html);
        $this->assertStringContainsString('<li>Default Two</li>', $html);
    }

    #[Test]
    public function rendered_html_substitutes_idx_in_repeater_blocks(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '{{#items}}<div id="item-{{_idx}}">{{label}}</div>{{/items}}',
                'fields' => [
                    [
                        'key'     => 'items',
                        'label'   => 'Items',
                        'type'    => 'repeater',
                        'default' => [],
                    ],
                ],
            ],
            [
                'config_bsl' => [
                    'items' => [['label' => 'A'], ['label' => 'B']],
                ],
            ]
        );

        $html = $layout->rendered_html;

        $this->assertStringContainsString('id="item-1"', $html);
        $this->assertStringContainsString('id="item-2"', $html);
    }

    #[Test]
    public function rendered_html_escapes_xss_inside_repeater_items(): void
    {
        $layout = $this->makeLayout(
            [
                'html'   => '{{#items}}<span>{{text}}</span>{{/items}}',
                'fields' => [
                    ['key' => 'items', 'label' => 'Items', 'type' => 'repeater', 'default' => []],
                ],
            ],
            ['config_bsl' => ['items' => [['text' => '<script>alert()</script>']]]]
        );

        $html = $layout->rendered_html;

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function rendered_html_swaps_container_to_container_fluid_when_layout_type_is_fluid(): void
    {
        $layout = $this->makeLayout(
            ['html' => '<section><div class="container"><p>Content</p></div></section>'],
            ['layout_type_bsl' => 'container-fluid']
        );

        $html = $layout->rendered_html;

        $this->assertStringContainsString('container-fluid', $html);
        $this->assertStringNotContainsString('"container"', $html);
    }

    #[Test]
    public function rendered_html_swaps_container_fluid_to_container_when_layout_type_is_boxed(): void
    {
        $layout = $this->makeLayout(
            ['html' => '<section><div class="container-fluid"><p>Content</p></div></section>'],
            ['layout_type_bsl' => 'container']
        );

        $html = $layout->rendered_html;

        $this->assertStringNotContainsString('container-fluid', $html);
        $this->assertStringContainsString('container', $html);
    }

    #[Test]
    public function rendered_html_returns_warning_div_when_section_key_not_found(): void
    {
        $mockService = Mockery::mock(SectionService::class);
        $mockService->shouldReceive('getSection')
            ->with('missing-section')
            ->andReturn(null);

        $this->app->instance(SectionService::class, $mockService);

        $component = SnippetComponent::create(['name_bsc' => 'Test']);
        $layout    = $component->layouts()->create([
            'section_key_bsl'  => 'missing-section',
            'section_name_bsl' => 'Missing',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->assertStringContainsString('alert-warning', $layout->rendered_html);
        $this->assertStringContainsString('missing-section', $layout->rendered_html);
    }

    // ── Relationship ─────────────────────────────────────────────────────

    #[Test]
    public function layout_belongs_to_its_component(): void
    {
        $component = SnippetComponent::create(['name_bsc' => 'Parent']);
        $layout    = $component->layouts()->create([
            'section_key_bsl'  => 'hero',
            'section_name_bsl' => 'Hero',
            'sort_order_bsl'   => 0,
            'layout_type_bsl'  => 'container',
            'config_bsl'       => [],
        ]);

        $this->assertSame($component->getKey(), $layout->component->getKey());
    }

    // ── Table name ───────────────────────────────────────────────────────

    #[Test]
    public function layout_uses_the_correct_table_name(): void
    {
        $layout = new SnippetLayout();

        $this->assertSame('bsnippet_layout_bsl', $layout->getTable());
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
