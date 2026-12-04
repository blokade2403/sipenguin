# Reverse Engineering Sipenguin

**Status:** analisis statis repository; tidak ada source code yang diubah.  
**Tanggal:** 3 Desember 2026.  
**Basis:** `routes/web.php`, controller, model, middleware, migration, seeder, dan struktur Blade. Tidak ada akses pengguna operasional, database produksi, atau uji UI; temuan yang memerlukan konfirmasi diberi label **Belum diketahui**.

## 1. Ringkasan sistem

Sipenguin adalah aplikasi internal pengelolaan perencanaan dan anggaran BLUD/pemerintahan: master penganggaran, RKBU per kategori, workflow validasi, usulan belanja/pengadaan/SPJ, laporan RBA/RKA, inventaris aset, persediaan, pendapatan, dan administrasi pengguna. Laravel menggunakan autentikasi session, Blade, UUID sebagai identitas dominan, serta beberapa workflow berbasis role, posisi, fase, dan pagu.

### Batasan temuan

- Route dan controller menunjukkan operasi yang tersedia; tidak membuktikan bahwa seluruh route aktif/terjangkau oleh menu atau telah dipakai.
- Seeder memuat delapan role dasar. Pemeriksaan route juga menyebut role lain (mis. Perencana, Bendahara, PPK, PPTK); daftar lengkap role produksi **Belum diketahui**.
- Kode menampung schema sampai migration bertanggal Desember 2026, termasuk beberapa tanggal setelah tanggal analisis. Status penerapan migration pada instalasi aktual **Belum diketahui**.
- Hak akses tidak semuanya berbentuk permission granular; sebagian keputusan berada pada controller/service dan sebagian hanya pada tampilan. Matriks di bawah menyatakan bukti route yang ditemukan, bukan jaminan seluruh aksi.
- Nilai status/enum dan perhitungan yang tidak teridentifikasi eksplisit di ringkasan ini harus dikonfirmasi lewat walkthrough dan sampel database sebelum pembangunan ulang.

## 2. Katalog modul dan fitur

| Modul | Fitur yang terbukti dari route/controller/view | Aktor / catatan |
|---|---|---|
| Login & profil | Login/logout, profil pengguna, dashboard/portal, pemilihan konteks tahun anggaran | Pengguna terautentikasi; detail kebijakan password belum diketahui |
| Penugasan perencanaan | Penugasan perencanaan; unggah/kelola dokumen perencanaan menurut tahun dan fase | Route eksplisit `Perencana`, `Super Admin` |
| Dashboard & monitoring | Dashboard, monitoring anggaran, laporan realisasi bulanan, grafik/rekap RBA | Hak akses dan definisi KPI perlu konfirmasi |
| Master pengguna & organisasi | Unit, fase, posisi dan hirarki posisi, assignment posisi, role, pengguna, status pengguna, PPTK, validator role dan hubungan user-validator | Admin; akses CRUD kebanyakan diwariskan dari group auth saja di route, enforcement rinci perlu audit controller |
| Master parameter/input | Tahun anggaran, jadwal/tanggal perencanaan, komponen, uraian 1/2, PPN, judul/header, anggaran, target SPS, penempatan, status validasi RKA, pagu anggaran dan pagu per subkategori, riwayat pagu | Admin; histori tersedia untuk pagu tertentu |
| Master RKBU | Program, aktivitas, kegiatan, sub-kegiatan, sumber dana, jenis belanja, kategori RKBU, jenis kategori, rekening belanja, kategori/subkategori rekening, objek belanja, subkategori RKBU; impor subkategori | Admin; hierarki pilihan perlu konfirmasi pada data |
| RKBU transaksi | Pengajuan/edit/hapus/lihat RKBU: barang/jasa, persediaan, modal kantor, modal alkes, pegawai (PNS/non-PNS); submit satu/bulk, import/template pada sebagian jenis, cetak dan unduh/preview analisis modal | Pengguna unit/perencana; dibatasi fase, pagu dan penugasan |
| Validasi RKBU & RKA | Inbox dan aksi approve/revision/reject; validasi kategori RKBU (KSP) dan RKA per kategori; cetak daftar/lembar validasi; workflow konfigurasi dan approval | Validator, posisi/PPTK/role validator; urutan dinamis |
| Riwayat perubahan | Riwayat RKBU dan usulan belanja, riwayat pagu | Pengguna berwenang |
| Ikhtisar RBA | Item ikhtisar, pemetaan akun, realisasi per tahun, halaman cetak/rekap | Admin/pengguna anggaran; logika mapping perlu konfirmasi |
| Usulan belanja | Buat usulan, pilih item/detail RKBU, ubah/tambah/hapus item, ajukan, validasi, rekap, export, print dan surat perintah | Pengusul, validator; detail transisi status perlu konfirmasi |
| Pengadaan & SPJ usulan | Bentuk SPJ dari usulan; daftar SPJ dan penyedia; edit rincian/volume; dokumen pesanan, foto, validasi barang, BAST, tukar faktur, penyerahan dokumen, langkah lanjutan; assignment pendukung PPK; laporan dan print | Admin Pengadaan, Pendukung PPK, Pengurus Barang dan validator; state machine terdistribusi di controller |
| SPJ belanja legacy | Master SPJ, detail, penyedia/perusahaan; surat pesanan dan dokumen BAST (BP/HP/PK) PDF; modul SPJ barjas/modal/pegawai/persediaan | Hubungan dengan alur SPJ usulan harus dikaji saat migrasi |
| Persediaan | Master item, stok/transaksi masuk-keluar, request unit, review/approve, jumlah disetujui, pengambilan, histori | Pengurus Barang dan unit peminta; saldo harus konsisten dengan ledger transaksi |
| Aset | Data aset, import, riwayat, penempatan, reklasifikasi ARB, laporan KIR | Pengurus aset; detail aturan depresiasi belum ditemukan |
| Pendapatan | Master rekening pendapatan, target per tahun/unit, realisasi, lampiran, riwayat target | Route mutasi target eksplisit Super Admin/Bendahara |

## 3. Alur kerja pengguna

1. Admin menyiapkan unit, pengguna/role/posisi, tahun anggaran dan fase, parameter, master RKBU, pagu, serta konfigurasi workflow.
2. Perencana mengelola penugasan dan dokumen perencanaan. Operator unit memilih tahun anggaran aktif, mengisi RKBU sesuai kategori dan mengirimkannya.
3. Sistem menerapkan izin fase, unit/pemilik, assignment/posisi dan batas pagu. Validator melihat antrean, memeriksa rincian, lalu menyetujui, meminta revisi atau menolak. Urutan dan aktor validasi dikonfigurasi melalui workflow, posisi, PPTK, dan validator role.
4. RKBU yang dapat dipakai menjadi sumber pemilihan item usulan belanja. Pengusul membuat usulan, melengkapi item, mengajukan; validator memeriksa dan memberi keputusan.
5. Usulan yang diteruskan menjadi SPJ. Tim pengadaan mencatat penyedia dan dokumen pesanan, penerimaan/foto barang, BAST, tukar faktur dan penyerahan dokumen; penerimaan dapat parsial. Pembayaran dicatat per transaksi/bulan melalui master SPJ payment transactions.
6. Barang persediaan yang telah diterima dapat menambah persediaan; unit mengajukan permintaan, petugas menyetujui jumlah, barang diambil, dan transaksi stok dicatat. Aset dicatat/ditetapkan penempatan dan dilaporkan.
7. Pengguna melihat dashboard, monitoring, laporan RBA/RKA, ekspor dan cetak sesuai akses.

**Belum diketahui:** aturan tepat pembentukan SPJ dari satu/multiple usulan, status yang membuka setiap tahapan, SLA, mekanisme koreksi sesudah persetujuan, dan apakah integrasi eksternal (SIPD/akuntansi/email) digunakan. Alur di atas adalah sintesis route dan skema, bukan observasi pengguna.

## 4. Role dan hak akses

Seeder `RoleSeeder` membuat: **Super Admin, Administrator, Operator, Validator, Viewer, Admin Pengadaan, Pendukung PPK, Pengurus Barang**. Kode route juga menguji **Perencana** dan **Bendahara**; konfigurasi role tambahan (mis. PPTK/PPK) dapat berasal dari database/seed lain.

| Aktor/role | Hak yang dapat dipastikan dari kode | Batas/ketidakpastian |
|---|---|---|
| Super Admin | Route perencanaan; kewenangan admin sistem sesuai pemakaian role di route/controller; target pendapatan | Matriks penuh perlu ekstraksi seluruh controller dan data role aktif |
| Administrator | Role seeded; akses administrasi tersirat melalui menu/route master | Banyak route hanya `auth`; apakah controller membatasi role tidak seragam |
| Operator | Role seeded | Lingkup aksi belum dapat ditetapkan dari seeder saja |
| Validator | Role seeded, workflow dan validasi | Validator aktual juga mungkin berbasis posisi/validator role, bukan role generik |
| Viewer | Role seeded | Baca-saja tidak dapat dijamin tanpa audit seluruh aksi |
| Admin Pengadaan | Role seeded dan modul workflow pengadaan | Middleware route spesifik perlu konfirmasi pada seluruh controller |
| Pendukung PPK | Role seeded; assignment menurut subkategori dan tugas pengadaan | Cakupan aksi tergantung assignment |
| Pengurus Barang | Role seeded; proses penerimaan/persediaan dan validasi terkait | Perlu cek rule per aksi |
| Perencana | Disebut pada middleware route perencanaan bersama Super Admin | Role tidak ada di seeder dasar |
| Bendahara | Disebut pada route perubahan pendapatan bersama Super Admin | Role tidak ada di seeder dasar |
| PPK/PPTK/KSP/RKA | Nama posisi/validator pada controller, view atau workflow | Tidak otomatis identik dengan `roles`; pemetaan ke user/position harus diverifikasi |

RBAC memetakan `users` ke `roles` melalui pivot `role_user`. Workflow memuat `positions`, `position_assignments`, `validator_roles`, `user_validator_roles`, `pptk_kategoris`, dan konfigurasi langkah. Middleware `CheckRole` mengizinkan bila salah satu nama role user beririsan dengan argumen route. `CheckFase` menolak bila tahun aktif/fase bukan Perencanaan. `EnforceRkbuPhaseAccess` menggunakan service pagu untuk validasi create/update/edit/delete.

## 5. Proses bisnis, validasi, integrasi

- **Anggaran:** RKBU dikelompokkan per tahun, unit/pemilik, jenis kebutuhan, sumber dana dan subkategori. Pagu total dan pagu subkategori memiliki histori. Service `PaguAnggaranService` mengizinkan/melarang edit serta memeriksa batas pagu, terutama pada phase order >= 2.
- **Workflow:** langkah dinamis memiliki validator role/posisi; instance dan approval menyimpan keputusan/log. Jalur persetujuan RKBU, RKA, usulan, dan pengadaan berbeda dan jangan disatukan tanpa mempertahankan semantik masing-masing.
- **Usulan:** item dapat mengacu pada detail RKBU dan menyimpan snapshot spesifikasi/harga; migration mendukung beberapa usulan pada satu RKBU/detail. Penghapusan item dan perubahan volume punya histori/aturan khusus yang harus diturunkan dari controller.
- **Pengadaan/SPJ:** workflow mencatat tahapan serta aktor; dokumen pendukung, status penerimaan dan pembayaran terpisah. `spj_details` mendukung split volume.
- **Persediaan:** item di-scope unit; request memiliki reviewer dan approved quantity; transaksi mencatat jenis pergerakan, unit, request atau detail SPJ. Restrict delete melindungi data ledger.
- **Perencanaan:** dokumen berhubungan ke tahun dan fase; upload dan tugas dibatasi role Perencana/Super Admin.
- **Integrasi internal:** RKBU → pagu/workflow → usulan belanja → SPJ/pengadaan → persediaan/aset; master pengguna/posisi mempengaruhi approval; pendapatan dan ikhtisar RBA mengalir ke laporan.
- **Eksternal:** tidak ditemukan bukti definitif API pihak ketiga dari pemindaian statis; penggunaan ekspor/impor spreadsheet dan PDF diketahui. Integrasi SIPD, SSO, notifikasi eksternal: **Belum diketahui**.

Validasi eksplisit yang tampak: autentikasi; cek role; fase tahun aktif; assignment dan otorisasi pagu; UUID pada beberapa route; status penerimaan; kuantitas approved; upload/import. Detail batas file, format, MIME, angka, tanggal, duplikasi, dan pesan validasi berbeda per form dan perlu diekstrak lebih lanjut untuk spesifikasi implementasi.

## 6. Antarmuka dan navigasi

Direktori view menunjukkan halaman: `dashboard`, `portal`, `login`, `profile`, `rkbu`, `validasi_usulan_belanja`, `usulan_belanja`, `rekap_usulan`, `usulan_spj`, `master_spj`, `pengadaan`, `workflow`, `master_backend`, `perencanaan`, `asset`, `asset_module`, `persediaan`, `pendapatan`, `rba_ikhtisar`, `components`, layouts dan partials.

- **Dashboard:** ringkasan, monitoring anggaran, realisasi bulanan, grafik RBA. Indikator, filter default, dan sumber angka harus dicocokkan dengan query controller.
- **Form input:** CRUD master memakai halaman/modal; RKBU mempunyai form terpisah per kategori, import template dan submit tunggal/bulk; usulan memiliki pemilihan item dan rincian; dokumen pengadaan menggunakan upload.
- **Tabel/laporan:** daftar dengan pencarian/filter/paginasi (termasuk route data), rekap dan ekspor, serta keluaran PDF untuk RKBU/RBA/RKA/SPJ/KIR. Detail kolom dan format adalah per view/controller.
- **Navigasi:** struktur `layouts`, `partials`, `master_backend` dan role/phase menu. Route aplikasi dilindungi group `auth`; route perencanaan memakai checkRole; route RKBU memakai `EnforceRkbuPhaseAccess`.
- **Komponen UI:** Blade, partials, View Components (`Breadcrumb`, `ActionButtons`), modal, form/table, kemungkinan JavaScript plugin. Paket frontend dan plugin aktif perlu inventaris package lock; nama komponen visual spesifik **Belum diketahui**.

## 7. Database

Mayoritas tabel memakai UUID dan relasi Eloquent. Foreign key yang tertulis pada migration adalah relasi fisik; relasi yang hanya dipakai di model/controller mungkin tidak punya constraint fisik. Rincian kolom adalah gabungan seluruh migration historis; tabel perlu dibaca sebagai schema akhir setelah urutan migration berhasil dijalankan.

### 7.1 Kelompok tabel dan dictionary ringkas

**PK** di bawah adalah pola utama yang didefinisikan; sejumlah tabel memakai nama PK legacy, bukan `id`.

| Kelompok | Tabel (PK utama) | Jenis |
|---|---|---|
| Identitas & organisasi | `users(id)`, `roles(id)`, `role_user(user_id,role_id)`, `units(id)`, `positions(id)`, `position_assignments(id)`, `fases(id)`, `tahun_anggarans(id)` | master/relasi |
| Parameter & anggaran | `anggarans(id_anggaran)`, `tanggal_perencanaans(id_tanggal_perencanaan)`, `komponens(id_komponen)`, `uraian_satus(id_uraian_1)`, `uraian_duas(id_uraian_2)`, `ppn(id_ppn)`, `judul_headers(id_judul_header)`, `gambar_logins(id_gambar_login)`, `status_validasis(id_status_validasi)`, `status_validasi_rkas(id_status_validasi_rka)`, `target_sps(id_target_sps)`, `pagu_anggarans(id)`, `pagu_anggaran_histories(id)`, `pagu_subkategori_rkbus(id)`, `pagu_subkategori_rkbu_histories(id)` | master/histori |
| Master klasifikasi | `programs(id_program)`, `aktivitas(id_aktivitas)`, `kegiatans(id_kegiatan)`, `sub_kegiatans(id_sub_kegiatan)`, `sumber_danas(id_sumber_dana)`, `jenis_belanjas(id_jenis_belanja)`, `kategori_rkbus(id_kategori_rkbu)`, `jenis_kategori_rkbus(id_jenis_kategori_rkbu)`, `obyek_belanjas(id_obyek_belanja)`, `rekening_belanjas(id_kode_rekening_belanja)`, `kategori_rekenings(id_kategori_rekening)`, `sub_kategori_rekenings(id_sub_kategori_rekening)`, `sub_kategori_rkbus(id_sub_kategori_rkbu)` | master |
| RKBU | `rkbus(id)`, `rkbu_details(id)`, `rkbu_detail_barjass(id)`, `rkbu_detail_modals(id)`, `rkbu_detail_modal_alkes(id)`, `rkbu_detail_persediaans(id)`, `rkbu_detail_pegawais(id)`, `dokumen_rkbus(id)`, `rkbu_histories(id)`, `rkbu_edit_histories(id)` | transaksi/detail/audit |
| Approval | `validator_roles(id)`, `user_validator_roles(id)`, `pptk_kategoris(id)`, `position_sub_kategori_rkbus(id)`, `workflows(id)`, `workflow_steps(id)`, `workflow_step_sub_kategori(id)`, `workflow_step_sub_kategori_rkbu(id)`, `workflow_step_validator_roles(id)`, `workflow_instances(id)`, `approvals(id)`, `approval_logs(id)` | konfigurasi/transaksi |
| Usulan & SPJ | `usulan_belanjas(id)`, `usulan_belanja_items(id)`, `usulan_belanja_edit_histories(id)`, `spjs(id)`, `spj_details(id)`, `master_spjs(id)`, `perusahaans(id_perusahaan)`, `master_spj_payment_transactions(id)`, `spj_barang_datang(id)`, `pengadaan_workflow_approvals(id)`, `pengadaan_workflow_logs(id)`, `sub_kategori_pendukung_ppk(id)` | transaksi/audit |
| Perencanaan | `tugas_perencanaan(id)`, `dokumen_perencanaans(id)` | transaksi/dokumen |
| Persediaan | `persediaan_items(id)`, `persediaan_requests(id)`, `persediaan_transactions(id)` | master/transaksi |
| Aset | `assets(id_asset)`, `asset_histories(id)`, `penempatans(id)` | transaksi/master/histori |
| Pendapatan | `rekening_pendapatans(id)`, `target_pendapatans(id)`, `target_pendapatan_histories(id)`, `realisasi_pendapatans(id)` | master/transaksi/audit |
| Ikhtisar | `rba_ikhtisar_items(id)`, `rba_ikhtisar_mappings(id)`, `rba_ikhtisar_realisasis(id)` | master/pemetaan/transaksi |

Tabel tambahan yang dibuat migration status-validasi dan tabel legacy tercantum di dictionary. Total nama tabel yang dibuat eksplisit di migration saat analisis: **73**. `Schema::table` menambah/mengubah tabel dan tidak dihitung sebagai tabel baru.

### 7.2 ERD tingkat domain

```mermaid
erDiagram
  UNITS ||--o{ USERS : memiliki
  POSITIONS ||--o{ USERS : menjabat
  USERS }o--o{ ROLES : role_user
  POSITIONS ||--o{ POSITION_ASSIGNMENTS : ditugaskan
  TAHUN_ANGGARANS ||--o{ RKBUS : membatasi
  UNITS ||--o{ RKBUS : lingkup_unit
  RKBUS ||--o{ RKBU_DETAIL_BARJASS : rincian
  RKBUS ||--o{ RKBU_DETAIL_MODALS : rincian
  RKBUS ||--o{ RKBU_DETAIL_MODAL_ALKES : rincian
  RKBUS ||--o{ RKBU_DETAIL_PERSEDIAANS : rincian
  RKBUS ||--o{ RKBU_DETAIL_PEGAWAIS : rincian
  SUB_KATEGORI_RKBUS ||--o{ RKBUS : klasifikasi
  WORKFLOWS ||--o{ WORKFLOW_STEPS : mengurutkan
  WORKFLOW_INSTANCES ||--o{ APPROVALS : menghasilkan
  USERS ||--o{ APPROVALS : memutuskan
  RKBUS ||--o{ USULAN_BELANJAS : sumber_kebutuhan
  USULAN_BELANJAS ||--o{ USULAN_BELANJA_ITEMS : terdiri
  USULAN_BELANJAS ||--o{ SPJS : ditindaklanjuti
  SPJS ||--o{ SPJ_DETAILS : memiliki
  SPJS ||--o{ PENGADAAN_WORKFLOW_LOGS : tahapan
  SPJ_DETAILS ||--o{ PERSEDIAAN_TRANSACTIONS : dapat_diterima
  PERSEDIAAN_ITEMS ||--o{ PERSEDIAAN_TRANSACTIONS : ledger
  PERSEDIAAN_ITEMS ||--o{ PERSEDIAAN_REQUESTS : diminta
  TAHUN_ANGGARANS ||--o{ TARGET_PENDAPATANS : target
  TARGET_PENDAPATANS ||--o{ REALISASI_PENDAPATANS : realisasi
```

Diagram domain; nama relasi dan optionality tertentu harus dicocokkan dengan migration/model. Tidak semua FK mempunyai constraint fisik.

### 7.3 Potensi inkonsistensi / risiko skema

- ID dan nama tabel/kolom legacy beragam (PK `id_*`, UUID `id`, nama plural tidak konsisten); mapping Eloquent perlu eksplisit.
- Beberapa relasi terlihat berupa UUID tanpa FK DB atau sengaja `nullOnDelete`; risiko orphan dan audit identitas berubah.
- Skema tumbuh dari migration panjang dan berulang; ada timestamp bersamaan/urutan akhir yang dapat mengubah reproducibility. Pastikan clean install dapat migrasi pada engine target.
- `rkbu_details` generik berdampingan dengan lima detail per kategori; perlu verifikasi apakah tabel masih aktif atau peninggalan.
- Ada keluarga SPJ legacy (`master_spjs`, `spjs`, master setting) dan alur SPJ usulan; batas pemakaian dan sumber kebenaran pembayaran perlu dipastikan.
- Snapshot item usulan dan detail live RKBU dapat berbeda setelah perubahan RKBU; definisikan kapan snapshot menjadi sumber resmi.
- `role_user` pivot PK komposit, tetapi workflow juga bergantung position/validator-role; akses yang tumpang tindih berisiko inkonsisten.
- Saldo persediaan dapat disimpan di item sekaligus dihitung dari transaksi (periksa model); rekonsiliasi ledger diperlukan.
- Nilai enum/status yang ditambahkan lintas migration berpotensi tidak sinkron dengan status di controller dan UI.
- FK cascade pada data transaksi/histori berpotensi menghapus jejak audit saat parent dihapus; kebijakan retensi perlu konfirmasi.

## 8. Use case dan activity diagram

```mermaid
flowchart LR
  A[Operator unit] --> U1((Kelola RKBU))
  V[Validator / posisi] --> U2((Validasi RKBU atau RKA))
  A --> U3((Buat dan ajukan usulan belanja))
  V --> U4((Validasi usulan))
  P[Admin Pengadaan / Pendukung PPK] --> U5((Proses SPJ dan dokumen pengadaan))
  G[Pengurus Barang] --> U6((Terima barang dan kelola stok))
  G --> U7((Catat aset dan penempatan))
  B[Bendahara] --> U8((Kelola target dan realisasi pendapatan))
  S[Super Admin / Administrator] --> U9((Kelola master, pagu dan workflow))
  R[Viewer / pengguna berwenang] --> U10((Lihat dashboard dan laporan))
```

```mermaid
flowchart TD
  A([Mulai]) --> B[Siapkan tahun, fase, master, pagu, workflow]
  B --> C[Operator isi RKBU sesuai kategori]
  C --> D{Aturan fase, akses dan pagu lolos?}
  D -- Tidak --> E[Perbaiki data / lapor penolakan]
  E --> C
  D -- Ya --> F[Ajukan RKBU]
  F --> G[Validator meninjau]
  G --> H{Keputusan}
  H -- Revisi --> C
  H -- Tolak --> I([Selesai: ditolak])
  H -- Setuju --> J[Pengusul membuat dan mengajukan usulan]
  J --> K[Validasi usulan]
  K --> L{Disetujui?}
  L -- Tidak --> J
  L -- Ya --> M[Buat SPJ, proses pengadaan dan dokumen]
  M --> N[Catat penerimaan, pembayaran, persediaan/aset]
  N --> O([Selesai dan tersedia di laporan])
```

## 9. SRS ringkas

### Tujuan dan lingkup

Sistem mengelola siklus perencanaan anggaran sampai realisasi/pelaporan, dengan akses berbasis user, role, unit, posisi, fase dan pagu. Modul lama yang terdaftar pada katalog §2 harus dipertahankan.

### Kebutuhan fungsional

FR-01 autentikasi dan profil; FR-02 kelola user/unit/role/posisi; FR-03 kelola tahun/fase/jadwal; FR-04 kelola parameter dan master kode rekening/RKBU; FR-05 kelola pagu dan histori; FR-06 susun RKBU per kategori, import, submit dan cetak; FR-07 validasi bertahap RKBU/RKA dengan revisi/tolak/setuju dan audit; FR-08 kelola tugas/dokumen perencanaan; FR-09 kelola usulan, item, histori, validasi, rekap/export/print; FR-10 bentuk/proses SPJ dan tahapan pengadaan; FR-11 kelola penerimaan, pembayaran dan dokumen; FR-12 kelola item/request/transaksi persediaan; FR-13 kelola aset/penempatan/riwayat/laporan; FR-14 kelola target/realisasi pendapatan; FR-15 mapping dan realisasi ikhtisar RBA; FR-16 dashboard, monitoring, laporan dan PDF/Excel.

### Kebutuhan non-fungsional (yang dapat disimpulkan)

- NFR-01 gunakan Laravel dan Blade sesuai lingkungan sistem; versi PHP/Laravel target rebuild perlu dipastikan dari `composer.json`.
- NFR-02 lindungi semua area internal dengan autentikasi, CSRF dan otorisasi server-side; jangan hanya menyembunyikan tombol.
- NFR-03 simpan identitas UUID dan integritas referensial konsisten; operasi keuangan multi-tabel memakai transaksi DB.
- NFR-04 catat siapa/kapan/keputusan perubahan untuk approval, pagu dan transaksi yang memiliki audit trail.
- NFR-05 ekspor dan PDF harus menjaga filter/tahun/unit dan konsistensi jumlah dengan layar.
- NFR-06 file upload harus divalidasi, disimpan aman dan diotorisasi saat diunduh.
- NFR-07 UI responsif, berbahasa Indonesia, mudah digunakan untuk tabel/form padat; detail aksesibilitas belum diketahui.
- NFR-08 performa, ketersediaan, backup, retensi, enkripsi, RPO/RTO, volume data dan target browser: **Belum diketahui**; tetapkan bersama pemilik sistem.

## 10. Functional specification & skenario uji penerimaan

Untuk setiap FR, skenario minimum:

| FR | Skenario berhasil | Skenario penolakan/batas |
|---|---|---|
| 01–02 | Login valid; admin membuat user, menetapkan unit/role/posisi | Kredensial salah; user tanpa hak mengakses fungsi admin |
| 03–05 | Aktifkan tahun/fase; simpan master/pagu dan tampilkan histori | Tahun tidak aktif/fase salah; nilai pagu melebihi aturan; hapus master yang direferensikan |
| 06 | Buat masing-masing kategori RKBU, submit dan impor template valid | Field wajib kosong, data impor salah format, pagu/assignment tidak cukup |
| 07 | Validator yang ditugaskan memberi keputusan dan log tampil | User bukan validator; keputusan ganda/di luar urutan; revisi tanpa alasan jika diwajibkan |
| 08 | Perencana membuat tugas dan upload dokumen untuk fase/tahun | Role tidak berhak, file invalid, dokumen tahun/fase tidak cocok |
| 09 | Buat usulan dengan beberapa item, ajukan, ekspor dan cetak | Item bukan milik/eligible, kuantitas/harga invalid, pengajuan status tidak tepat |
| 10–11 | SPJ dari usulan, simpan dokumen, penerimaan parsial dan pembayaran bulanan | Volume terima melampaui pesanan; dokumen tidak valid; akses tahap salah |
| 12 | Request persediaan, disetujui sebagian, diambil, saldo ledger berubah tepat | Stok tidak cukup, jumlah negatif/melebihi sisa, duplikasi proses |
| 13 | Catat aset, penempatan dan tampilkan KIR/riwayat | Kode aset duplikat, unit tak valid, hapus aset yang sudah bertransaksi |
| 14–15 | Buat target/realisasi dan mapping ikhtisar per tahun | Target ganda yang dilarang, nilai/akun tidak valid, realisasi melebihi batas bila berlaku |
| 16 | Filter dashboard/laporan per tahun/unit; PDF/Excel sesuai hasil | Tanpa hak melihat unit lain; filter tidak valid; hasil ekspor tidak sama dengan daftar |

Skenario di atas adalah rancangan uji berdasarkan fitur yang ditemukan, bukan klaim bahwa semua aturan detail sudah diketahui. Setiap fitur CRUD dan alur persetujuan perlu skenario create/read/update/delete, otorisasi, validasi, konflik konkurensi, dan rollback transaksi.

## 11. MASTER PROMPT untuk AI Coding Agent

```text
Anda adalah tim analis sistem, arsitek, database architect, Laravel developer, dan QA. Bangun ulang aplikasi Sipenguin menggunakan Laravel dengan mempertahankan semua fitur dan aturan bisnis dari aplikasi lama. Sumber kebenaran adalah repository lama dan dokumen Reverse Engineering ini. Jangan menambah fitur bisnis yang tidak ditemukan. Jika perilaku belum diketahui, tandai sebagai OPEN QUESTION dan jangan mengarang jawabannya.

WAJIB SEBELUM IMPLEMENTASI
1. Inventarisasi route, controller, model, migration, Blade, middleware, seeder dan laporan pada repository sumber. Cocokkan hasilnya dengan dokumen ini; laporkan selisih dan tabel/fitur yang belum terpetakan.
2. Minta/siapkan walkthrough pemilik proses untuk status approval, perhitungan pagu, aturan volume/harga/pajak, lifecycle SPJ, pembayaran, persediaan, pemetaan role, dan integrasi. Jangan mengasumsikan nilai yang tidak dibuktikan kode/data.
3. Pertahankan role seeder dan role tambahan yang benar-benar ada di data produksi. Pisahkan role, posisi, unit, fase, validator-role dan assignment. Otorisasi wajib server-side.

ARSITEKTUR DAN DATA
- Gunakan Laravel sesuai versi kompatibel repository/lingkungan; pertahankan Blade dan bahasa Indonesia bila tidak ada keputusan migrasi UI.
- Rancang modul: autentikasi/profil; organisasi dan role; konfigurasi tahun/fase/master/pagu; RKBU per jenis; workflow/approval; dokumen perencanaan; usulan belanja; pengadaan/SPJ; persediaan; aset; pendapatan; ikhtisar RBA; dashboard/laporan.
- Susun ERD dan kamus data sebelum migration. Gunakan UUID secara konsisten, FK/index/unique constraints sesuai aturan bisnis; jelaskan keputusan untuk relasi polymorphic/legacy. Jangan menghapus tabel/kolom/fitur yang belum dibuktikan tidak digunakan.
- Pertahankan audit history, snapshot spesifikasi/harga, volume split, status penerimaan, tahapan pengadaan, pembayaran per bulan, dan ledger persediaan jika dikonfirmasi sebagai perilaku aktif.
- Gunakan transaksi DB untuk perubahan multi-entitas keuangan/workflow. Simpan file dengan validasi dan otorisasi unduh.
- Jaga laporan, ekspor, impor template, print/PDF, filter tahun/unit dan angka agar konsisten.

URUTAN IMPLEMENTASI
Fase 0: gap analysis, daftar pertanyaan, peta route/menu/fitur lama-ke-baru, ERD final, state transition matrix, permission matrix, definisi migrasi data.
Fase 1: fondasi, autentikasi, unit/user/role/posisi, tahun/fase, master parameter.
Fase 2: master klasifikasi RKBU, pagu dan histori.
Fase 3: seluruh jenis RKBU, impor, submit, validasi RKBU/RKA dan audit.
Fase 4: tugas/dokumen perencanaan dan ikhtisar RBA.
Fase 5: usulan belanja, item, workflow validasi, histori, rekap/export/print.
Fase 6: SPJ, pengadaan, dokumen, penerimaan parsial, pembayaran dan laporan.
Fase 7: persediaan, aset, penempatan, pendapatan.
Fase 8: dashboard/laporan lintas modul, migrasi data, rekonsiliasi dan hardening.
Jangan lanjut melewati pertanyaan yang memengaruhi integritas saldo/approval; buat asumsi terdokumentasi hanya setelah persetujuan pemilik proses.

PERSYARATAN SETIAP FITUR
- Implementasikan alur normal, revisi, penolakan, batas pagu, lintas unit, fase/tahun, pengguna tanpa izin, input invalid, duplikasi, concurrency dan rollback.
- Berikan skenario pengujian otomatis untuk happy path, validasi, akses negatif, transisi status, audit log, dan integritas relasi. Tambahkan data factory/seed yang tidak memakai data pribadi produksi.
- Untuk import/ekspor, uji file valid/invalid, baris gagal, pesan kesalahan dan kesetaraan hasil dengan layar.
- Untuk laporan/PDF, uji filter, total, pagination dan isi terhadap query sumber.
- Jangan menyatakan selesai sebelum setiap fitur lama dipetakan ke implementasi atau dicatat sebagai OPEN QUESTION yang disetujui.

DELIVERABLE SETIAP FASE
1. Daftar fitur dan route yang dibuat; 2. migration/ERD dan keputusan skema; 3. role-permission matrix; 4. screenshot/penjelasan form dan laporan; 5. skenario serta hasil uji; 6. isu terbuka dan risiko; 7. instruksi migrasi data dan rollback.

Mulai dengan analisis repository dan gap list, tanpa mengubah source sampai peta fitur, skema, hak akses, dan pertanyaan bisnis tersedia untuk ditinjau. Setelah itu implementasikan bertahap, jangan menghapus perilaku lama dan jangan menyamarkan informasi yang belum diketahui.
```

## 12. Referensi internal untuk audit lanjutan

Mulai dari `routes/web.php`; audit middleware `CheckRole`, `CheckFase`, `EnforceRkbuPhaseAccess`; layanan `PaguAnggaranService`; controller per modul; seluruh migration; model relation; dan Blade terkait. Verifikasi akhir wajib memakai database staging hasil migration bersih serta walkthrough role nyata. Dokumen ini disusun dari artefak kode, bukan sebagai pengganti persetujuan pemilik proses.
