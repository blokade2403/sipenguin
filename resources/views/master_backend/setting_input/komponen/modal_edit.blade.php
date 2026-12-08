<div class="modal fade" id="modalEditKomponen" tabindex="-1" aria-labelledby="modalEditKomponenLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content rounded">
            <div class="modal-header pb-0 border-0 justify-content-end">
                <button type="button" class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal" aria-label="Tutup">
                    <span class="svg-icon svg-icon-1"><i class="ki-duotone ki-cross fs-1"></i></span>
                </button>
            </div>
            <div class="modal-body scroll-y px-10 px-lg-15 pt-0 pb-15">
                <form id="formEditKomponen" class="form fv-plugins-bootstrap5 fv-plugins-framework form-submit" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="mb-13 text-center">
                        <h1 class="mb-3" id="modalEditKomponenLabel">Edit Komponen</h1>
                        <div class="text-muted fw-bold fs-5">Perbarui data komponen.</div>
                    </div>

                    <div class="d-flex flex-column mb-8 fv-row">
                        <label class="required fs-6 fw-bold mb-2" for="edit_id_jenis_kategori_rkbu">Jenis Kategori RKBU</label>
                        <select class="form-select form-select-solid" name="id_jenis_kategori_rkbu" id="edit_id_jenis_kategori_rkbu" required>
                            <option value="">Pilih jenis kategori</option>
                            @foreach ($jenis_kategori_rkbu as $jenisKategori)
                                <option value="{{ $jenisKategori->id_jenis_kategori_rkbu }}">{{ $jenisKategori->nama_jenis_kategori_rkbu }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="d-flex flex-column mb-8 fv-row">
                        <label class="required fs-6 fw-bold mb-2" for="edit_nama_barang">Nama Barang</label>
                        <input type="text" class="form-control form-control-solid" name="nama_barang" id="edit_nama_barang" required>
                    </div>

                    <div class="row g-5 mb-8">
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-bold mb-2" for="edit_kode_barang">Kode Barang</label>
                            <input type="text" class="form-control form-control-solid" name="kode_barang" id="edit_kode_barang" required>
                        </div>
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-bold mb-2" for="edit_kode_komponen">Kode Komponen</label>
                            <input type="text" class="form-control form-control-solid" name="kode_komponen" id="edit_kode_komponen" required>
                        </div>
                    </div>

                    <div class="row g-5 mb-8">
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-bold mb-2" for="edit_satuan">Satuan</label>
                            <input type="text" class="form-control form-control-solid" name="satuan" id="edit_satuan" required>
                        </div>
                        <div class="col-md-6 fv-row">
                            <label class="required fs-6 fw-bold mb-2" for="edit_harga_barang">Harga Barang</label>
                            <input type="number" min="0" step="1" class="form-control form-control-solid" name="harga_barang" id="edit_harga_barang" required>
                        </div>
                    </div>

                    <div class="d-flex flex-column mb-8 fv-row">
                        <label class="required fs-6 fw-bold mb-2" for="edit_spek">Spesifikasi</label>
                        <textarea class="form-control form-control-solid" name="spek" id="edit_spek" rows="4" required></textarea>
                    </div>

                    <div class="text-center">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Simpan Perubahan</span>
                            <span class="indicator-progress">Menyimpan...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
