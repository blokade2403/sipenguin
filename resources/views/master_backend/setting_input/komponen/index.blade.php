@extends('layouts.main')
@section('content')
    @include('components.partials.table.headermenu')
    @include('master_backend.setting_input.komponen.modal_add')
    <div class="row gy-5 g-xl-8">
        <div class="col-xl-12">
            <div class="card card-xl-stretch mb-5 mb-xl-8">
                <div class="card-header border-0 pt-5">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bolder fs-3 mb-1">Members Statistics</span>
                    </h3>
                    <div class="card-toolbar d-flex flex-wrap gap-2">
                        <a href="{{ route('komponens.template') }}" class="btn btn-light-primary">
                            <i class="fas fa-download me-2"></i>Unduh Template
                        </a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalImportKomponen">
                            <i class="fas fa-upload me-2"></i>Import Data
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->has('file'))
                        <div class="alert alert-danger" role="alert">{{ $errors->first('file') }}</div>
                    @endif
                    {{-- @include('components.partials.table.showentrysearch') --}}
                    <div class="row mb-4">
                        <div class="col-md-6 col-lg-4">
                            <label for="komponen-jenis-kategori-filter" class="form-label">Filter Jenis Kategori RKBU</label>
                            <select id="komponen-jenis-kategori-filter" class="form-select">
                                <option value="">Semua Jenis Kategori</option>
                                @foreach ($jenis_kategori_rkbu as $jenisKategori)
                                    <option value="{{ $jenisKategori->id_jenis_kategori_rkbu }}">
                                        {{ $jenisKategori->nama_jenis_kategori_rkbu }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                            {!! $dataTable->table(['class' => 'table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4'], true) !!}
                         @include('master_backend.setting_input.komponen.modal_edit')
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('components.partials.calender')
    <div class="modal fade" id="modalImportKomponen" tabindex="-1" aria-labelledby="modalImportKomponenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('komponens.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalImportKomponenLabel">Import Data Komponen</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">Gunakan template yang diunduh. Isi kolom kategori menggunakan kode pada sheet Referensi Kategori. Kode Komponen harus unik.</p>
                        <label for="komponen-import-file" class="form-label required">File Excel/CSV</label>
                        <input type="file" id="komponen-import-file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text">Format XLSX, XLS, atau CSV. Maksimal 10 MB dan 5.000 baris data.</div>
                        <a href="{{ route('komponens.template') }}" class="d-inline-block mt-3">Unduh template upload</a>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Upload dan Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @push('scripts')
        {!! $dataTable->scripts() !!}
        <script>
            $(document).on('change', '#komponen-jenis-kategori-filter', function () {
                $('#komponen-table').DataTable().ajax.reload();
            });

            // Tombol ada di baris DataTables yang dirender ulang melalui AJAX.
            $(document).on('click', '.btn-edit-komponen', function () {
                const button = $(this);
                const modal = $('#modalEditKomponen');

                $('#formEditKomponen').attr('action', button.data('update-url'));
                $('#edit_id_jenis_kategori_rkbu').val(button.data('category')).trigger('change');
                $('#edit_nama_barang').val(button.data('name'));
                $('#edit_kode_barang').val(button.data('kode-barang'));
                $('#edit_kode_komponen').val(button.data('kode-komponen'));
                $('#edit_satuan').val(button.data('satuan'));
                $('#edit_harga_barang').val(button.data('harga'));
                $('#edit_spek').val(button.data('spek'));
            });

            // Konfirmasi hapus juga dipasang secara delegated agar aktif untuk
            // semua halaman DataTables dan setelah tabel dimuat ulang.
            $(document).on('submit', '#komponen-table form.form-delete', function (event) {
                event.preventDefault();

                const form = this;

                Swal.fire({
                    title: 'Hapus komponen?',
                    text: 'Data yang dihapus tidak bisa dikembalikan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#d33'
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                });
            });
        </script>
    @endpush
@endsection
