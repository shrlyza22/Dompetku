<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

test('every text in the app is translated', function (string $locale) {
    $translations = json_decode(file_get_contents(lang_path("$locale.json")), true);
    $missing = [];

    foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())] as $file) {
        preg_match_all('/__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)+)\'|"((?:[^"\\\\$]|\\\\.)+)")/', $file->getContents(), $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $key = stripslashes($match[1] ?: $match[2]);
            // Kunci seperti auth.password ada di file lang/{locale}/auth.php
            $inFile = preg_match("/^[a-z]+\.[a-z_]+$/", $key) && Lang::has($key, $locale, false);
            if (! isset($translations[$key]) && ! $inFile) {
                $missing[] = $file->getFilename().': '.$key;
            }
        }
    }

    expect($missing)->toBe([]);
})->with(['id', 'en']);

test('visitors can switch language', function () {
    $this->from('/')->get('/set-locale/id')->assertRedirect('/');
    $this->get('/')->assertSee('Catat Transaksi')->assertSee('Masuk');
    $this->post('/login', [])->assertSessionHasErrors(['email' => 'Email wajib diisi.']);

    $this->get('/set-locale/en');
    $this->get('/')->assertSee('Track Transactions')->assertDontSee('Catat Transaksi');
});
