<?php

namespace App\DataTables\Rkbu;

use App\Models\Rkbu\RkbuDetailPegawai;
use App\Support\Rkbu\RkbuListFilters;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RkbuPegawaiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('checkbox', function (RkbuDetailPegawai $row) {
                $status = $row->rkbu?->status;
                $canSubmit = (string) $row->rkbu?->created_by === (string) auth()->id()
                    && in_array($status, ['draft', 'revision', 'rejected'], true);
                $disabled = $canSubmit ? '' : 'disabled';

                return '<div class="form-check form-check-sm form-check-custom form-check-solid">'
                    . '<input class="form-check-input pegawai-row-checkbox" type="checkbox" value="' . e($row->id) . '" ' . $disabled . '></div>';
            })
            ->addColumn('detail_pegawai', function (RkbuDetailPegawai $row) {
                $rkbu = $row->rkbu;
                $subcategory = $rkbu?->subKategoriRkbu;
                return '<div class="d-flex flex-column gap-2">'
                    . '<div class="d-flex flex-wrap gap-1 align-items-center">'
                    . '<span class="badge badge-light-primary">' . e($rkbu?->sumberDana?->nama_sumber_dana ?? 'Sumber dana belum diatur') . '</span>'
                    . '<span class="badge badge-light-info">' . e(ucfirst($rkbu?->status ?? 'draft')) . '</span>'
                    . ($subcategory ? '<span class="badge badge-light-success">' . e($subcategory->kode_sub_kategori_rkbu ?? '') . '</span>' : '')
                    . '</div><div class="d-flex align-items-center gap-3">'
                    . '<span class="symbol symbol-40px symbol-circle bg-light-primary text-primary fw-bold">'
                    . e(mb_substr($row->nama_pegawai ?: 'P', 0, 1)) . '</span>'
                    . '<div><div class="fw-semibold fs-5 text-primary">' . e($row->nama_pegawai ?: '-') . '</div>'
                    . '<div class="text-muted">' . e(trim(($row->tempat_lahir ?: '') . ($row->tanggal_lahir ? ', ' . \Carbon\Carbon::parse($row->tanggal_lahir)->format('d-m-Y') : '')) ?: '-') . '</div></div>'
                    . '</div></div>';
            })
            ->addColumn('profil_pegawai', fn (RkbuDetailPegawai $row) =>
                '<div>Jabatan: ' . e($row->jabatan ?: '-') . '</div><div>Pendidikan: ' . e($row->pendidikan ?: '-') . '</div>'
                . '<div class="text-muted">Nomor Kontrak: ' . e($row->nomor_kontrak ?: '0') . '</div>'
                . '<div class="text-muted">Tmt Pegawai: ' . e($row->tmt_pegawai ?: '0') . '</div>')
            ->addColumn('detail_anggaran', fn (RkbuDetailPegawai $row) =>
                '<div>Gaji Pokok Rp. ' . number_format((float) ($row->gaji_pokok ?? 0), 0, ',', '.') . ' x ' . e($row->koefisien_gaji ?? 0) . ' bulan</div>'
                . '<div>Remunerasi Rp. ' . number_format((float) ($row->remunerasi ?? 0), 0, ',', '.') . ' x ' . e($row->koefisien_remunerasi ?? $row->jumlah_volume ?? 0) . ' bulan</div>'
                . '<div class="fw-bold">Total: Rp. ' . number_format((float) $row->total_anggaran, 0, ',', '.') . '</div>')
            ->addColumn('pengusul', fn (RkbuDetailPegawai $row) =>
                '<div>User: ' . e($row->rkbu?->creator?->nama ?? '-') . '</div><div>Unit: ' . e($row->rkbu?->unit?->nama_unit ?? '-') . '</div>')
            ->addColumn('detail_kegiatan', fn (RkbuDetailPegawai $row) =>
                '<div>Sisa Volume: ' . e($row->sisa_vol_rkbu ?? '0') . '</div><div>Sisa Anggaran: Rp. '
                . number_format((float) ($row->sisa_anggaran_rkbu ?? 0), 0, ',', '.') . '</div>'
                . '<div class="mt-2">' . e(trim(($row->rkbu?->rekeningBelanja?->kode_rekening_belanja ?? '') . '. ' . ($row->rkbu?->rekeningBelanja?->nama_rekening_belanja ?? ''), ' .')) . '</div>')
            ->addColumn('action', function (RkbuDetailPegawai $row) {
                $actions = '<div class="d-flex justify-content-end flex-shrink-0">'
                    . '<a class="btn btn-icon btn-bg-light btn-active-color-info btn-sm me-1" href="'
                    . e(route('rkbu.pegawai.show', $row->id)) . '" title="Detail"><i class="fas fa-eye"></i></a>';
                $canSubmit = (string) $row->rkbu?->created_by === (string) auth()->id()
                    && in_array($row->rkbu?->status, ['draft', 'revision', 'rejected'], true);
                $user = auth()->user();
                $canEdit = in_array($row->rkbu?->status, ['draft', 'revision', 'rejected'], true)
                    && $user->status_edit === 'aktif'
                    && ($canSubmit || $user->hasRole('Super Admin')
                        || ($user->hasRole('Administrator') && $user->status_edit === 'aktif'));
                if ($canEdit) {
                    $actions .= '<a class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1" href="'
                        . e(route('rkbu.pegawai.edit', $row->id)) . '" title="Edit"><i class="fas fa-edit"></i></a>';
                }
                $isDraft = $row->rkbu?->status === 'draft';
                $canSubmitDraft = $isDraft && (string) $row->rkbu?->created_by === (string) $user->id
                    && $user->status_edit === 'aktif';
                if ($canSubmitDraft || ($canSubmit && $user->status_edit === 'aktif')) {
                    $submitDisabled = '';
                    $submitClass = '';
                    $actions .= '<button class="btn btn-icon btn-bg-light btn-active-color-success btn-sm me-1 pegawai-submit' . $submitClass . '" type="button"' . $submitDisabled . ' data-url="'
                        . e(route('rkbu.pegawai.submit', $row->id)) . '" title="Ajukan"><i class="fas fa-paper-plane"></i></button>';
                }
                if ($canSubmit && $user->status_edit === 'aktif') {
                    $actions .= '<button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm pegawai-delete" type="button" data-url="'
                        . e(route('rkbu.pegawai.destroy', $row->id)) . '" title="Hapus"><i class="fas fa-trash"></i></button>';
                }

                return $actions . '</div>';
            })
            ->filterColumn('detail_pegawai', function ($query, $keyword) {
                $like = '%' . $keyword . '%';
                $query->where(function ($employeeQuery) use ($like) {
                    $employeeQuery->where('nama_pegawai', 'like', $like)
                        ->orWhere('jabatan', 'like', $like)
                        ->orWhereHas('rkbu', fn ($rkbuQuery) => $rkbuQuery
                            ->where('nomor_rkbu', 'like', $like)
                            ->orWhereHas('subKategoriRkbu', fn ($subcategoryQuery) => $subcategoryQuery
                                ->where('nama_sub_kategori_rkbu', 'like', $like)));
                });
            })
            ->orderColumn('detail_pegawai', fn ($query, $order) => $query->orderBy('nama_pegawai', $order))
            ->rawColumns(['checkbox', 'detail_pegawai', 'profil_pegawai', 'detail_anggaran', 'pengusul', 'detail_kegiatan', 'action']);
    }

    public function query(RkbuDetailPegawai $model): QueryBuilder
    {
        $filters = RkbuListFilters::validate(request());
        $query = $model->newQuery()
            ->with([
                'rkbu.unit',
                'rkbu.creator',
                'rkbu.sumberDana',
                'rkbu.subKategoriRkbu',
                'rkbu.subKegiatan',
                'rkbu.rekeningBelanja',
                'rkbu.workflowInstance.approvals.validatorUser',
                'rkbu.workflowInstance.approvals.position',
            ])
            ->whereHas('rkbu', function ($rkbuQuery) {
                $rkbuQuery->where('tahun_anggaran_id', session('tahun_anggaran_id'));
                $user = auth()->user();
                if (! $user->hasRole('Super Admin')
                    && ! ($user->hasRole('Administrator') && $user->status_edit === 'aktif')) {
                    $rkbuQuery->where('created_by', auth()->id());
                }
            });

        return RkbuListFilters::apply($query, $filters);
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('rkbupegawai-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1)
            ->selectStyleSingle();
    }

    public function getColumns(): array
    {
        return [
            Column::computed('checkbox')->title('<input type="checkbox" class="form-check-input" id="pegawai-select-all">')
                ->width(30)->exportable(false)->printable(false)->searchable(false)->orderable(false),
            Column::make('DT_RowIndex')->title('No')->searchable(false)->orderable(false),
            Column::computed('detail_pegawai')->title('Name Barang')->searchable(true)->orderable(true),
            Column::computed('profil_pegawai')->title('Profil Pegawai')->searchable(false)->orderable(false),
            Column::computed('detail_anggaran')->title('Detail Anggaran')->searchable(false)->orderable(false),
            Column::computed('pengusul')->title('Pengusul')->searchable(false)->orderable(false),
            Column::computed('detail_kegiatan')->title('Detail Kegiatan')->searchable(false)->orderable(false),
            Column::computed('action')->title('Action')->exportable(false)->printable(false)->searchable(false)->orderable(false),
        ];
    }

    protected function filename(): string
    {
        return 'RKBU_Pegawai_' . date('YmdHis');
    }
}
