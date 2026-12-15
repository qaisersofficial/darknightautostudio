<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Vite;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Always test the built files, even while "npm run dev" is running.
        Vite::useHotFile(storage_path('framework/testing/no-vite-dev-server'));
    }
}
