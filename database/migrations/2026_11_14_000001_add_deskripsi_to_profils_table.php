<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('profils', 'deskripsi')) {
            Schema::table('profils', function (Blueprint $table): void {
                $table->text('deskripsi')->nullable()->after('jabatan_atau_keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('profils', 'deskripsi')) {
            Schema::table('profils', function (Blueprint $table): void {
                $table->dropColumn('deskripsi');
            });
        }
    }
};
