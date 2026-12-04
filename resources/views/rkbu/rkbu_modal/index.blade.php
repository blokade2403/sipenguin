@extends('layouts.main')
@section('content')
    @include('rkbu.partials.headermenu')
    <div class="row gy-5 g-xl-8">
        <div class="col-xl-12">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">RKBU Modal</span>
                    </h3>
                    <div class="card-toolbar">
                        @php($importModule = str_replace('rkbu.', '', $routePrefix))
                        @if (in_array($importModule, ['modal_alkes', 'modal_kantor'], true))
                            @include('rkbu.partials.bulk_import', ['module' => $importModule])
                        @endif
                        <span id="barjas-selected-count" class="text-muted me-3">0 dipilih</span>
                        @if (auth()->check() && auth()->user()->status_edit === 'aktif')
                        <button type="button" class="btn btn-sm btn-primary" id="barjas-bulk-submit"
                            data-table="#rkbumodalkantor-table"
                            data-submit-url="{{ route('rkbu.modal_kantor.bulk-submit') }}" disabled>
                            <i class="fas fa-paper-plane me-1"></i> Ajukan Terpilih
                        </button>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->has('file'))
                        <div class="alert alert-danger">{{ $errors->first('file') }}</div>
                    @endif
                    <form id="modal-filter-form" action="{{ route($routePrefix . '.print') }}" method="GET" autocomplete="off" class="rkbu-filter-layout mb-5 {{ auth()->user()->hasRole('Super Admin') ? 'rkbu-filter-layout--admin' : '' }}">
                        <div class="rkbu-filter-field">
                            <label for="modal-filter-sumber-dana" class="form-label">Sumber Dana</label>
                            <select id="modal-filter-sumber-dana" name="sumber_dana_id" class="form-select">
                                <option value="" selected>Semua Sumber Dana</option>
                                @foreach ($sumber_dana as $sumberDana)
                                    <option value="{{ $sumberDana->id_sumber_dana }}">{{ $sumberDana->nama_sumber_dana }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="rkbu-filter-field">
                            <label for="modal-filter-subkategori" class="form-label">Subkategori RKBU</label>
                            <select id="modal-filter-subkategori" name="sub_kategori_rkbu_id" class="form-select"
                                data-control="select2" data-placeholder="Semua Subkategori RKBU">
                                <option value="" selected>Semua Subkategori RKBU</option>
                                @foreach ($sub_kategori_rkbu as $subKategori)
                                    <option value="{{ $subKategori->id_sub_kategori_rkbu }}">
                                        {{ $subKategori->kode_sub_kategori_rkbu }} - {{ $subKategori->nama_sub_kategori_rkbu }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="rkbu-filter-field">
                            <label for="modal-filter-status" class="form-label">Status Approval</label>
                            <select id="modal-filter-status" name="approval_status" class="form-select">
                                <option value="" selected>Semua Status</option>
                                @foreach ($approval_statuses as $status => $label)
                                    <option value="{{ $status }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (auth()->user()->hasRole('Super Admin'))
                        <div class="rkbu-filter-field">
                            <label for="modal-filter-pengusul" class="form-label">Nama Pengusul</label>
                            <select id="modal-filter-pengusul" class="form-select" data-control="select2" data-placeholder="Semua Pengusul">
                                <option value="" selected>Semua Pengusul</option>
                                @foreach ($pengusul_options as $pengusul)
                                    <option value="{{ $pengusul->id }}">{{ $pengusul->nama }}{{ $pengusul->username ? ' · '.$pengusul->username : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="rkbu-filter-actions">
                            <button type="button" class="btn btn-primary" id="modal-apply-filter">Terapkan Filter</button>
                            <button type="button" class="btn btn-light" id="modal-reset-filter">Reset</button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                            </button>
                        </div>
                    </form>
                    @include('rkbu.partials.filter_layout_styles')
                    <div class="table-responsive">
                            {!! $dataTable->table(['class' => 'table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4'], true) !!}
                         {{-- @include('rkbu.rkbu_modal.modal_edit') --}}
                        </div>
                    </div>
                    {{-- @include('rkbu.rkbu_modal.modal_detail') --}}
            </div>
        </div>
    </div>
    @include('rkbu.rkbu_modal.modal_show')
    @push('scripts')
        <script>
            let modalInitialResponseHandled = false;
            $('#rkbumodalkantor-table').on('xhr.dt', function (event, settings, json, xhr) {
                if (modalInitialResponseHandled) return;
                modalInitialResponseHandled = true;
                if (!json && xhr && xhr.status >= 500) {
                    window.setTimeout(() => $('#rkbumodalkantor-table').DataTable().ajax.reload(null, false), 500);
                }
            });

            $('#modal-filter-sumber-dana, #modal-filter-subkategori, #modal-filter-status, #modal-filter-pengusul').val('').trigger('change');

            $('#rkbumodalkantor-table').one('init.dt', function () {
                const table = $(this).DataTable();
                if (table.rows().count() === 0) {
                    $('#modal-filter-sumber-dana, #modal-filter-subkategori, #modal-filter-status, #modal-filter-pengusul').val('').trigger('change');
                    table.ajax.reload(null, false);
                }
            });

            $('#rkbumodalkantor-table').on('preXhr.dt', function (event, settings, data) {
                data.sumber_dana_id = $('#modal-filter-sumber-dana').val();
                data.sub_kategori_rkbu_id = $('#modal-filter-subkategori').val();
                data.approval_status = $('#modal-filter-status').val();
                data.pengusul_id = $('#modal-filter-pengusul').val();
            });

            $('#modal-apply-filter').on('click', function () {
                $('#rkbumodalkantor-table').DataTable().ajax.reload();
            });

            $('#modal-reset-filter').on('click', function () {
                $('#modal-filter-sumber-dana, #modal-filter-subkategori, #modal-filter-status, #modal-filter-pengusul').val('').trigger('change');
                $('#rkbumodalkantor-table').DataTable().ajax.reload();
            });
        </script>
        {!! $dataTable->scripts() !!}
    @endpush
@endsection
