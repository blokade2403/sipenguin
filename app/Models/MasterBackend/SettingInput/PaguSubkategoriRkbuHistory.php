<?php

namespace App\Models\MasterBackend\SettingInput;

use App\Models\MasterBackend\UserProfil\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PaguSubkategoriRkbuHistory extends Model
{
    use HasUuids;

    protected $table = 'pagu_subkategori_rkbu_histories';

    protected $fillable = [
        'pagu_subkategori_rkbu_id', 'tahun_anggaran_id', 'sub_kategori_rkbu_id',
        'jenis_sumber_dana', 'aksi', 'pagu_sebelum', 'pagu_sesudah', 'fase',
        'alasan', 'diubah_oleh',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
