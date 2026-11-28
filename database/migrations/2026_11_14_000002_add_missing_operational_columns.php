<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'nik_karyawan')) {
                $table->string('nik_karyawan')->nullable();
            }
            if (! Schema::hasColumn('users', 'tempat_lahir')) {
                $table->string('tempat_lahir')->nullable();
            }
            if (! Schema::hasColumn('users', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable();
            }
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'cabang_id')) {
                $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
            }
            if (Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('super_admin')->change();
            }
        });

        // Akun administrator bawaan versi awal dipetakan ke role baru.
        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);

        Schema::table('pelanggans', function (Blueprint $table): void {
            if (! Schema::hasColumn('pelanggans', 'no_kk')) {
                $table->string('no_kk', 16)->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'foto_selfie_ktp')) {
                $table->string('foto_selfie_ktp')->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'cabang_id')) {
                $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
            }
            if (! Schema::hasColumn('pelanggans', 'sub_golongan')) {
                $table->string('sub_golongan')->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'ukuran_meter')) {
                $table->string('ukuran_meter')->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'no_meter')) {
                $table->string('no_meter')->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'merk_meter')) {
                $table->string('merk_meter')->nullable();
            }
            if (! Schema::hasColumn('pelanggans', 'order_id_pasang')) {
                $table->string('order_id_pasang')->nullable()->unique();
            }
            if (! Schema::hasColumn('pelanggans', 'snap_token_pasang')) {
                $table->string('snap_token_pasang')->nullable();
            }
        });

        Schema::table('pengaduans', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengaduans', 'cabang_id')) {
                $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
            }
            if (! Schema::hasColumn('pengaduans', 'jenis_pelapor')) {
                $table->string('jenis_pelapor')->nullable();
            }
            if (! Schema::hasColumn('pengaduans', 'kecamatan')) {
                $table->string('kecamatan')->nullable();
            }
            if (! Schema::hasColumn('pengaduans', 'link_map')) {
                $table->text('link_map')->nullable();
            }
            if (Schema::hasColumn('pengaduans', 'kategori')) {
                $table->string('kategori')->nullable()->change();
            }
        });

        Schema::table('tagihans', function (Blueprint $table): void {
            if (! Schema::hasColumn('tagihans', 'foto_meter')) {
                $table->string('foto_meter')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tagihans', function (Blueprint $table): void {
            if (Schema::hasColumn('tagihans', 'foto_meter')) {
                $table->dropColumn('foto_meter');
            }
        });

        Schema::table('pengaduans', function (Blueprint $table): void {
            foreach (['jenis_pelapor', 'kecamatan', 'link_map'] as $column) {
                if (Schema::hasColumn('pengaduans', $column)) {
                    $table->dropColumn($column);
                }
            }
            if (Schema::hasColumn('pengaduans', 'cabang_id')) {
                $table->dropConstrainedForeignId('cabang_id');
            }
        });

        Schema::table('pelanggans', function (Blueprint $table): void {
            $columns = ['no_kk', 'foto_selfie_ktp', 'cabang_id', 'sub_golongan', 'ukuran_meter', 'no_meter', 'merk_meter', 'order_id_pasang', 'snap_token_pasang'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('pelanggans', $column)) {
                    if ($column === 'cabang_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            foreach (['nik_karyawan', 'tempat_lahir', 'tanggal_lahir', 'username', 'cabang_id'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    if ($column === 'cabang_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};
