<?php

namespace App\DataTables;

use App\Models\MasterBackend\SettingInput\Komponen;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class KomponenDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('checkbox', function ($row) {
                return '
                    <div class="form-check form-check-sm form-check-custom form-check-solid">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            value="' . $row->id_komponen . '">
                    </div>
                ';
            })
            ->addIndexColumn()

            ->filterColumn('nama_komponen', function ($query, $keyword) {

                $query->where(function ($q) use ($keyword) {

                    $q->where('nama_barang', 'like', "%{$keyword}%")
                        ->orWhere('kode_barang', 'like', "%{$keyword}%")
                        ->orWhere('kode_komponen', 'like', "%{$keyword}%")
                        ->orWhere('spek', 'like', "%{$keyword}%");
                });
            })

            ->orderColumn('nama_komponen', function ($query, $order) {
                $query->orderBy('nama_barang', $order);
            })

            ->addColumn('nama_komponen', function ($row) {

                return '
                    <div class="d-flex flex-column">

                        <div class="d-flex flex-wrap gap-2 mb-3">

                            <span class="badge badge-light-primary">
                                Kode Barang :
                                ' . e($row->kode_barang) . '
                            </span>

                            <span class="badge badge-light-success">
                                Kode Komponen :
                                ' . e($row->kode_komponen) . '
                            </span>

                        </div>

                        <div class="d-flex align-items-start">

                            <div class="symbol symbol-50px me-4">
                                <div class="symbol-label bg-light-primary">
                                    <i class="ki-duotone ki-package fs-2 text-primary"></i>
                                </div>
                            </div>

                            <div class="flex-grow-1">

                                <div class="fw-bold fs-4 text-gray-900">
                                    ' . e($row->nama_barang) . '
                                </div>

                                <div class="text-muted fs-7 mb-2">
                                    ID : ' . e($row->id_komponen) . '
                                </div>

                                <div class="text-gray-700">
                                    <strong>Spesifikasi :</strong>
                                    ' . e($row->spek) . '
                                </div>

                            </div>

                        </div>

                    </div>
                    ';
            })
            ->addColumn('harga_barang', function ($row) {

                return '
                    <div class="text-end">
                            <span class="text-dark fw-bold fs-6">
                                ' . number_format(
                    $row->harga_barang,
                    0,
                    ',',
                    '.'
                ) . '
                            </span>
                    </div>
                ';
            })
            ->addColumn('action', function ($row) {
                $id = e($row->id_komponen);
                $updateUrl = e(route('komponens.update', $row->id_komponen));
                $deleteUrl = e(route('komponens.destroy', $row->id_komponen));
                $name = e($row->nama_barang);
                $categoryId = e($row->id_jenis_kategori_rkbu);

                return '<div class="d-flex justify-content-end flex-shrink-0">'
                    . '<a href="#" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit-komponen"'
                    . ' data-bs-toggle="modal" data-bs-target="#modalEditKomponen"'
                    . ' data-id="' . $id . '" data-update-url="' . $updateUrl . '"'
                    . ' data-category="' . $categoryId . '" data-name="' . $name . '"'
                    . ' data-kode-barang="' . e($row->kode_barang) . '"'
                    . ' data-kode-komponen="' . e($row->kode_komponen) . '"'
                    . ' data-satuan="' . e($row->satuan) . '"'
                    . ' data-spek="' . e($row->spek) . '"'
                    . ' data-harga="' . e($row->harga_barang) . '">'
                    . '<span class="svg-icon svg-icon-3"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">'
                    . '<path opacity="0.3" d="M21.4 8.35303L19.241 10.511L13.485 4.755L15.643 2.59595C16.0248 2.21423 16.5426 1.99988 17.0825 1.99988C17.6224 1.99988 18.1402 2.21423 18.522 2.59595L21.4 5.474C21.7817 5.85581 21.9962 6.37355 21.9962 6.91345C21.9962 7.45335 21.7817 7.97122 21.4 8.35303Z" fill="black" />'
                    . '<path d="M5.574 21.3L3.692 21.928C3.46591 22.0032 3.22334 22.0141 2.99144 21.9594C2.75954 21.9046 2.54744 21.7864 2.3789 21.6179C2.21036 21.4495 2.09202 21.2375 2.03711 21.0056C1.9822 20.7737 1.99289 20.5312 2.06799 20.3051L2.696 18.422L5.574 21.3Z" fill="black" /></svg></span></a>'
                    . '<form method="POST" action="' . $deleteUrl . '" class="d-inline form-delete">'
                    . csrf_field() . method_field('DELETE')
                    . '<button type="submit" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm" aria-label="Hapus ' . $name . '">'
                    . '<span class="svg-icon svg-icon-3"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">'
                    . '<path d="M5 9C5 8.44772 5.44772 8 6 8H18C18.5523 8 19 8.44772 19 9V18C19 19.6569 17.6569 21 16 21H8C6.34315 21 5 19.6569 5 18V9Z" fill="black" />'
                    . '<path opacity="0.5" d="M5 5C5 4.44772 5.44772 4 6 4H18C18.5523 4 19 4.44772 19 5V5C19 5.55228 18.5523 6 18 6H6C5.44772 6 5 5.55228 5 5V5Z" fill="black" />'
                    . '<path opacity="0.5" d="M9 4C9 3.44772 9.44772 3 10 3H14C14.5523 3 15 3.44772 15 4V4H9V4Z" fill="black" /></svg></span></button></form></div>';
            })
            ->rawColumns([
                'checkbox',
                'nama_komponen',
                'harga_barang',
                'action'
            ]);
    }

    public function query(Komponen $model): QueryBuilder
    {
        // ambil kolom yang dipakai
        return $model
            ->newQuery()
            ->when(request('id_jenis_kategori_rkbu'), function ($query, $jenisKategoriId) {
                $query->where('id_jenis_kategori_rkbu', $jenisKategoriId);
            })
            ->select(
                'id_komponen',
                'id_jenis_kategori_rkbu',
                'kode_barang',
                'kode_komponen',
                'nama_barang',
                'satuan',
                'spek',
                'harga_barang',
                'created_at'
            );
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('komponen-table')
            ->columns($this->getColumns())
            ->minifiedAjax('', "data.id_jenis_kategori_rkbu = $('#komponen-jenis-kategori-filter').val();")
            ->responsive(true);
    }

    protected function getColumns(): array
    {
        return [

            Column::computed('checkbox')
                ->title('')
                ->width(30)
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false),

            Column::computed('nama_komponen')
                ->title('Detail Komponen')
                ->searchable(true)
                ->orderable(true),

            Column::make('satuan')
                ->title('Satuan'),

            Column::computed('harga_barang')
                ->title('Harga Barang'),

            Column::computed('action')
                ->title('Action')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Komponen_' . date('YmdHis');
    }
}
