<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegram_chat_id')->nullable()->unique();
            // Kode sekali pakai untuk menghubungkan akun, disimpan dalam bentuk hash
            $table->string('telegram_link_token', 64)->nullable()->unique();
            $table->timestamp('telegram_link_expires_at')->nullable();
            // Pilihan user: events, hour, locale
            $table->json('telegram_settings')->nullable();
            // Notifikasi terakhir yang terkirim, supaya tidak dobel
            $table->json('telegram_sent')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_chat_id']);
            $table->dropUnique(['telegram_link_token']);
            $table->dropColumn(['telegram_chat_id', 'telegram_link_token', 'telegram_link_expires_at', 'telegram_settings', 'telegram_sent']);
        });
    }
};
