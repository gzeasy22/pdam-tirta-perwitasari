<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('galeri_profils')) {
            Schema::create('galeri_profils', function (Blueprint $table): void {
                $table->id();
                $table->string('kategori', 100);
                $table->string('foto');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri_profils');
    }
};
