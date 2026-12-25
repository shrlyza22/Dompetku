<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('replacing or removing the avatar deletes the old file', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    // PNG 1x1, supaya test tidak butuh ekstensi GD
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $save = fn (array $data) => $this->actingAs($user)->patch('/profile', ['name' => 'A', 'email' => $user->email] + $data)->assertSessionHasNoErrors();

    $save(['avatar' => UploadedFile::fake()->createWithContent('a.png', $png)]);
    $first = Storage::disk('public')->allFiles();
    $save(['avatar' => UploadedFile::fake()->createWithContent('b.png', $png)]);
    $second = Storage::disk('public')->allFiles();

    expect($first)->toHaveCount(1)->and($second)->toHaveCount(1)->and($second)->not->toBe($first);

    $save(['remove_avatar' => '1']);
    expect(Storage::disk('public')->allFiles())->toBe([])->and($user->fresh()->avatar)->toBeNull();
});
