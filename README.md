<div align="center">

<img src="public/favicon.svg" width="72" alt="Logo Dompetku">

# Dompetku

**Aplikasi manajemen keuangan pribadi yang modern dan manusiawi.**<br>
*Biar uangmu tahu jalan pulang. 🌿*

<img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12">
<img src="https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2">
<img src="https://img.shields.io/badge/TailwindCSS-3-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 3">
<img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">

### [Buka Dompetku →](https://web-production-d7f8e3d6.up.railway.app)

Klik **Coba demo** (atau **Try the demo**) untuk mencobanya dengan data contoh, tanpa daftar.<br>
Halaman pertama bisa agak lama terbuka kalau servernya sedang tidur.

</div>

![Dashboard Dompetku berisi ringkasan bulanan, grafik, dan transaksi terbaru](docs/screenshots/dashboard.png)

| Mode gelap | Kelola dompet |
|---|---|
| ![Dashboard dalam mode gelap](docs/screenshots/dashboard-gelap.png) | ![Halaman dompet dengan saldo tiap dompet dan limit anggaran](docs/screenshots/dompet.png) |

---

## ✨ Fitur

**Mencatat uang**
- 📝 Catat pemasukan, pengeluaran, dan transfer antar dompet
- 💳 Pisahkan uang di beberapa dompet, misalnya Tunai, BCA, dan GoPay, lengkap dengan saldo awalnya
- ⚠️ Peringatan sebelum menyimpan transaksi yang bikin saldo dompet minus
- 🏷️ Buat kategori sendiri lengkap dengan warnanya
- 🔎 Cari dan saring transaksi, lalu impor atau ekspor lewat CSV

**Memantau uang**
- 📊 Dashboard bulanan dengan saldo, arus kas, dan rincian per kategori
- 💰 Limit anggaran bulanan dengan progress bar
- 📄 Laporan PDF yang bisa diunduh atau dibagikan
- 💬 Catat pemasukan dan pengeluaran lewat chat Telegram, misalnya `kemarin bensin 50rb gopay`
- ✈️ Bot Telegram untuk peringatan anggaran, pengingat mencatat, serta laporan mingguan dan bulanan

**Kenyamanan**
- 🧪 Akun demo pribadi untuk tiap pengunjung, terhapus otomatis setelah 24 jam
- 🔐 Masuk dengan email atau akun Google
- 🌐 Bahasa Indonesia dan Inggris
- 🌙 Mode terang dan gelap, nyaman di laptop maupun HP

---

## 🛠️ Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Tampilan | Blade, Tailwind CSS 3, Alpine.js, Chart.js |
| Database | MySQL |
| Login | Laravel Breeze, Google OAuth (Socialite) |
| Laporan dan notifikasi | DomPDF, Telegram Bot API |
| Test | Pest |
| Build dan hosting | Vite 7, Railway |

---

## 🔒 Keamanan

- Setiap user hanya bisa membuka dan mengubah datanya sendiri
- Percobaan login, pendaftaran, dan akun demo dibatasi per pengunjung
- Akun Google hanya dihubungkan kalau emailnya sudah diverifikasi Google
- Tautan Telegram hanya bisa dipakai sekali dan kedaluwarsa dalam 15 menit
- Pengaturan akun demo dikunci
- Header keamanan mencegah web lain menampilkan Dompetku di dalam halamannya

---

## 🚀 Menjalankan di Laptop

**Yang dibutuhkan:** PHP 8.2 ke atas, Composer, Node.js 20.19 ke atas (atau 22.12 ke atas), dan MySQL atau MariaDB.

1. Ambil kodenya dan pasang paketnya:

   ```bash
   git clone https://github.com/shrlyza22/Dompetku.git
   cd Dompetku
   composer install
   npm install
   ```

2. Siapkan file `.env`:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat database kosong, misalnya `dompetku`, lalu isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

4. Siapkan tabel dan tampilan, lalu jalankan:

   ```bash
   php artisan migrate
   php artisan storage:link
   npm run build
   php artisan serve
   ```

Buka `http://localhost:8000`, lalu pilih **Coba demo** untuk langsung melihat aplikasinya berisi data.

### Menjalankan test

```bash
php artisan test
```

Test memakai database SQLite sementara di memori, jadi data di MySQL tidak tersentuh. Ekstensi PHP `pdo_sqlite` harus aktif.

---

## ⚙️ Pengaturan Opsional

<details>
<summary><b>Login dengan Google</b></summary>

<br>

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials) dan buat **OAuth client ID** bertipe **Web application**
2. Di **Authorized redirect URIs**, tambahkan `http://localhost:8000/auth/google/callback`. Alamatnya harus sama persis dengan yang kamu buka, termasuk port-nya
3. Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`
4. Supaya semua orang bisa login, ubah status aplikasi menjadi **In production** di halaman [Audience](https://console.cloud.google.com/auth/audience)

Kalau muncul `cURL error 60` di Windows, isi `CA_BUNDLE` dengan lokasi file `ca-bundle.crt`.

</details>

<details>
<summary><b>Bot Telegram</b></summary>

<br>

1. Buat bot lewat [@BotFather](https://t.me/BotFather), lalu isi `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_BOT_USERNAME` di `.env`
2. Jalankan dua perintah ini di terminal terpisah:

   ```bash
   php artisan telegram:listen   # menerima pesan bot
   php artisan schedule:work     # mengirim notifikasi terjadwal
   ```

3. Tiap user menghubungkan akunnya dan memilih notifikasi di halaman **Profil**
4. Setelah terhubung, transaksi bisa dicatat dengan mengirim pesan ke bot, satu baris satu transaksi:

   | Pesan | Hasil |
   |---|---|
   | `kopi 20rb` | Pengeluaran Rp 20.000 hari ini |
   | `kemarin bensin 50rb gopay` | Pengeluaran Rp 50.000 kemarin dari dompet GoPay |
   | `tgl 5 bayar listrik 350.000` | Pengeluaran Rp 350.000 pada tanggal 5 terakhir |
   | `+ jual baju 150rb` | Pemasukan Rp 150.000 hari ini |

   Kirim `/batal` untuk membatalkan catatan terakhir dan `/laporan` untuk laporan bulan ini.

Satu bot hanya bisa terhubung ke satu tempat. Kalau botnya sudah dipakai web online, `telegram:listen` akan ditolak. Pakai bot lain untuk laptop.

</details>

<details>
<summary><b>Email untuk lupa password</b></summary>

<br>

Selama `MAIL_MAILER=log`, email tidak terkirim dan **Lupa password** disembunyikan. Isi pengaturan `MAIL_*` dengan layanan SMTP untuk mengaktifkannya.

</details>

---

## ☁️ Deploy ke Railway

1. Pasang [Railway CLI](https://docs.railway.com/cli), lalu buat project dengan database MySQL dan service `web`:

   ```bash
   railway login
   railway init --name dompetku
   railway add --database mysql
   railway add --service web
   railway domain --service web
   ```

2. Buat kunci baru dengan `php artisan key:generate --show`, lalu isi variabel service `web` di dashboard Railway:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:isi-dengan-kuncimu
   APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
   LOG_CHANNEL=stderr
   SESSION_SECURE_COOKIE=true

   DB_CONNECTION=mysql
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_DATABASE=${{MySQL.MYSQLDATABASE}}
   DB_USERNAME=${{MySQL.MYSQLUSER}}
   DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
   ```

   Tambahkan juga variabel Google dan Telegram kalau dipakai. Untuk Telegram, `TELEGRAM_WEBHOOK_SECRET` wajib diisi teks acak berisi huruf dan angka.

3. Upload kodenya. Migrasi database berjalan otomatis:

   ```bash
   railway up --service web
   ```

4. Daftarkan `https://alamat-webmu/auth/google/callback` di Google Cloud Console, lalu sambungkan bot Telegram:

   ```bash
   railway run --service web -- php artisan telegram:webhook
   ```

**Yang belum berjalan di web online saat ini:** notifikasi Telegram terjadwal, karena scheduler Laravel belum dipasang. Foto profil yang diunggah juga bisa hilang saat deploy ulang, karena belum ada penyimpanan permanen untuk file.

---

## 📁 Struktur Project

```
Dompetku/
├── app/
│   ├── Console/Commands/     # Perintah bot Telegram
│   ├── Http/Controllers/     # Halaman dan form
│   ├── Http/Middleware/      # Bahasa, akun demo, dan keamanan
│   ├── Models/               # User, Transaction, Wallet, Category
│   └── Services/             # Laporan, PDF, impor CSV, akun demo, Telegram
├── database/migrations/      # Skema database
├── docs/screenshots/         # Gambar untuk README ini
├── lang/                     # Terjemahan Indonesia dan Inggris
├── resources/views/          # Tampilan (Blade)
├── routes/                   # Alamat halaman dan jadwal
└── tests/                    # Test otomatis (Pest)
```

---

## 🤝 Kontribusi

Pull request sangat disambut! Untuk perubahan besar, buka issue terlebih dahulu.
