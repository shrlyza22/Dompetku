<?php

use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-06-21 10:00:00');
    $this->user = User::factory()->create(['monthly_budget_limit' => 1000000]);
    $this->actingAs($this->user)->withSession(['locale' => 'id']);
    $this->add = fn (array $data) => $this->user->transactions()->create($data + ['type' => 'expense', 'title' => 'Makan', 'date' => '2026-06-10']);
});

test('dashboard menyebut sisa anggaran bulan ini dan jatah per hari', function () {
    ($this->add)(['amount' => 500000]);

    // 21 sampai 30 Juni = 10 hari
    $this->get('/dashboard')->assertSee('Sisa anggaran Rp 500.000 sampai akhir bulan, sekitar Rp 50.000 per hari.');
});

test('dashboard memberi tahu saat anggaran terlewati', function () {
    ($this->add)(['amount' => 1250000]);

    $this->get('/dashboard')->assertSee('Anggaran bulan ini sudah lewat Rp 250.000.')->assertDontSee('Sisa anggaran');
});

test('bulan lain hanya menampilkan pengeluarannya', function () {
    ($this->add)(['amount' => 75000, 'date' => '2026-05-31']);

    $this->get('/dashboard?month=5&year=2026')->assertSee('Kamu mengeluarkan Rp 75.000 di Mei.')->assertDontSee('Sisa anggaran');
});

test('total harian menghitung seluruh hari walau transaksinya terpotong ke halaman berikutnya', function () {
    foreach (range(1, 25) as $i) {
        ($this->add)(['amount' => 1000, 'date' => '2026-06-20']);
    }
    ($this->add)(['type' => 'income', 'amount' => 7000, 'date' => '2026-06-20']);

    foreach ([1, 2] as $page) {
        $this->get("/transactions?page=$page")->assertSee('Kemarin')->assertSee('Keluar Rp 25.000')->assertSee('Masuk Rp 7.000');
    }
});

test('total harian mengikuti filter', function () {
    ($this->add)(['amount' => 1000, 'title' => 'Kopi']);
    ($this->add)(['amount' => 9000, 'title' => 'Nasi']);

    $this->get('/transactions?search=Kopi')->assertSee('Rabu, 10 Juni 2026')->assertSee('Keluar Rp 1.000')->assertDontSee('Rp 10.000');
});

test('ekspresi maskot mengikuti pemakaian anggaran', function (int $spent, string $mood) {
    if ($spent) {
        ($this->add)(['type' => 'income', 'amount' => 5000000]);
        ($this->add)(['amount' => $spent]);
    }

    $this->get('/dashboard')->assertOk()->assertViewHas('mood', $mood);
})->with([[0, 'tidur'], [799999, 'senang'], [800000, 'cemas'], [1000000, 'boncos']]);
