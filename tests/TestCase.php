<?php

namespace Binod\BootstrapSnippet\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base test case for the binod/bootstrap-snippet package.
 *
 * Extends Laravel's own application TestCase — no third-party packages
 * (e.g. Orchestra Testbench) required.
 *
 * Everything the tests need is provided automatically because the package
 * uses Laravel's auto-discovery mechanism, so the service provider is
 * registered as part of the normal app bootstrap:
 *
 *  - Routes  (loadRoutesFrom inside BootstrapSnippetServiceProvider::boot)
 *  - Migrations (loadMigrationsFrom inside BootstrapSnippetServiceProvider::boot)
 *  - Config defaults (mergeConfigFrom inside BootstrapSnippetServiceProvider::register)
 *
 * The RefreshDatabase trait wraps every test in a database transaction that
 * is automatically rolled back when the test finishes, so each test starts
 * with a clean state without the overhead of re-running migrations.
 *
 * SQLite foreign-key enforcement is already on by default via the app's
 * database config:
 *   'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true)
 *
 * @package Binod\BootstrapSnippet\Tests
 */
abstract class TestCase extends \Tests\TestCase
{
    use RefreshDatabase;
}
