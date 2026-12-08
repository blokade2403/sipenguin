<?php

namespace App\Exports;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UsulanBelanjaExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private Request $request, private bool $rekap = false) {}

    public function query(): Builder
    {
        $hasPaymentTransactions = Schema::hasTable('master_spj_payment_transactions');
        $legacyPaidStatus = "(LOWER(TRIM(COALESCE(master.status_pembayaran, ''))) IN ('selesai', 'sudah di bayar', 'sudah dibayar') OR LOWER(TRIM(COALESCE(spj.status_spj, ''))) IN ('sudah di bayar', 'sudah dibayar'))";
        $assignedVolumes = DB::table('spj_details as assigned_detail')
            ->select('assigned_detail.usulan_belanja_item_id')
            ->selectRaw('SUM(assigned_detail.volume) as assigned_volume')
            ->groupBy('assigned_detail.usulan_belanja_item_id');
        $spjTotals = DB::table('spj_details as total_detail')
            ->join('usulan_belanja_items as total_item', 'total_item.id', '=', 'total_detail.usulan_belanja_item_id')
            ->select('total_detail.spj_id')
            ->selectRaw('SUM(total_item.harga_satuan * total_detail.volume * (1 + COALESCE(total_item.ppn, 0) / 100)) as total_amount')
            ->groupBy('total_detail.spj_id');
        $paymentTotals = $hasPaymentTransactions
            ? DB::table('master_spj_payment_transactions')
                ->select('master_spj_id')
                ->selectRaw('SUM(amount) as total_amount')
                ->groupBy('master_spj_id')
            : null;
        $paidAmountExpression = $hasPaymentTransactions
            ? "COALESCE(payment_totals.total_amount, CASE WHEN {$legacyPaidStatus} THEN COALESCE(master.pembayaran, 0) ELSE 0 END, 0)"
            : "CASE WHEN {$legacyPaidStatus} THEN COALESCE(master.pembayaran, 0) ELSE 0 END";
        $user = $this->request->user();
        $isAdministrator = $user->roles()
            ->where('nama_role', 'Administrator')
            ->exists();

        $query = DB::table('usulan_belanja_items as item_usulan')
            ->join('usulan_belanjas as usulan', 'usulan.id', '=', 'item_usulan.usulan_belanja_id')
            ->leftJoin('rkbus as rkbu', 'rkbu.id', '=', 'item_usulan.rkbu_id')
            ->leftJoin('sub_kategori_rkbus as subkategori', 'subkategori.id_sub_kategori_rkbu', '=', 'usulan.sub_kategori_rkbu_id')
            ->leftJoin('units as unit', 'unit.id', '=', 'usulan.unit_id')
            ->leftJoin('tahun_anggarans as tahun', 'tahun.id', '=', 'usulan.tahun_anggaran_id')
            ->leftJoin('workflow_instances as instance', 'instance.id', '=', 'usulan.workflow_instance_id')
            ->leftJoin('spj_details as split', 'split.usulan_belanja_item_id', '=', 'item_usulan.id')
            ->leftJoin('spjs as spj', 'spj.id', '=', 'split.spj_id')
            ->leftJoin('master_spjs as master', 'master.spj_id', '=', 'spj.id')
            ->leftJoin('workflow_steps as spj_step', 'spj_step.id', '=', 'spj.pengadaan_workflow_step_id')
            ->leftJoin('positions as spj_position', 'spj_position.id', '=', 'spj_step.position_id')
            ->leftJoin('roles as spj_role', 'spj_role.id', '=', 'spj_step.role_id')
            ->leftJoin('validator_roles as spj_validator', 'spj_validator.id', '=', 'spj_step.validator_role_id')
            ->leftJoinSub($spjTotals, 'spj_totals', fn ($join) => $join->on('spj_totals.spj_id', '=', 'spj.id'))
            ->leftJoinSub($assignedVolumes, 'assigned_volumes', fn ($join) => $join->on('assigned_volumes.usulan_belanja_item_id', '=', 'item_usulan.id'))
            ->when($paymentTotals, fn ($query) => $query->leftJoinSub($paymentTotals, 'payment_totals', fn ($join) => $join->on('payment_totals.master_spj_id', '=', 'master.id')))
            ->leftJoin('rkbu_detail_barjass as barjas', function ($join) {
                $join->on('barjas.id', '=', 'item_usulan.detail_id')->where('item_usulan.detail_type', '=', 'barjas');
            })
            ->leftJoin('rkbu_detail_persediaans as persediaan', function ($join) {
                $join->on('persediaan.id', '=', 'item_usulan.detail_id')->where('item_usulan.detail_type', '=', 'persediaan');
            })
            ->leftJoin('rkbu_detail_modals as modal', function ($join) {
                $join->on('modal.id', '=', 'item_usulan.detail_id')->where('item_usulan.detail_type', '=', 'modal');
            })
            ->leftJoin('rkbu_detail_modal_alkes as alkes', function ($join) {
                $join->on('alkes.id', '=', 'item_usulan.detail_id')->where('item_usulan.detail_type', '=', 'modal_alkes');
            })
            ->leftJoin('rkbu_detail_pegawais as pegawai', function ($join) {
                $join->on('pegawai.id', '=', 'item_usulan.detail_id')->where('item_usulan.detail_type', '=', 'pegawai');
            });

        if (! $this->rekap && ! $isAdministrator) {
            $query->where('usulan.user_id', $user->id);
        }

        $query->where('usulan.tahun_anggaran_id', session('tahun_anggaran_id'));

        if ($this->rekap) {
            $query->whereNotNull('usulan.workflow_instance_id');
            if ($this->request->filled('pengusul_id')) {
                $query->where('usulan.user_id', $this->request->input('pengusul_id'));
            }
        }

        if ($this->request->filled('jenis_kategori_rkbu_id')) {
            $query->where('usulan.jenis_kategori_rkbu_id', $this->request->input('jenis_kategori_rkbu_id'));
        }

        if ($this->request->filled('sub_kategori_rkbu_id')) {
            $query->where('usulan.sub_kategori_rkbu_id', $this->request->input('sub_kategori_rkbu_id'));
        }

        $allowedStatuses = ['draft', 'proses', 'revision', 'approved', 'rejected'];
        if (in_array($this->request->input('status'), $allowedStatuses, true)) {
            $query->where('usulan.status_usulan', $this->request->input('status'));
        }

        $search = trim((string) $this->request->input('search', ''));
        if ($search !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $query->where(function (Builder $searchQuery) use ($like) {
                $searchQuery->where('usulan.no_usulan_belanja', 'like', $like)
                    ->orWhere('rkbu.nomor_rkbu', 'like', $like)
                    ->orWhere('usulan.nama_pengusul', 'like', $like)
                    ->orWhere('subkategori.nama_sub_kategori_rkbu', 'like', $like)
                    ->orWhere('barjas.nama_barang', 'like', $like)
                    ->orWhere('persediaan.nama_barang', 'like', $like)
                    ->orWhere('modal.nama_barang', 'like', $like)
                    ->orWhere('alkes.nama_barang', 'like', $like)
                    ->orWhere('pegawai.nama_pegawai', 'like', $like)
                    ->orWhere('pegawai.jabatan', 'like', $like);
            });
        }

        return $query->select([
            'usulan.no_usulan_belanja',
            'usulan.created_at as tanggal_usulan',
            'usulan.nama_pengusul',
            'unit.nama_unit',
            'tahun.nama_tahun_anggaran',
            'subkategori.kode_sub_kategori_rkbu',
            'subkategori.nama_sub_kategori_rkbu',
            'rkbu.nomor_rkbu',
            'item_usulan.detail_type',
            'item_usulan.harga_satuan',
            'item_usulan.volume',
            'item_usulan.ppn',
            'usulan.status_usulan',
            'instance.status as workflow_status',
        ])
            ->selectRaw("COALESCE(barjas.nama_barang, persediaan.nama_barang, modal.nama_barang, alkes.nama_barang, pegawai.nama_pegawai, pegawai.jabatan, '-') as nama_item")
            ->selectRaw("COALESCE(NULLIF(item_usulan.spesifikasi, ''), barjas.spesifikasi, persediaan.spesifikasi, modal.spesifikasi, alkes.spesifikasi, CONCAT_WS(' - ', pegawai.jabatan, pegawai.pendidikan), '-') as spesifikasi")
            ->selectRaw('COALESCE(barjas.volume_1, modal.volume_1, alkes.volume_1, 0) as volume_1')
            ->selectRaw("COALESCE(barjas.satuan_1, persediaan.satuan_1, modal.satuan_1, alkes.satuan_1, CASE WHEN item_usulan.detail_type = 'pegawai' THEN 'Bulan' END, '-') as satuan_1")
            ->selectRaw('COALESCE(barjas.volume_2, modal.volume_2, alkes.volume_2, 0) as volume_2')
            ->selectRaw("COALESCE(barjas.satuan_2, modal.satuan_2, alkes.satuan_2, '-') as satuan_2")
            ->selectRaw('COALESCE(barjas.penempatan, persediaan.penempatan, modal.penempatan, alkes.penempatan, \'-\') as penempatan')
            ->selectRaw('COALESCE(barjas.status_komponen, persediaan.status_komponen, modal.status_komponen, alkes.status_komponen, pegawai.status_komponen, \'-\') as status_komponen')
            ->selectRaw('COALESCE(split.volume, 0) as volume_split')
            ->selectRaw('GREATEST(COALESCE(item_usulan.volume, 0) - COALESCE(assigned_volumes.assigned_volume, 0), 0) as volume_belum_dialokasikan')
            ->selectRaw('COALESCE(item_usulan.harga_satuan, 0) * COALESCE(split.volume, 0) * (1 + COALESCE(item_usulan.ppn, 0) / 100) as nominal_split')
            ->selectRaw("CASE WHEN COALESCE(spj_totals.total_amount, 0) > 0 AND split.id IS NOT NULL THEN ({$paidAmountExpression}) * (COALESCE(item_usulan.harga_satuan, 0) * COALESCE(split.volume, 0) * (1 + COALESCE(item_usulan.ppn, 0) / 100)) / spj_totals.total_amount ELSE 0 END as nominal_dibayar_split")
            ->selectRaw('GREATEST((COALESCE(item_usulan.harga_satuan, 0) * COALESCE(split.volume, 0) * (1 + COALESCE(item_usulan.ppn, 0) / 100)) - (CASE WHEN COALESCE(spj_totals.total_amount, 0) > 0 AND split.id IS NOT NULL THEN (' . $paidAmountExpression . ') * (COALESCE(item_usulan.harga_satuan, 0) * COALESCE(split.volume, 0) * (1 + COALESCE(item_usulan.ppn, 0) / 100)) / spj_totals.total_amount ELSE 0 END), 0) as nominal_sisa_split')
            ->selectRaw("COALESCE(spj.no_usulan_belanja, '-') as nomor_spj_usulan")
            ->selectRaw("COALESCE(LPAD(CAST(spj.nomor_urut AS CHAR), 2, '0'), '-') as urutan_spj")
            ->selectRaw("COALESCE(NULLIF(spj.no_surat_pesanan, ''), NULLIF(master.no_surat_pesanan, ''), '-') as nomor_sp")
            ->selectRaw("CASE
                WHEN LOWER(TRIM(COALESCE(spj.pengadaan_step, ''))) = 'selesai'
                    OR LOWER(TRIM(COALESCE(spj.status_spj, ''))) IN ('sudah di bayar', 'sudah dibayar', 'paid')
                    OR LOWER(TRIM(COALESCE(master.status_pembayaran, ''))) IN ('selesai', 'sudah di bayar', 'sudah dibayar', 'paid')
                    THEN 'sudah_dibayarkan'
                WHEN LOWER(TRIM(COALESCE(spj.pengadaan_step, ''))) IN ('input_bast', 'input_tukar_faktur', 'input_penyerahan_spj_admin')
                    THEN spj.pengadaan_step
                WHEN spj.pengadaan_workflow_step_id IS NOT NULL
                    AND LOWER(TRIM(COALESCE(spj.pengadaan_step, ''))) NOT IN ('pembayaran', 'selesai')
                    THEN CONCAT('validasi_', LOWER(REPLACE(TRIM(COALESCE(
                        CASE WHEN spj_step.is_pptk_step = 1 THEN 'PPTK' END,
                        spj_role.nama_role,
                        spj_validator.nama_validator,
                        spj_position.level_jabatan,
                        'Workflow'
                    )), ' ', '_')))
                ELSE COALESCE(NULLIF(spj.pengadaan_step, ''), NULLIF(spj.status_spj, ''), 'Belum masuk SPJ')
            END as status_proses_spj")
            ->selectSub(
                Schema::hasTable('pengadaan_workflow_approvals')
                    ? DB::table('pengadaan_workflow_approvals as approval')
                        ->whereColumn('approval.spj_id', 'spj.id')
                        ->whereColumn('approval.workflow_step_id', 'spj.pengadaan_workflow_step_id')
                        ->orderByDesc('approval.acted_at')
                        ->select('approval.status')
                        ->limit(1)
                    : DB::query()->selectRaw('NULL'),
                'status_validasi_spj'
            )
            ->selectRaw("CASE
                WHEN LOWER(TRIM(COALESCE(spj_step.is_pptk_step, '0'))) IN ('1', 'true') THEN COALESCE(master.status_verifikasi_pptk, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%ppbj%' THEN COALESCE(master.status_verifikasi_ppbj, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%ppk keuangan%' THEN COALESCE(master.status_verifikasi_ppk_keuangan, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%ppk%' THEN COALESCE(master.status_verifikasi_ppk, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%verifikator%' THEN COALESCE(master.status_verifikasi_verifikator, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%direktur%' THEN COALESCE(master.status_verifikasi_direktur, 'Menunggu')
                WHEN LOWER(TRIM(COALESCE(spj_role.nama_role, spj_validator.nama_validator, spj_position.level_jabatan, ''))) LIKE '%pengurus barang%' THEN COALESCE(master.status_verifikasi_pengurus_barang, spj.status_verifikasi_pengurus_barang, 'Menunggu')
                ELSE NULL
            END as status_verifikasi_legacy_spj")
            ->selectRaw("COALESCE(NULLIF(master.status_pembayaran, ''), CASE WHEN LOWER(TRIM(COALESCE(spj.status_spj, ''))) IN ('sudah di bayar', 'sudah dibayar') THEN 'Selesai' ELSE 'Belum dibayar' END) as status_pembayaran")
            ->selectRaw($hasPaymentTransactions
                ? 'COALESCE(master.tanggal_pembayaran, DATE((SELECT MAX(payment_date.tanggal_pembayaran) FROM master_spj_payment_transactions as payment_date WHERE payment_date.master_spj_id = master.id))) as tanggal_pembayaran'
                : 'COALESCE(master.tanggal_pembayaran, NULL) as tanggal_pembayaran')
            ->selectSub(
                DB::table('workflow_steps as step')
                    ->leftJoin('positions as position', 'position.id', '=', 'step.position_id')
                    ->leftJoin('roles as role', 'role.id', '=', 'step.role_id')
                    ->whereColumn('step.id', 'instance.current_step_id')
                    ->selectRaw("COALESCE(position.level_jabatan, role.nama_role, '-')")
                    ->limit(1),
                'tahap_validasi'
            )
            ->orderBy('usulan.created_at')
            ->orderBy('usulan.no_usulan_belanja')
            ->orderBy('item_usulan.id')
            ->orderBy('spj.nomor_urut')
            ->orderBy('nama_item');
    }

    public function headings(): array
    {
        return [
            'Nomor Usulan',
            'Tanggal Usulan',
            'Nama Pengusul',
            'Unit',
            'Tahun Anggaran',
            'Kode Subkategori RKBU',
            'Nama Subkategori RKBU',
            'Nomor RKBU',
            'Jenis Item',
            'Nama Item',
            'Spesifikasi',
            'Volume 1',
            'Satuan 1',
            'Volume 2',
            'Satuan 2',
            'Volume Usulan',
            'Harga Satuan',
            'PPN (%)',
            'Nilai Item Usulan (sebelum PPN)',
            'Nilai PPN',
            'Total + PPN',
            'Penempatan',
            'Status Komponen',
            'Status Usulan',
            'Status Proses Validasi',
            'Tahap Validasi Saat Ini',
            'Nomor SPJ (per pembagian volume)',
            'Nomor SP (Surat Pesanan)',
            'Status Proses SPJ/Pengadaan',
            'Status Validasi SPJ',
            'Status Pembayaran SPJ',
            'Tanggal Pembayaran SPJ',
            'Volume pada SPJ (split)',
            'Nilai split (termasuk PPN)',
            'Alokasi dibayar per split (proporsional)',
            'Sisa nilai split',
            'Volume belum dialokasikan (per item)',
            'Nominal belum dialokasikan (per item)',
        ];
    }

    public function map($row): array
    {
        $total = (float) $row->harga_satuan * (float) $row->volume;
        $tax = $total * (float) $row->ppn / 100;
        $statusStepLabels = [
            'input_pesanan' => 'Input Surat Pesanan',
            'upload_foto' => 'Menunggu Barang Datang',
            'validasi_barang' => 'Validasi Pengurus Barang',
            'validasi_pengurus_barang' => 'Validasi Pengurus Barang',
            'input_bast' => 'Input BAST',
            'input_tukar_faktur' => 'Tukar Faktur',
            'input_penyerahan_spj_admin' => 'Penyerahan Dokumen SPJ',
            'workflow' => 'Validasi Workflow',
            'sudah_dibayarkan' => 'Sudah Dibayarkan',
            'validasi_ppk' => 'Validasi PPK',
            'validasi_ppbj' => 'Validasi PPBJ',
            'validasi_pptk' => 'Validasi PPTK',
            'validasi_verifikator' => 'Validasi Verifikator',
            'validasi_verifikator_pengadaan' => 'Validasi Verifikator Pengadaan',
            'validasi_ppk_keuangan' => 'Validasi PPK Keuangan',
            'validasi_direktur' => 'Validasi Direktur',
            'validasi_admin_pengadaan' => 'Validasi Admin Pengadaan',
            'validasi_bendahara' => 'Validasi Bendahara',
            'serah_terima_bendahara' => 'Serah Terima ke Bendahara',
            'verifikasi_bendahara' => 'Konfirmasi Bendahara',
            'pembayaran' => 'Proses Pembayaran',
            'selesai' => 'Selesai',
        ];
        $spjNumber = $row->nomor_spj_usulan !== '-'
            ? $row->nomor_spj_usulan . '-' . str_pad((string) $row->urutan_spj, 2, '0', STR_PAD_LEFT)
            : '-';
        $step = (string) $row->status_proses_spj;
        $stepLabel = $step === 'Belum masuk SPJ'
            ? $step
            : ($statusStepLabels[$step] ?? ucfirst(str_replace('_', ' ', $step)));
        $validationStatus = trim((string) ($row->status_validasi_spj ?? ''));
        if ($validationStatus === '') {
            $validationStatus = trim((string) ($row->status_verifikasi_legacy_spj ?? ''));
        }
        $validationStatus = $validationStatus === ''
            ? (str_starts_with($step, 'validasi_') && $step !== 'validasi_workflow' ? 'Menunggu' : '-')
            : ucfirst(str_replace('_', ' ', $validationStatus));
        $unallocatedAmount = (float) $row->harga_satuan * (float) $row->volume_belum_dialokasikan
            * (1 + (float) $row->ppn / 100);

        return [
            $row->no_usulan_belanja,
            $row->tanggal_usulan,
            $row->nama_pengusul,
            $row->nama_unit,
            $row->nama_tahun_anggaran,
            $row->kode_sub_kategori_rkbu,
            $row->nama_sub_kategori_rkbu,
            $row->nomor_rkbu,
            ucfirst(str_replace('_', ' ', $row->detail_type)),
            $row->nama_item,
            $row->spesifikasi,
            $row->volume_1,
            $row->satuan_1,
            $row->volume_2,
            $row->satuan_2,
            (float) $row->volume,
            (float) $row->harga_satuan,
            (float) $row->ppn,
            $total,
            $tax,
            $total + $tax,
            $row->penempatan,
            $row->status_komponen,
            ucfirst((string) $row->status_usulan),
            ucfirst((string) ($row->workflow_status ?: $row->status_usulan)),
            $row->tahap_validasi ?: '-',
            $spjNumber,
            $row->nomor_sp ?: '-',
            $stepLabel,
            $validationStatus,
            $row->status_pembayaran ?: 'Belum dibayar',
            $row->tanggal_pembayaran ?: '-',
            (float) $row->volume_split,
            (float) $row->nominal_split,
            (float) $row->nominal_dibayar_split,
            (float) $row->nominal_sisa_split,
            (float) $row->volume_belum_dialokasikan,
            $unallocatedAmount,
        ];
    }
}
