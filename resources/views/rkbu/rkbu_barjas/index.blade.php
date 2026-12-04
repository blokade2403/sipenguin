@extends('layouts.main')
@section('content')
    @include('rkbu.partials.headermenu')
    <div class="row gy-5 g-xl-8">
        <div class="col-xl-12">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">RKBU Barjas</span>
                    </h3>
                    <div class="card-toolbar">
                        @include('rkbu.partials.bulk_import', ['module' => 'barjas'])
                        <span id="barjas-selected-count" class="text-muted me-3">0 dipilih</span>
                        @if (auth()->check() && auth()->user()->status_edit === 'aktif')
                        <button type="button" class="btn btn-sm btn-primary" id="barjas-bulk-submit"
                            data-table="#rkbubarjas-table"
                            data-submit-url="{{ route('rkbu.barjas.bulk-submit') }}" disabled>
                            <i class="fas fa-paper-plane me-1"></i> Ajukan Terpilih
                        </button>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form id="barjas-filter-form" action="{{ route('rkbu.barjas.print') }}" method="GET" class="rkbu-filter-layout mb-5 {{ auth()->user()->hasRole('Super Admin') ? 'rkbu-filter-layout--admin' : '' }}">
                        <div class="rkbu-filter-field">
                            <label for="barjas-filter-sumber-dana" class="form-label">Sumber Dana</label>
                            <select id="barjas-filter-sumber-dana" name="sumber_dana_id" class="form-select">
                                <option value="">Semua Sumber Dana</option>
                                @foreach ($sumber_dana as $sumberDana)
                                    <option value="{{ $sumberDana->id_sumber_dana }}">{{ $sumberDana->nama_sumber_dana }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="rkbu-filter-field">
                            <label for="barjas-filter-subkategori" class="form-label">Subkategori RKBU</label>
                            <select id="barjas-filter-subkategori" name="sub_kategori_rkbu_id" class="form-select" data-control="select2"
                                data-placeholder="Semua Subkategori RKBU">
                                <option value="">Semua Subkategori RKBU</option>
                                @foreach ($sub_kategori_rkbu as $subKategori)
                                    <option value="{{ $subKategori->id_sub_kategori_rkbu }}">
                                        {{ $subKategori->kode_sub_kategori_rkbu }} - {{ $subKategori->nama_sub_kategori_rkbu }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="rkbu-filter-field">
                            <label for="barjas-filter-status" class="form-label">Status Approval</label>
                            <select id="barjas-filter-status" name="approval_status" class="form-select">
                                <option value="">Semua Status</option>
                                @foreach ($approval_statuses as $status => $label)
                                    <option value="{{ $status }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (auth()->user()->hasRole('Super Admin'))
                        <div class="rkbu-filter-field">
                            <label for="barjas-filter-pengusul" class="form-label">Nama Pengusul</label>
                            <select id="barjas-filter-pengusul" class="form-select" data-control="select2" data-placeholder="Semua Pengusul">
                                <option value="">Semua Pengusul</option>
                                @foreach ($pengusul_options as $pengusul)
                                    <option value="{{ $pengusul->id }}">{{ $pengusul->nama }}{{ $pengusul->username ? ' · '.$pengusul->username : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="rkbu-filter-actions">
                            <button type="button" class="btn btn-primary" id="barjas-apply-filter">Terapkan Filter</button>
                            <button type="button" class="btn btn-light" id="barjas-reset-filter">Reset</button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                            </button>
                        </div>
                    </form>
                    @include('rkbu.partials.filter_layout_styles')
                    <div class="table-responsive">
                            {!! $dataTable->table(['class' => 'table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4'], true) !!}
                         {{-- @include('rkbu.rkbu_barjas.modal_edit') --}}
                        </div>
                    </div>
                    {{-- @include('rkbu.rkbu_barjas.modal_detail') --}}
            </div>
        </div>
    </div>
    @include('rkbu.rkbu_barjas.modal_show')
    @push('scripts')
        <script>
            let barjasInitialResponseHandled = false;
            $('#rkbubarjas-table').on('xhr.dt', function (event, settings, json, xhr) {
                if (barjasInitialResponseHandled) return;
                barjasInitialResponseHandled = true;
                if (!json && xhr && xhr.status >= 500) {
                    window.setTimeout(() => $('#rkbubarjas-table').DataTable().ajax.reload(null, false), 500);
                }
            });

            $('#rkbubarjas-table').one('init.dt', function () {
                const table = $(this).DataTable();
                if (table.rows().count() === 0) {
                    $('#barjas-filter-sumber-dana, #barjas-filter-subkategori, #barjas-filter-status, #barjas-filter-pengusul').val('').trigger('change');
                    table.ajax.reload(null, false);
                }
            });

            $('#rkbubarjas-table').on('preXhr.dt', function (event, settings, data) {
                data.sumber_dana_id = $('#barjas-filter-sumber-dana').val();
                data.sub_kategori_rkbu_id = $('#barjas-filter-subkategori').val();
                data.approval_status = $('#barjas-filter-status').val();
                data.pengusul_id = $('#barjas-filter-pengusul').val();
            });

            $('#barjas-apply-filter').on('click', function () {
                $('#rkbubarjas-table').DataTable().ajax.reload();
            });

            $('#barjas-reset-filter').on('click', function () {
                $('#barjas-filter-sumber-dana, #barjas-filter-subkategori, #barjas-filter-status, #barjas-filter-pengusul').val('').trigger('change');
                $('#rkbubarjas-table').DataTable().ajax.reload();
            });
        </script>
        {!! $dataTable->scripts() !!}
    @endpush
@endsection
