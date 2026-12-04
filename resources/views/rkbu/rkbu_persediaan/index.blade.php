@extends('layouts.main')
@section('content')
    @include('rkbu.partials.headermenu')
    <div class="row gy-5 g-xl-8">
        <div class="col-xl-12">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">RKBU Persediaan</span>
                    </h3>
                    <div class="card-toolbar">
                        @include('rkbu.partials.bulk_import', ['module' => 'persediaan'])
                        <span id="persediaan-selected-count" class="text-muted me-3">0 dipilih</span>
                        @if (auth()->check() && auth()->user()->status_edit === 'aktif')
                        <button type="button" class="btn btn-sm btn-primary" id="persediaan-bulk-submit" disabled>
                            <i class="fas fa-paper-plane me-1"></i> Ajukan Terpilih
                        </button>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if ($errors->has('file'))
                        <div class="alert alert-danger">{{ $errors->first('file') }}</div>
                    @endif
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    <div class="text-muted small mb-4">Isi file berdasarkan template. Gunakan kode subkategori yang aktif; semua baris akan divalidasi sebelum data disimpan.</div>
                    <form id="persediaan-filter-form" action="{{ route('rkbu.persediaan.print') }}" method="GET" autocomplete="off" class="rkbu-filter-layout mb-5 {{ auth()->user()->hasRole('Super Admin') ? 'rkbu-filter-layout--admin' : '' }}">
                        <div class="rkbu-filter-field">
                            <label for="filter-sumber-dana" class="form-label">Sumber Dana</label>
                            <select id="filter-sumber-dana" name="sumber_dana_id" class="form-select">
                                <option value="" selected>Semua Sumber Dana</option>
                                @foreach ($sumber_dana as $sumberDana)
                                    <option value="{{ $sumberDana->id_sumber_dana }}">
                                        {{ $sumberDana->nama_sumber_dana }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="rkbu-filter-field">
                            <label for="persediaan-filter-subkategori" class="form-label">Subkategori RKBU</label>
                            <select id="persediaan-filter-subkategori" name="sub_kategori_rkbu_id" class="form-select"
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
                            <label for="filter-approval-status" class="form-label">Status Approval</label>
                            <select id="filter-approval-status" name="approval_status" class="form-select">
                                <option value="" selected>Semua Status</option>
                                @foreach ($approval_statuses as $status => $label)
                                    <option value="{{ $status }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (auth()->user()->hasRole('Super Admin'))
                        <div class="rkbu-filter-field">
                            <label for="filter-pengusul" class="form-label">Nama Pengusul</label>
                            <select id="filter-pengusul" class="form-select" data-control="select2" data-placeholder="Semua Pengusul">
                                <option value="" selected>Semua Pengusul</option>
                                @foreach ($pengusul_options as $pengusul)
                                    <option value="{{ $pengusul->id }}">{{ $pengusul->nama }}{{ $pengusul->username ? ' · '.$pengusul->username : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="rkbu-filter-actions">
                            <button type="button" class="btn btn-primary" id="persediaan-apply-filter">
                                Terapkan Filter
                            </button>
                            <button type="button" class="btn btn-light" id="persediaan-reset-filter">
                                Reset
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-file-pdf me-1"></i> Cetak PDF
                            </button>
                        </div>
                    </form>
                    @include('rkbu.partials.filter_layout_styles')
                    <div class="table-responsive">
                            {!! $dataTable->table(['class' => 'table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4'], true) !!}
                         {{-- @include('rkbu.rkbu_persediaan.modal_edit') --}}
                        </div>
                    </div>
                    {{-- @include('rkbu.rkbu_persediaan.modal_detail') --}}
            </div>
        </div>
    </div>
    @include('rkbu.rkbu_persediaan.modal_show')
    @push('scripts')
        <script>
            const persediaanTable = $('#rkbubarjas-table');
            let persediaanInitialResponseHandled = false;
            persediaanTable.on('xhr.dt', function (event, settings, json, xhr) {
                if (persediaanInitialResponseHandled) return;
                persediaanInitialResponseHandled = true;
                if (!json && xhr && xhr.status >= 500) {
                    window.setTimeout(() => persediaanTable.DataTable().ajax.reload(null, false), 500);
                }
            });
            $('#filter-sumber-dana, #persediaan-filter-subkategori, #filter-approval-status, #filter-pengusul').val('').trigger('change');

            persediaanTable.one('init.dt', function () {
                const table = persediaanTable.DataTable();
                if (table.rows().count() === 0) {
                    $('#filter-sumber-dana, #persediaan-filter-subkategori, #filter-approval-status, #filter-pengusul').val('').trigger('change');
                    table.ajax.reload(null, false);
                }
            });

            persediaanTable.on('preXhr.dt', function (event, settings, data) {
                data.sumber_dana_id = $('#filter-sumber-dana').val();
                data.sub_kategori_rkbu_id = $('#persediaan-filter-subkategori').val();
                data.approval_status = $('#filter-approval-status').val();
                data.pengusul_id = $('#filter-pengusul').val();
            });

            $('#persediaan-apply-filter').on('click', function () {
                persediaanTable.DataTable().ajax.reload();
            });

            $('#persediaan-reset-filter').on('click', function () {
                $('#filter-sumber-dana, #persediaan-filter-subkategori, #filter-approval-status, #filter-pengusul').val('').trigger('change');
                persediaanTable.DataTable().ajax.reload();
            });

            function updatePersediaanSelection() {
                if (!$.fn.DataTable.isDataTable(persediaanTable)) return;
                const table = persediaanTable.DataTable();
                const selectedCount = table.$('input[type="checkbox"]:checked:not(#persediaan-select-all)').length;
                $('#persediaan-selected-count').text(selectedCount + ' dipilih');
                $('#persediaan-bulk-submit').prop('disabled', selectedCount === 0);
            }

            persediaanTable.on('change', 'input[type="checkbox"]:not(#persediaan-select-all)', updatePersediaanSelection);
            persediaanTable.on('change', '#persediaan-select-all', function() {
                persediaanTable.DataTable().$('input[type="checkbox"]:not(:disabled):not(#persediaan-select-all)')
                    .prop('checked', this.checked);
                updatePersediaanSelection();
            });
            persediaanTable.on('draw.dt', function() {
                $('#persediaan-select-all').prop('checked', false);
                updatePersediaanSelection();
            });

            $('#persediaan-bulk-submit').on('click', function() {
                const ids = persediaanTable.DataTable()
                    .$('input[type="checkbox"]:checked:not(:disabled):not(#persediaan-select-all)')
                    .map(function() { return this.value; })
                    .get();
                if (!ids.length) return;

                Swal.fire({
                    title: 'Ajukan RKBU terpilih?',
                    text: ids.length + ' data Persediaan akan diajukan untuk proses validasi.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Ajukan',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: '{{ route('rkbu.persediaan.bulk-submit') }}',
                        type: 'POST',
                        data: { ids: ids },
                        success: function(response) {
                            persediaanTable.DataTable().ajax.reload();
                            const failures = (response.results || []).filter(function(item) { return !item.success; });
                            const detail = failures.map(function(item) {
                                return $('<div>').text(item.message).html();
                            }).join('<br>');
                            Swal.fire({
                                icon: failures.length ? 'warning' : 'success',
                                title: failures.length ? 'Sebagian pengajuan gagal' : 'Berhasil',
                                html: response.message + (detail ? '<br><br>' + detail : '')
                            });
                        },
                        error: function(xhr) {
                            toastr.error(xhr.responseJSON?.message || 'Gagal mengajukan RKBU Persediaan terpilih.');
                        }
                    });
                });
            });
        </script>
        {!! $dataTable->scripts() !!}
    @endpush
    <style>
        #rkbubarjas-table .persediaan-info-card,
        #tableApproval .persediaan-info-card { min-width: 270px; max-width: 350px; white-space: normal; line-height: 1.35; }
        #rkbubarjas-table td, #tableApproval td { vertical-align: top; }
    </style>
@endsection
