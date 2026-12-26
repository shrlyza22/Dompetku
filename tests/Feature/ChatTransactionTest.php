<?php

use App\Models\Category;
use App\Models\User;
use App\Services\Telegram\ChatRecorder;
use App\Services\Telegram\ChatTransactionParser;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'app.locale' => 'id',
        'services.telegram' => ['token' => 'TOKEN', 'username' => 'dompetku_bot', 'webhook_secret' => 'rahasia'],
    ]);
    app()->setLocale('id');
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    $this->travelTo('2026-12-25 10:00:00'); // Jumat

    $this->user = User::factory()->create();
    $this->user->forceFill(['telegram_chat_id' => '55', 'telegram_settings' => ['events' => ['budget', 'transaction'], 'hour' => 19, 'locale' => 'id']])->save();
    Category::seedDefaultsForUser($this->user->id);
    $this->bca = $this->user->wallets()->create(['name' => 'BCA']);
    $this->gopay = $this->user->wallets()->create(['name' => 'GoPay']);

    $this->updateId = 100;
    $this->chat = function (string $text, ?int $updateId = null) {
        $before = Http::recorded()->count();
        $this->postJson('/telegram/webhook', ['update_id' => $updateId ?? $this->updateId++, 'message' => [
            'text' => $text, 'chat' => ['id' => 55, 'type' => 'private'], 'from' => ['language_code' => 'id'],
        ]], ['X-Telegram-Bot-Api-Secret-Token' => 'rahasia'])->assertNoContent();

        return Http::recorded()->slice($before)->map(fn ($pair) => $pair[0]['text'])->implode("\n---\n");
    };
});

test('pesan dibaca dengan benar', function (string $text, string $title, int|float $amount, string $type, string $date, ?string $wallet = null) {
    $data = (new ChatTransactionParser($this->user))->parse($text)['data'];

    expect([$data['title'], $data['amount'], $data['type'], $data['date']])->toEqual([$title, $amount, $type, $date])
        ->and($data['wallet_id'])->toBe($wallet ? $this->user->wallets()->firstWhere('name', $wallet)->id : null);
})->with([
    ['kopi 20rb', 'Kopi', 20000, 'expense', '2026-12-25'],
    ['20rb kopi', 'Kopi', 20000, 'expense', '2026-12-25'],
    ['Kopi susu 20 ribu', 'Kopi susu', 20000, 'expense', '2026-12-25'],
    ['kopi 20.000', 'Kopi', 20000, 'expense', '2026-12-25'],
    ['kopi Rp 20.000,-', 'Kopi', 20000, 'expense', '2026-12-25'],
    ['parkir Rp 500', 'Parkir', 500, 'expense', '2026-12-25'],
    ['beli 2 kopi 40k', 'Beli 2 kopi', 40000, 'expense', '2026-12-25'],
    ['kopi 2 40000', 'Kopi 2', 40000, 'expense', '2026-12-25'],
    ['laptop 7,5jt', 'Laptop', 7500000, 'expense', '2026-12-25'],
    ['motor 1.250 rb', 'Motor', 1250000, 'expense', '2026-12-25'],
    ['kemarin bensin 50rb gopay', 'Bensin', 50000, 'expense', '2026-12-24', 'GoPay'],
    ['bensin 50rb pakai GoPay kemarin', 'Bensin', 50000, 'expense', '2026-12-24', 'GoPay'],
    ['gopay 15rb', 'GoPay', 15000, 'expense', '2026-12-25', 'GoPay'],
    ['kemarin lusa makan 30rb', 'Makan', 30000, 'expense', '2026-12-23'],
    ['3 hari lalu makan 30rb', 'Makan', 30000, 'expense', '2026-12-22'],
    ['senin makan 30rb', 'Makan', 30000, 'expense', '2026-12-21'],
    ['jumat makan 30rb', 'Makan', 30000, 'expense', '2026-12-25'],
    ['jumat lalu makan 30rb', 'Makan', 30000, 'expense', '2026-12-18'],
    ['belanja mingguan 200rb', 'Belanja mingguan', 200000, 'expense', '2026-12-25'],
    ['belanja minggu ini 200rb', 'Belanja minggu ini', 200000, 'expense', '2026-12-25'],
    ['tgl 5 listrik 350.000', 'Listrik', 350000, 'expense', '2026-12-05'],
    ['tgl 28 listrik 350.000', 'Listrik', 350000, 'expense', '2026-11-28'],
    ['tgl 31 listrik 350.000', 'Listrik', 350000, 'expense', '2026-10-31'],
    ['5/12 listrik 350rb', 'Listrik', 350000, 'expense', '2026-12-05'],
    ['28/12 listrik 350rb', 'Listrik', 350000, 'expense', '2025-12-28'],
    ['5 desember 2025 listrik 350rb', 'Listrik', 350000, 'expense', '2025-12-05'],
    ['12 nov listrik 350rb', 'Listrik', 350000, 'expense', '2026-11-12'],
    ['beras 1/2 kg 8rb', 'Beras 1/2 kg', 8000, 'expense', '2026-12-25'],
    ['+ jual baju 150rb', 'Jual baju', 150000, 'income', '2026-12-25'],
    ['jual baju +150rb bca', 'Jual baju', 150000, 'income', '2026-12-25', 'BCA'],
    ['gaji 5jt bca', 'Gaji', 5000000, 'income', '2026-12-25', 'BCA'],
    ['bayar gaji tukang 500rb', 'Bayar gaji tukang', 500000, 'expense', '2026-12-25'],
    ['pemasukan jual kue 75rb', 'Jual kue', 75000, 'income', '2026-12-25'],
    ['tf ibu 500rb dari bca', 'Tf ibu', 500000, 'expense', '2026-12-25', 'BCA'],
    ['yesterday lunch 35k', 'Lunch', 35000, 'expense', '2026-12-24'],
]);

test('pesan yang meragukan ditolak dengan alasan', function (string $text, string $reason) {
    expect((new ChatTransactionParser($this->user))->parse($text))->not->toHaveKey('data')
        ->and((new ChatTransactionParser($this->user))->parse($text)['error'])->toContain($reason);
})->with([
    ['pulsa 50', 'Tulis 50rb / Rp 50'],
    ['20rb', 'untuk apa'],
    ['kopi 20rb bensin 50rb', 'lebih dari satu jumlah'],
    ['31/2 kopi 20rb', 'tanggalnya tidak valid'],
    ['1/1/2030 kopi 20rb', 'belum lewat'],
    ['kopi 0rb', 'tidak valid'],
    ['kopi 99999999999999 jt', 'tidak valid'],
    ['tgl 5 kopi', 'belum ada'],
    ['top up gopay 100rb', 'lewat web'],
    ['transfer bca ke gopay 100rb', 'lewat web'],
]);

test('pesan ke bot tersimpan, dibalas sekali, dan bisa dibatalkan', function () {
    $reply = ($this->chat)("kemarin kopi <b> 20rb gopay\n+ jual baju 150rb bca");

    expect($reply)->toContain('Tercatat')->toContain('Kopi &lt;b&gt;: -Rp 20.000')->toContain('Kamis, 24 Des 2026 · Makanan &amp; Minuman · GoPay')
        ->toContain('Jual baju: +Rp 150.000')->toContain('Hari ini')->not->toContain('Transaksi baru tercatat');
    expect($this->user->transactions()->count())->toBe(2);

    // Yang dibatalkan hanya pesan terakhir
    ($this->chat)('parkir 5rb');
    expect(($this->chat)('/batal'))->toContain('Dibatalkan')->toContain('Parkir')->not->toContain('Kopi');
    expect(($this->chat)('/batal'))->toContain('Tidak ada catatan')
        ->and($this->user->transactions()->count())->toBe(2);
});

test('pesan yang dikirim ulang oleh Telegram tidak dicatat dua kali', function () {
    ($this->chat)('kopi 20rb', 7);
    expect(($this->chat)('kopi 20rb', 7))->toBe('')
        ->and($this->user->transactions()->count())->toBe(1);
});

test('satu baris salah berarti tidak ada yang disimpan', function () {
    expect(($this->chat)("kopi 20rb\npulsa 50"))->toContain('Belum ada yang dicatat')->toContain('"pulsa 50"')->not->toContain('"kopi');
    expect($this->user->transactions()->count())->toBe(0);
    expect(($this->chat)(str_repeat("kopi 20rb\n", 21)))->toContain('Maksimal 20');
});

test('catatan lewat bot ikut memicu peringatan anggaran', function () {
    $this->user->update(['monthly_budget_limit' => 100000]);
    expect(($this->chat)('kopi 90rb'))->toContain('Tercatat')->toContain('mendekati limit');
});

test('kategori mengikuti judul yang sama sebelumnya', function () {
    $hobi = $this->user->categories()->create(['name' => 'Hobi', 'type' => 'expense', 'color' => '#112233']);
    $this->user->transactions()->create(['type' => 'expense', 'title' => 'KOPI', 'amount' => 1, 'date' => '2026-12-01', 'category_id' => $hobi->id]);

    expect(($this->chat)('kopi 20rb'))->toContain('Hobi');
});

test('dompet orang lain tidak pernah terpakai dan satu dompet dipilih otomatis', function () {
    User::factory()->create()->wallets()->create(['name' => 'Rahasia']);
    expect(($this->chat)('kopi 20rb rahasia'))->toContain('Kopi rahasia')->toContain('Tanpa Dompet')->toContain('tulis namanya juga');

    $this->gopay->delete();
    expect(($this->chat)('kopi 20rb'))->toContain('BCA');
});

test('batal tidak bisa menghapus transaksi orang lain', function () {
    $other = User::factory()->create()->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => 1, 'date' => '2026-12-01']);
    $this->user->forceFill(['telegram_sent' => ['recorded' => [$other->id]]])->save();

    app(ChatRecorder::class)->undo($this->user);
    expect($other->fresh()->trashed())->toBeFalse();
});

test('obrolan biasa dan akun yang belum terhubung tidak mencatat apa pun', function () {
    expect(($this->chat)('halo'))->toContain('/batal')->toContain('kopi 20rb');

    $this->user->disconnectTelegram();
    expect(($this->chat)('kopi 20rb'))->toContain('Hubungkan akunmu dulu')
        ->and($this->user->transactions()->count())->toBe(0);
});

test('chat memberi tahu kalau saldo dompet jadi minus', function () {
    $this->bca->update(['opening_balance' => 50000]);

    expect(($this->chat)('kopi 20rb bca'))->not->toContain('minus');
    expect(($this->chat)('kopi 40rb bca'))->toContain('Tercatat', 'Saldo BCA sekarang minus Rp 10.000.', '/batal');
});

test('batal memberi tahu kalau saldo jadi minus setelah pemasukan dihapus', function () {
    ($this->chat)('kopi 20rb bca');
    ($this->chat)('+ jual buku 50rb bca');

    expect(($this->chat)('/batal'))->toContain('Dibatalkan', 'Saldo BCA sekarang minus Rp 20.000.');
});
