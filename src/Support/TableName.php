<?php

namespace Binod\BootstrapSnippet\Support;

/**
 * TableName
 *
 * Central helper for resolving the fully-qualified table name for each of the
 * three core package tables.  Reads the optional `db_prefix` value from the
 * package config and prepends it to the fixed base name.
 *
 * ### Table base names and abbreviations
 * | Table                     | Abbreviation |
 * |---------------------------|--------------|
 * | bsnippet_component_bsc    | bsc          |
 * | bsnippet_layout_bsl       | bsl          |
 * | bsnippet_snippetable_bss  | bss          |
 *
 * The abbreviation is used as a suffix on every column in that table
 * (e.g. `name_bsc`, `id_bsc`, `id_bsc_bsl`).
 *
 * ### With a custom prefix
 * If `bootstrap-snippet.db_prefix` is set to `"test"`, the resolved names
 * become:
 * - `test_bsnippet_component_bsc`
 * - `test_bsnippet_layout_bsl`
 * - `test_bsnippet_snippetable_bss`
 *
 * @package Binod\BootstrapSnippet\Support
 */
class TableName
{
    /** Abbreviation suffix for the component table columns. */
    public const BSC = 'bsc';

    /** Abbreviation suffix for the layout table columns. */
    public const BSL = 'bsl';

    /** Abbreviation suffix for the snippetable pivot table columns. */
    public const BSS = 'bss';

    /**
     * Resolve the optional user-defined DB table prefix.
     *
     * If `bootstrap-snippet.db_prefix` is set (e.g. `"test"`), returns
     * `"test_"`.  If empty or not set, returns an empty string.
     *
     * @return string  Prefix including trailing underscore, or empty string.
     */
    public static function prefix(): string
    {
        $p = config('bootstrap-snippet.db_prefix', '');
        if (empty($p)) {
            return '';
        }
        return rtrim((string) $p, '_') . '_';
    }

    /**
     * Fully-qualified name for the SnippetComponent table.
     *
     * @return string  e.g. `bsnippet_component_bsc` or `test_bsnippet_component_bsc`
     */
    public static function component(): string
    {
        return static::prefix() . 'bsnippet_component_bsc';
    }

    /**
     * Fully-qualified name for the SnippetLayout table.
     *
     * @return string  e.g. `bsnippet_layout_bsl` or `test_bsnippet_layout_bsl`
     */
    public static function layout(): string
    {
        return static::prefix() . 'bsnippet_layout_bsl';
    }

    /**
     * Fully-qualified name for the polymorphic snippetables pivot table.
     *
     * @return string  e.g. `bsnippet_snippetable_bss` or `test_bsnippet_snippetable_bss`
     */
    public static function snippetable(): string
    {
        return static::prefix() . 'bsnippet_snippetable_bss';
    }
}
