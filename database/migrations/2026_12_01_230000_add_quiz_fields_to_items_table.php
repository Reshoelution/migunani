<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Item materi sekarang menjadi tempat membuat soal pilihan ganda.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('interaksi')->default('pilihan_ganda')->after('soal');
            $table->string('pilihan_a')->nullable()->after('interaksi');
            $table->string('pilihan_b')->nullable()->after('pilihan_a');
            $table->string('pilihan_c')->nullable()->after('pilihan_b');
            $table->string('pilihan_d')->nullable()->after('pilihan_c');
            $table->char('jawaban_benar', 1)->nullable()->after('pilihan_d');
            $table->text('pembahasan')->nullable()->after('jawaban_benar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn([
                'interaksi',
                'pilihan_a',
                'pilihan_b',
                'pilihan_c',
                'pilihan_d',
                'jawaban_benar',
                'pembahasan',
            ]);
        });
    }
};
