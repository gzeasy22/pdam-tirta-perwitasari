<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profil extends Model
{
    use HasFactory;

    protected $table = 'profils';

    protected $fillable = [
        'kategori',
        'nama_atau_judul',
        'jabatan_atau_keterangan',
        'deskripsi',
        'foto',
    ];
}
