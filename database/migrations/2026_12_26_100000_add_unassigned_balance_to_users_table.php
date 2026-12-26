<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Saldo awal dari dompet yang sudah dihapus, supaya total uang user tidak ikut berubah
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('unassigned_balance', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('unassigned_balance');
        });
    }
};
