<?php

use App\Support\Link;

test('public links end in a slash and carry no host', function (string $path, string $link) {
    expect(Link::to($path))->toBe($link);
})->with([
    ['', '/'],
    ['/', '/'],
    ['about', '/about/'],
    ['/paint-correction/', '/paint-correction/'],
    ['category/winter', '/category/winter/'],
]);
