<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pagu_subkategori_rkbu_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('pagu_subkategori_rkbu_id')->nullable()->index();
            $table->uuid('tahun_anggaran_id')->index();
            $table->uuid('sub_kategori_rkbu_id')->index();
            $table->string('jenis_sumber_dana', 20);
            $table->string('aksi', 20);
            $table->decimal('pagu_sebelum', 18, 2)->nullable();
            $table->decimal('pagu_sesudah', 18, 2)->nullable();
            $table->string('fase', 100)->nullable();
            $table->text('alasan')->nullable();
            $table->uuid('diubah_oleh')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_subkategori_rkbu_histories');
    }
};
