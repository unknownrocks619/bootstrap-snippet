<?php

namespace Binod\BootstrapSnippet\Tests\Feature;

use Binod\BootstrapSnippet\Models\SnippetComponent;
use Binod\BootstrapSnippet\Support\TableName;
use Binod\BootstrapSnippet\Tests\TestCase;
use Binod\BootstrapSnippet\Traits\HasBootstrapSnippets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * Feature tests for the HasBootstrapSnippets trait.
 *
 * Uses an in-test Page model backed by a temporary `test_pages` table so the
 * trait can be exercised against a real database without requiring a permanent
 * migration in the host application.
 */
#[CoversClass(\Binod\BootstrapSnippet\Traits\HasBootstrapSnippets::class)]
class HasBootstrapSnippetsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Create a minimal host-model table for the test
        Schema::create('test_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_pages');
        parent::tearDown();
    }

    // ── Relationship ─────────────────────────────────────────────────────

    #[Test]
    public function snippets_returns_morph_to_many_relation(): void
    {
        $page = TestPage::create(['title' => 'Home']);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\MorphToMany::class,
            $page->snippets()
        );
    }

    #[Test]
    public function snippets_is_empty_before_any_component_is_attached(): void
    {
        $page = TestPage::create(['title' => 'Home']);

        $this->assertCount(0, $page->snippets);
    }

    // ── attachSnippet ─────────────────────────────────────────────────────

    #[Test]
    public function attachSnippet_creates_a_pivot_row(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $component = SnippetComponent::create(['name_bsc' => 'Hero']);

        $page->attachSnippet($component);

        $this->assertCount(1, $page->fresh()->snippets);
    }

    #[Test]
    public function attachSnippet_auto_assigns_sort_order_starting_at_zero(): void
    {
        $page = TestPage::create(['title' => 'Home']);
        $c1   = SnippetComponent::create(['name_bsc' => 'Hero']);

        $page->attachSnippet($c1);

        $this->assertSame(0, $page->snippets()->first()->pivot->sort_order_bss);
    }

    #[Test]
    public function attachSnippet_appends_subsequent_components_with_incrementing_sort_order(): void
    {
        $page = TestPage::create(['title' => 'Home']);
        $c1   = SnippetComponent::create(['name_bsc' => 'Hero']);
        $c2   = SnippetComponent::create(['name_bsc' => 'Features']);

        $page->attachSnippet($c1);
        $page->attachSnippet($c2);

        $orders = $page->snippets()
            ->pluck(TableName::snippetable() . '.sort_order_bss')
            ->toArray();
        $this->assertSame([0, 1], $orders);
    }

    #[Test]
    public function attachSnippet_accepts_an_explicit_sort_order(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $component = SnippetComponent::create(['name_bsc' => 'CTA']);

        $page->attachSnippet($component, sortOrder: 5);

        $this->assertSame(5, $page->snippets()->first()->pivot->sort_order_bss);
    }

    #[Test]
    public function attaching_the_same_component_twice_does_not_create_duplicate_rows(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $component = SnippetComponent::create(['name_bsc' => 'Hero']);

        $page->attachSnippet($component);
        $page->attachSnippet($component); // should silently update, not duplicate

        $this->assertCount(1, $page->fresh()->snippets);
    }

    // ── detachSnippet ─────────────────────────────────────────────────────

    #[Test]
    public function detachSnippet_removes_the_pivot_row(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $component = SnippetComponent::create(['name_bsc' => 'Hero']);

        $page->attachSnippet($component);
        $page->detachSnippet($component);

        $this->assertCount(0, $page->fresh()->snippets);
    }

    #[Test]
    public function detachSnippet_on_unattached_component_is_a_noop(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $component = SnippetComponent::create(['name_bsc' => 'Hero']);

        // Should not throw
        $page->detachSnippet($component);

        $this->assertCount(0, $page->snippets);
    }

    // ── reorderSnippets ───────────────────────────────────────────────────

    #[Test]
    public function reorderSnippets_updates_sort_order_for_each_component(): void
    {
        $page = TestPage::create(['title' => 'Home']);
        $c1   = SnippetComponent::create(['name_bsc' => 'Hero']);
        $c2   = SnippetComponent::create(['name_bsc' => 'Features']);
        $c3   = SnippetComponent::create(['name_bsc' => 'CTA']);

        $page->attachSnippet($c1); // order 0
        $page->attachSnippet($c2); // order 1
        $page->attachSnippet($c3); // order 2

        // Reverse the order: c3 → 0, c1 → 1, c2 → 2
        $page->reorderSnippets([$c3->getKey(), $c1->getKey(), $c2->getKey()]);

        $ids = $page->snippets()->pluck(TableName::snippetable() . '.id_bsc_bss')->toArray();
        $this->assertSame([$c3->getKey(), $c1->getKey(), $c2->getKey()], $ids);
    }

    // ── clearSnippets ─────────────────────────────────────────────────────

    #[Test]
    public function clearSnippets_detaches_all_components(): void
    {
        $page = TestPage::create(['title' => 'Home']);
        $page->attachSnippet(SnippetComponent::create(['name_bsc' => 'Hero']));
        $page->attachSnippet(SnippetComponent::create(['name_bsc' => 'Features']));

        $page->clearSnippets();

        $this->assertCount(0, $page->fresh()->snippets);
    }

    // ── renderSnippets ────────────────────────────────────────────────────

    #[Test]
    public function renderSnippets_returns_html_string_instance(): void
    {
        $page = TestPage::create(['title' => 'Home']);

        $this->assertInstanceOf(HtmlString::class, $page->renderSnippets());
    }

    #[Test]
    public function renderSnippets_returns_empty_string_when_no_components_attached(): void
    {
        $page = TestPage::create(['title' => 'Home']);

        $this->assertSame('', (string) $page->renderSnippets());
    }

    #[Test]
    public function renderSnippets_skips_draft_components(): void
    {
        $page  = TestPage::create(['title' => 'Home']);
        $draft = SnippetComponent::create(['name_bsc' => 'Draft Hero', 'status_bsc' => 'draft']);

        $page->attachSnippet($draft);

        $this->assertSame('', (string) $page->renderSnippets());
    }

    #[Test]
    public function renderSnippets_skips_inactive_components(): void
    {
        $page     = TestPage::create(['title' => 'Home']);
        $inactive = SnippetComponent::create([
            'name_bsc'      => 'Inactive',
            'status_bsc'    => 'published',
            'is_active_bsc' => false,
        ]);

        $page->attachSnippet($inactive);

        $this->assertSame('', (string) $page->renderSnippets());
    }

    // ── scopePublished / scopeActive ──────────────────────────────────────

    #[Test]
    public function published_scope_filters_to_published_components(): void
    {
        $page      = TestPage::create(['title' => 'Home']);
        $draft     = SnippetComponent::create(['name_bsc' => 'Draft']);
        $published = SnippetComponent::create(['name_bsc' => 'Live', 'status_bsc' => 'published']);

        $page->attachSnippet($draft);
        $page->attachSnippet($published);

        $results = $page->snippets()->published()->get();

        $this->assertCount(1, $results);
        $this->assertSame('Live', $results->first()->name_bsc);
    }

    // ── attachedTo (inverse) ──────────────────────────────────────────────

    #[Test]
    public function attachedTo_returns_models_of_the_given_class_that_use_the_component(): void
    {
        $pageA     = TestPage::create(['title' => 'Page A']);
        $pageB     = TestPage::create(['title' => 'Page B']);
        $component = SnippetComponent::create(['name_bsc' => 'Shared Hero']);

        $pageA->attachSnippet($component);
        $pageB->attachSnippet($component);

        $pages = $component->attachedTo(TestPage::class)->get();

        $this->assertCount(2, $pages);
    }
}

/**
 * Minimal Eloquent model used only within this test class.
 * Backed by the `test_pages` table created in setUp().
 */
class TestPage extends Model
{
    use HasBootstrapSnippets;

    protected $table   = 'test_pages';
    protected $guarded = [];
}
