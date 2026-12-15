<?php

namespace App\Support;

/**
 * Links to public pages. Every WordPress address ends in a slash, and Laravel
 * strips it from the links it builds, so public links are built here instead.
 * They carry no host name, because pages are cached for every visitor.
 */
class Link
{
    public static function to(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? '/' : '/'.$path.'/';
    }
}
