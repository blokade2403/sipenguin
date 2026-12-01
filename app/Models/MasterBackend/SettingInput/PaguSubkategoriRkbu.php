<?php

namespace App\Models\MasterBackend\SettingInput;

use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PaguSubkategoriRkbu extends Model
{
    use HasUuids;

    protected $table = 'pagu_subkategori_rkbus';
    protected $fillable = ['tahun_anggaran_id', 'sub_kategori_rkbu_id', 'jenis_sumber_dana', 'jumlah_pagu'];

    public function subKategoriRkbu()
    {
        return $this->belongsTo(SubKategoriRkbu::class, 'sub_kategori_rkbu_id', 'id_sub_kategori_rkbu');
    }
}
