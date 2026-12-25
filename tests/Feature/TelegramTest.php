<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'app.locale' => 'id',
        'services.telegram' => ['token' => 'TOKEN', 'username' => 'dompetku_bot', 'webhook_secret' => 'rahasia'],
    ]);
    app()->setLocale('id');
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
});

function fakeTelegram(int $status = 200): void
{
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => $status === 200], $status)]);
}

function connected(User $user, array $events, int $hour = 19): User
{
    $user->forceFill(['telegram_chat_id' => '55', 'telegram_settings' => ['events' => $events, 'hour' => $hour, 'locale' => 'id']])->save();

    return $user;
}

function incoming(string $text, array $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'rahasia'], string $chatType = 'private')
{
    return test()->postJson('/telegram/webhook', ['update_id' => 1, 'message' => [
        'text' => $text, 'chat' => ['id' => 55, 'type' => $chatType], 'from' => ['language_code' => 'id'],
    ]], $headers);
}

function sentTexts(): array
{
    return Http::recorded()->map(function ($pair) {
        $caption = collect($pair[0]->isMultipart() ? $pair[0]->data() : [])->firstWhere('name', 'caption');

        return $caption['contents'] ?? $pair[0]['text'] ?? '';
    })->all();
}

function expense(User $user, int $amount, string $date = '2026-12-10')
{
    return test()->actingAs($user)->post('/transactions', ['type' => 'expense', 'title' => 'Kopi <b>', 'amount' => $amount, 'date' => $date])->assertRedirect();
}

test('a user can connect with a one time link', function () {
    fakeTelegram();
    $other = connected(User::factory()->create(), []);

    $location = $this->actingAs($this->user)->post('/telegram/connect')->headers->get('Location');
    expect($location)->toStartWith('https://t.me/dompetku_bot?start=');
    $token = explode('start=', $location)[1];

    incoming("/start $token")->assertNoContent();

    expect($this->user->fresh()->telegram_chat_id)->toBe('55')
        ->and($other->fresh()->telegram_chat_id)->toBeNull();

    // Tautan yang sama tidak bisa dipakai lagi
    $this->user->fresh()->disconnectTelegram();
    incoming("/start $token");
    expect($this->user->fresh()->telegram_chat_id)->toBeNull();
    expect(sentTexts()[1])->toContain('sudah tidak berlaku');
});

test('expired links and group chats cannot connect', function () {
    fakeTelegram();
    $token = explode('start=', $this->actingAs($this->user)->post('/telegram/connect')->headers->get('Location'))[1];

    incoming("/start $token", chatType: 'group');
    expect($this->user->fresh()->telegram_chat_id)->toBeNull();
    Http::assertNothingSent();

    $this->travel(16)->minutes();
    incoming("/start $token");
    expect($this->user->fresh()->telegram_chat_id)->toBeNull();
});

test('the webhook rejects requests without the secret', function () {
    incoming('/start x', [])->assertForbidden();
    incoming('/start x', ['X-Telegram-Bot-Api-Secret-Token' => 'salah'])->assertForbidden();

    config(['services.telegram.webhook_secret' => null]);
    incoming('/start x', ['X-Telegram-Bot-Api-Secret-Token' => ''])->assertForbidden();
});

test('bot commands send a report and stop notifications', function () {
    fakeTelegram();
    connected($this->user, []);

    incoming('/laporan');
    expect(sentTexts()[0])->toContain('Laporan Dompetku');

    incoming('/stop');
    expect($this->user->fresh()->telegram_chat_id)->toBeNull();
});

test('budget alerts are sent once per level', function () {
    $this->travelTo('2026-12-10 03:00:00');
    fakeTelegram();
    connected($this->user, ['budget'])->update(['monthly_budget_limit' => 1000]);

    expense($this->user, 700);
    Http::assertNothingSent();
    expense($this->user, 100);
    expense($this->user, 50);
    expect(sentTexts())->toHaveCount(1)->and(sentTexts()[0])->toContain('mendekati limit')->toContain('Rp 800 dari Rp 1.000 (80%)');
    expense($this->user, 500);
    expense($this->user, 500);
    expect(sentTexts())->toHaveCount(2)->and(sentTexts()[1])->toContain('boncos');
});

test('only chosen notifications are sent and titles are escaped', function () {
    $this->travelTo('2026-12-10 03:00:00');
    fakeTelegram();
    connected($this->user, [])->update(['monthly_budget_limit' => 1]);
    expense($this->user, 700);
    Http::assertNothingSent();

    connected($this->user, ['transaction']);
    expense($this->user, 700);
    expect(sentTexts())->toHaveCount(1)->and(sentTexts()[0])->toContain('Kopi &lt;b&gt;: Rp 700');
});

test('scheduled notifications respect the hour, the day and are not repeated', function () {
    fakeTelegram();
    connected($this->user, ['reminder', 'weekly', 'monthly'], 8);
    $this->user->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => 900, 'date' => '2026-05-31']);

    // Senin 1 Juni 2026, 07:30 WIB: belum waktunya
    $this->travelTo('2026-06-01 07:30:00');
    $this->artisan('telegram:notify');
    Http::assertNothingSent();

    // 08:30 WIB
    $this->travelTo('2026-06-01 08:30:00');
    $this->user->transactions()->update(['created_at' => '2026-05-31 01:00:00']);
    $this->artisan('telegram:notify');
    $this->artisan('telegram:notify');
    $texts = sentTexts();
    expect($texts)->toHaveCount(3)
        ->and($texts[0])->toContain('Mei 2026')->toContain('Rp 900')
        ->and($texts[1])->toContain('25 Mei - 31 Mei 2026')->toContain('Rp 900')
        ->and($texts[2])->toContain('Belum ada catatan');

    // Selasa, sudah mencatat: tidak ada yang dikirim
    $this->travelTo('2026-06-02 08:30:00');
    $this->user->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => 1, 'date' => '2026-06-02']);
    $this->artisan('telegram:notify');
    expect(sentTexts())->toHaveCount(3);
});

test('a failed report is retried and a blocked bot disconnects the user', function () {
    $this->travelTo('2026-12-10 20:00:00');
    connected($this->user, ['reminder']);

    Http::fakeSequence('api.telegram.org/*')->push([], 500)->push(['ok' => true])->push(['ok' => false], 403);
    $this->artisan('telegram:notify');
    $this->artisan('telegram:notify');
    expect($this->user->fresh()->telegram_sent)->toBe(['reminder' => '2026-12-10']);

    $this->travelTo('2026-12-11 20:00:00');
    $this->artisan('telegram:notify');
    expect($this->user->fresh()->telegram_chat_id)->toBeNull();
});

test('preferences are saved and the dashboard button sends the open month', function () {
    fakeTelegram();
    connected($this->user, []);
    $this->actingAs($this->user);

    $this->put('/telegram', ['events' => ['weekly'], 'hour' => 7])->assertSessionHas('success');
    expect($this->user->fresh()->telegramSettings())->toMatchArray(['events' => ['weekly'], 'hour' => 7]);
    $this->put('/telegram', ['events' => ['ngawur'], 'hour' => 25])->assertSessionHasErrors(['events.0', 'hour']);

    $this->get('/dashboard')->assertSee('Kirim ke Telegram');
    $this->post('/telegram/report', ['month' => 11, 'year' => 2026])->assertSessionHas('success');
    Http::assertSent(fn (Request $request) => $request->hasFile('document', filename: 'laporan-dompetku-2026-11.pdf'));
    expect(sentTexts()[0])->toContain('November 2026');

    $this->delete('/telegram');
    $this->post('/telegram/report', ['month' => 11, 'year' => 2026])->assertSessionHas('error');
});

test('the token never reaches the log when telegram is unreachable', function () {
    Http::fake(fn () => throw new Exception('gagal ke https://api.telegram.org/botTOKEN/sendMessage'));
    Log::shouldReceive('warning')->once()->with(Mockery::on(fn ($message) => ! str_contains($message, 'TOKEN')));

    expect(app(App\Services\Telegram\TelegramClient::class)->sendMessage('55', 'x'))->toBeFalse();
});

test('the site works without a bot', function () {
    config(['services.telegram.token' => null]);

    $this->actingAs($this->user)->get('/dashboard')->assertOk()->assertDontSee('Telegram');
    $this->get('/profile')->assertOk()->assertSee('belum diaktifkan');
    $this->post('/telegram/connect')->assertNotFound();
    $this->artisan('telegram:notify')->assertSuccessful();
});
