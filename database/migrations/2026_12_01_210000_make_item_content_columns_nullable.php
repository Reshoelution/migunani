<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Item boleh dibuat hanya dengan kategori dulu. Isi item diisi admin
     * lewat halaman edit, jadi kolom isi harus boleh kosong sementara.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('teks_jepang')->nullable()->change();
            $table->string('cara_baca')->nullable()->change();
            $table->string('arti_id')->nullable()->change();
            $table->string('arti_en')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('teks_jepang')->nullable(false)->change();
            $table->string('cara_baca')->nullable(false)->change();
            $table->string('arti_id')->nullable(false)->change();
            $table->string('arti_en')->nullable(false)->change();
        });
    }
};
