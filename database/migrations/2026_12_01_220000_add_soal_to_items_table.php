<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom "soal" untuk isi item yang bebas dan panjang.
     * Data lama disalin dari teks_jepang supaya tidak terlihat kosong.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->text('soal')->nullable()->after('category_id');
        });

        DB::table('items')->update([
            'soal' => DB::raw('teks_jepang'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('soal');
        });
    }
};
