<?php

test('unknown pages show a translated 404', function () {
    $this->get('/tidak-ada')->assertNotFound()->assertSee('Page not found');
    $this->withSession(['locale' => 'id'])->get('/tidak/ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
});

test('every error page renders', function (int $code) {
    expect(view("errors.$code")->render())->toContain((string) $code);
})->with([403, 404, 419, 429, 500, 503]);

test('shared links have a title, description and existing images', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    expect($html)->toContain('og:title')->toContain('name="description"')->toContain('images/og.png');
    foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'images/og.png'] as $file) {
        expect(filesize(public_path($file)))->toBeGreaterThan(0);
    }
})->with(['/', '/login']);
