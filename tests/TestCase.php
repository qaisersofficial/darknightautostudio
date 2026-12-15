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

    /**
     * Laravel's test client strips the ending slash from every address, but the
     * public pages live at addresses that end in one.
     *
     * @param  string  $uri
     * @return string
     */
    protected function prepareUrlForRequest($uri)
    {
        [$path, $query] = array_pad(explode('?', $uri, 2), 2, null);
        $url = parent::prepareUrlForRequest($path);

        if (strlen($path) > 1 && str_ends_with($path, '/') && ! str_ends_with($url, '/')) {
            $url .= '/';
        }

        return $query === null ? $url : $url.'?'.$query;
    }
}
