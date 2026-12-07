<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\MyProfileController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\MonitoringAnggaranController;
use App\Http\Controllers\Dashboard\LaporanRealisasiBulananController;
use App\Http\Controllers\MasterBackend\SettingInput\AnggaranController;
use App\Http\Controllers\MasterBackend\SettingInput\JudulHeaderController;
use App\Http\Controllers\MasterBackend\SettingInput\KomponenController;
use App\Http\Controllers\MasterBackend\SettingInput\PpnController;
use App\Http\Controllers\MasterBackend\SettingInput\PenempatanController;
use App\Http\Controllers\MasterBackend\SettingInput\PaguAnggaranController;
use App\Http\Controllers\MasterBackend\SettingInput\PaguSubkategoriRkbuController;
use App\Http\Controllers\MasterBackend\SettingInput\TahunAnggaranController;
use App\Http\Controllers\MasterBackend\SettingInput\TanggalPerencanaController;
use App\Http\Controllers\MasterBackend\SettingInput\TargetSpsController;
use App\Http\Controllers\MasterBackend\SettingInput\UraianDuaController;
use App\Http\Controllers\MasterBackend\SettingInput\UraianSatuController;
use App\Http\Controllers\MasterBackend\SettingRkbu\AktivitasController;
use App\Http\Controllers\MasterBackend\SettingRkbu\JenisBelanjaController;
use App\Http\Controllers\MasterBackend\SettingRkbu\JenisKategoriRkbuController;
use App\Http\Controllers\MasterBackend\SettingRkbu\KategoriRekeningController;
use App\Http\Controllers\MasterBackend\SettingRkbu\KategoriRkbuController;
use App\Http\Controllers\MasterBackend\SettingRkbu\KegiatanController;
use App\Http\Controllers\MasterBackend\SettingRkbu\ObyekBelanjaController;
use App\Http\Controllers\MasterBackend\SettingRkbu\ProgramController;
use App\Http\Controllers\MasterBackend\SettingRkbu\RekeningBelanjaController;
use App\Http\Controllers\MasterBackend\SettingRkbu\SubKategoriRekeningController;
use App\Http\Controllers\MasterBackend\SettingRkbu\SubKategoriRkbuController;
use App\Http\Controllers\MasterBackend\SettingRkbu\SubKegiatanController;
use App\Http\Controllers\MasterBackend\SettingRkbu\SumberDanaController;
use App\Http\Controllers\MasterBackend\SettingUser\FaseController;
use App\Http\Controllers\MasterBackend\SettingUser\PositionAssignmentController;
use App\Http\Controllers\MasterBackend\SettingUser\PositionController;
use App\Http\Controllers\MasterBackend\SettingUser\RoleController;
use App\Http\Controllers\MasterBackend\SettingUser\RoleUserController;
use App\Http\Controllers\MasterBackend\SettingUser\UnitController;
use App\Http\Controllers\MasterBackend\UserProfil\UserController;
use App\Http\Controllers\MasterBackend\UserProfil\UserPptkController;
use App\Http\Controllers\MasterBackend\ValidatorRole\UserValidatorRoleController;
use App\Http\Controllers\MasterBackend\ValidatorRole\ValidatorRoleController;
use App\Http\Controllers\Rkbu\Approval\ApprovalRkbuController;
use App\Http\Controllers\Rkbu\RkbuBarjasController;
use App\Http\Controllers\Rkbu\RkbuController;
use App\Http\Controllers\Rkbu\RkbuModalAlkesController;
use App\Http\Controllers\Rkbu\RkbuModalKantorController;
use App\Http\Controllers\Rkbu\RkbuModuleController;
use App\Http\Controllers\Rkbu\RkbuPersediaanController;
use App\Http\Controllers\Rkbu\RkbuBulkImportController;
use App\Http\Middleware\EnforceRkbuPhaseAccess;
use App\Http\Controllers\UsulanBelanja\UsulanBelanjaController;
use App\Http\Controllers\UsulanBelanja\UsulanBelanjaHistoryController;
use App\Http\Controllers\UsulanBelanja\SpjUsulanBelanjaController;
use App\Http\Controllers\UsulanBelanja\PengadaanWorkflowController;
use App\Http\Controllers\UsulanBelanja\ValidasiUsulanBelanjaController;
use App\Http\Controllers\Assets\AssetModuleController;
use App\Http\Controllers\Assets\AssetImportController;
use App\Http\Controllers\Persediaan\PersediaanInventoryController;
use App\Http\Controllers\Pendapatan\PendapatanController;
use App\Http\Controllers\RbaIkhtisarController;
use App\Http\Controllers\Perencanaan\TugasPerencanaanController;
use App\Http\Controllers\Perencanaan\DokumenPerencanaanController;
use App\Http\Controllers\Pengadaan\PerusahaanController;
use App\Http\Controllers\WorkFlow\ApprovalController;
use App\Http\Controllers\WorkFlow\PositionSubKategoriRkbuController;
use App\Http\Controllers\WorkFlow\PptkKategoriController;
use App\Http\Controllers\WorkFlow\WorkflowApprovalController;
use App\Http\Controllers\WorkFlow\RkbuEditHistoryController;
use App\Http\Controllers\WorkFlow\WorkflowController;
use App\Http\Controllers\WorkFlow\WorkflowStepController;
use App\Http\Controllers\WorkFlow\WorkflowStepPptkController;
use App\Http\Controllers\WorkFlow\WorkflowStepSubKategoriRkbuController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function () {
    Route::get('/', function () {
        return redirect()->route('login.form');
    });
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login.form');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/asset/scan/{id}', [AssetModuleController::class, 'scan'])->name('asset.scan');
Route::get('/asset/qr/{id}', [AssetModuleController::class, 'qrImage'])->name('asset.qr');

Route::middleware('auth')->group(function () {
    Route::get('/my-profile', [MyProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/my-profile', [MyProfileController::class, 'update'])->name('profile.update');
    Route::view('/modul', 'portal.index')->name('module-portal');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::prefix('perencanaan/tugas')->name('perencanaan.tugas.')->middleware('checkRole:Perencana,Super Admin')->controller(TugasPerencanaanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/laporan/{month}', 'report')->where('month', '\\d{4}-\\d{2}')->name('report');
        Route::get('/laporan/{month}/pdf', 'downloadReport')->where('month', '\\d{4}-\\d{2}')->name('report.download');
        Route::post('/', 'store')->name('store');
        Route::put('/{task}', 'update')->name('update');
        Route::delete('/{task}', 'destroy')->name('destroy');
    });
    Route::prefix('perencanaan/dokumen')->name('perencanaan.dokumen.')->middleware('checkRole:Perencana,Super Admin')->controller(DokumenPerencanaanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{dokumen}', 'update')->name('update');
        Route::delete('/{dokumen}', 'destroy')->name('destroy');
        Route::get('/{dokumen}/file', 'download')->name('download');
    });
    Route::prefix('asset')->name('asset-module.')->controller(AssetModuleController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/history', 'historyIndex')->name('history');
        Route::get('/manual/create', 'manualCreate')->name('manual-create');
        Route::post('/manual', 'manualStore')->name('manual-store');
        Route::post('/print-qr', 'printQrCodes')->name('print-qr');
        Route::post('/{id}/reclass-proposal', 'proposeDeletion')->name('reclass-proposal');
        Route::get('/source/{spjDetail}/register', 'create')->name('create');
        Route::post('/source/{spjDetail}/register', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::get('/{id}', 'show')->name('show');
    });
    Route::get('/asset/import-template', [AssetImportController::class, 'template'])->name('asset-module.import-template');
    Route::post('/asset/import', [AssetImportController::class, 'import'])->name('asset-module.import');
    Route::prefix('persediaan-inventory')->name('persediaan.inventory.')->controller(PersediaanInventoryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/barang-masuk', 'barangMasuk')->name('barang-masuk');
        Route::get('/stok', 'stok')->name('stok');
        Route::get('/stok/pdf', 'stockPdf')->name('stok-pdf');
        Route::get('/stok/kartu/cetak', 'stockCardsPrint')->name('stok-kartu-filter');
        Route::get('/stok/{id}/kartu', 'stockCardPrint')->name('stok-kartu');
        Route::get('/permintaan', 'permintaan')->name('permintaan');
        Route::get('/permintaan/barang', 'searchRequestableItems')->name('request-items');
        Route::get('/stok-opname', 'stokOpname')->name('opname');
        Route::get('/laporan', 'laporan')->name('laporan');
        Route::post('/barang-masuk', 'receive')->name('receive');
        Route::post('/barang-masuk/non-usulan', 'receiveExternal')->name('receive-external');
        Route::post('/permintaan', 'requestIssue')->name('request');
        Route::post('/permintaan/{id}/setujui', 'approveRequest')->name('approve');
        Route::post('/permintaan/{id}/tolak', 'rejectRequest')->name('reject');
        Route::post('/permintaan/{id}/terima', 'confirmPickup')->name('pickup');
        Route::post('/stok/{id}/opname', 'stocktake')->name('stocktake');
    });
    Route::prefix('pendapatan')->name('pendapatan.')->controller(PendapatanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::middleware('checkRole:Super Admin,Bendahara')->group(function () {
            Route::post('/rekening', 'saveAccount')->name('rekening.save');
            Route::put('/rekening/{id}', 'updateAccount')->name('rekening.update');
            Route::post('/target', 'saveTarget')->name('target.save');
            Route::put('/target/{id}', 'updateTarget')->name('target.update');
            Route::post('/realisasi', 'saveRealization')->name('realisasi.save');
            Route::put('/realisasi/{id}', 'updateRealization')->name('realisasi.update');
        });
    });
    Route::get('/monitoring-anggaran/blud', [MonitoringAnggaranController::class, 'blud'])->name('monitoring-anggaran.blud');
    Route::get('/monitoring-anggaran/keseluruhan', [MonitoringAnggaranController::class, 'keseluruhan'])->name('monitoring-anggaran.keseluruhan');
    Route::get('/monitoring-anggaran/laporan-bulanan', LaporanRealisasiBulananController::class)->name('monitoring-anggaran.laporan-bulanan');
    Route::get('/rba-ikhtisar', [RbaIkhtisarController::class, 'index'])->name('rba-ikhtisar.index');
    Route::get('/setting-input/rba-ikhtisar', [RbaIkhtisarController::class, 'mappings'])->name('rba-ikhtisar.mappings');
    Route::get('/setting-input/rba-ikhtisar/{item}/mapping', [RbaIkhtisarController::class, 'editMapping'])->name('rba-ikhtisar.mapping.edit');
    Route::put('/setting-input/rba-ikhtisar/{item}/mapping', [RbaIkhtisarController::class, 'updateMappings'])->name('rba-ikhtisar.mapping.update');
    Route::put('/setting-input/rba-ikhtisar/{item}/realisasi', [RbaIkhtisarController::class, 'saveRealisasi'])->name('rba-ikhtisar.realisasi.save');
    Route::resource('perusahaans', PerusahaanController::class);
    Route::prefix('setting-user')->group(function () {
        Route::resource('fases', FaseController::class);
        Route::resource('units', UnitController::class);
        Route::resource('positions', PositionController::class);
        Route::resource('position_assignments', PositionAssignmentController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('roles', RoleController::class);
        Route::get('role-user', [RoleUserController::class, 'index'])->name('role_user.index');
        Route::post('role-user/assign', [RoleUserController::class, 'assign'])->name(
            'role_user.assign',
        );
        Route::delete('role-user/{user}/{role}', [RoleUserController::class, 'remove'])->name(
            'role_user.remove',
        );
    });

    Route::prefix('user-profil')->group(function () {
        Route::resource('users', UserController::class);
        Route::put('users/{id}/update-status', [UserController::class, 'updateStatus'])->name(
            'update.status',
        );
        // Route::resource('user-pptk', UserPptkController::class);
        Route::resource('user-validator-roles', UserValidatorRoleController::class);
        Route::resource('validator-roles', ValidatorRoleController::class);
    });

    Route::prefix('workflow')->group(function () {
        Route::resource(
            'workflow-step-sub-kategori-rkbu',
            WorkflowStepSubKategoriRkbuController::class,
        );
        Route::resource('workflows', WorkflowController::class);
        Route::resource('workflow_steps', WorkflowStepController::class);
        // Route::resource('workflow_step_pptks', WorkflowStepPptkController::class);
        Route::resource('position_sub_kategori_rkbu', PositionSubKategoriRkbuController::class);
        // Route::resource('pptk_kategori', PptkKategoriController::class);
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/approvals/{approval}', [ApprovalController::class, 'show'])->name(
            'approvals.show',
        );
        Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name(
            'approvals.approve',
        );
        Route::post('/approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name(
            'approvals.reject',
        );
    });

    Route::prefix('workflow')
        ->name('workflowapproval.')
        ->group(function () {

            Route::get('/rkbu-history', [RkbuEditHistoryController::class, 'index'])->name('rkbu-history');
            Route::get('/rkbu-history/{module}', [RkbuEditHistoryController::class, 'index'])->name('rkbu-history.module');

            Route::get(
                '/approval',
                [WorkflowApprovalController::class, 'index']
            )->name('index');

            Route::get(
                '/approval/data',
                [WorkflowApprovalController::class, 'getData']
            )->name('data');
            Route::post(
                '/approval/bulk-action',
                [WorkflowApprovalController::class, 'bulkAction']
            )->name('bulk-action');
            Route::post(
                '/approval/bulk-tagging/preview',
                [WorkflowApprovalController::class, 'previewBulkTagging']
            )->name('bulk-tagging.preview');
            Route::post(
                '/approval/bulk-tagging',
                [WorkflowApprovalController::class, 'bulkTagging']
            )->name('bulk-tagging');

            Route::get(
                '/approval/print-all',
                [WorkflowApprovalController::class, 'printAll']
            )->name('print-all');

            Route::get(
                '/approval/{id}',
                [WorkflowApprovalController::class, 'show']
            )->name('show');
            Route::get(
                '/approval/{id}/print',
                [WorkflowApprovalController::class, 'print']
            )->name('print');
            Route::post(
                '/approval/{id}/update-rkbu',
                [WorkflowApprovalController::class, 'updateRkbu']
            )->name('update-rkbu');
            Route::post(
                '/approval/{id}/approve',
                [WorkflowApprovalController::class, 'approve']
            )->name('approve');
            Route::post(
                '/approval/{id}/revision',
                [WorkflowApprovalController::class, 'revision']
            )->name('revision');

            Route::post(
                '/approval/{id}/reject',
                [WorkflowApprovalController::class, 'reject']
            )->name('reject');
        });

    Route::prefix('setting-input')->group(function () {
        Route::resource('tahun_anggarans', TahunAnggaranController::class);
        Route::resource('tanggal_perencanaans', TanggalPerencanaController::class)->except(['create', 'edit', 'show']);
        Route::get('komponens/template', [KomponenController::class, 'template'])->name('komponens.template');
        Route::post('komponens/import', [KomponenController::class, 'import'])->name('komponens.import');
        Route::resource('komponens', KomponenController::class);
        Route::resource('uraian_satus', UraianSatuController::class);
        Route::resource('uraian_duas', UraianDuaController::class);
        Route::resource('ppns', PpnController::class);
        Route::resource('judul_headers', JudulHeaderController::class);
        Route::resource('anggarans', AnggaranController::class);
        Route::resource('pagu-subkategori', PaguSubkategoriRkbuController::class)
            ->parameters(['pagu-subkategori' => 'paguSubkategori'])
            ->names('pagu_subkategori')
            ->except(['show']);
        Route::get('pagu-subkategori/{paguSubkategori}/history', [PaguSubkategoriRkbuController::class, 'history'])->name('pagu_subkategori.history');
        Route::get('pagu-anggaran/{paguAnggaran}/history', [PaguAnggaranController::class, 'history'])->name('pagu_anggaran.history');
        Route::resource('pagu-anggaran', PaguAnggaranController::class)
            ->parameters(['pagu-anggaran' => 'paguAnggaran'])
            ->names('pagu_anggaran')
            ->except(['show', 'destroy']);
        Route::resource('target_sps', TargetSpsController::class);
        Route::resource('penempatans', PenempatanController::class)->except(['create', 'edit', 'show']);
    });

    Route::prefix('setting-rkbu')->group(function () {
        Route::resource('aktivitas', AktivitasController::class);
        Route::resource('jenis_belanjas', JenisBelanjaController::class);
        Route::resource('programs', ProgramController::class);
        Route::resource('kegiatans', KegiatanController::class);
        Route::resource('sumber_danas', SumberDanaController::class);
        Route::resource('sub_kegiatans', SubKegiatanController::class);
        Route::resource('kategori_rekenings', KategoriRekeningController::class);
        Route::resource('jenis_kategori_rkbus', JenisKategoriRkbuController::class);
        Route::resource('obyek_belanjas', ObyekBelanjaController::class);
        Route::resource('kategori_rkbus', KategoriRkbuController::class);
        Route::resource('rekening_belanjas', RekeningBelanjaController::class);
        Route::resource('sub_kategori_rekenings', SubKategoriRekeningController::class);
        Route::post('sub_kategori_rkbus/import', [SubKategoriRkbuController::class, 'import'])
            ->name('sub_kategori_rkbus.import');
        Route::resource('sub_kategori_rkbus', SubKategoriRkbuController::class);
    });

    Route::prefix('usulan-belanja')->name('usulan-belanja.')
        ->group(function () {
            Route::get('/history', [UsulanBelanjaHistoryController::class, 'index'])->name('history');
            Route::get('/', [
                UsulanBelanjaController::class,
                'index',
            ])->name('index');

            Route::get('/data', [
                UsulanBelanjaController::class,
                'data',
            ])->name('data');

            Route::get('/export', [
                UsulanBelanjaController::class,
                'export',
            ])->name('export');

            Route::get('/rekap', [
                UsulanBelanjaController::class,
                'rekap',
            ])->name('rekap');

            Route::get('/rekap/export', [
                UsulanBelanjaController::class,
                'exportRekap',
            ])->name('rekap.export');

            Route::get('/rekap/{usulanBelanja}', [
                UsulanBelanjaController::class,
                'showRekap',
            ])->name('rekap.show');

            Route::get('/spj', [SpjUsulanBelanjaController::class, 'index'])
                ->name('spj.index');
            Route::get('/spj/penyedia', [SpjUsulanBelanjaController::class, 'byProvider'])
                ->name('spj.providers');
            Route::get('/spj/{spj}', [SpjUsulanBelanjaController::class, 'show'])
                ->name('spj.show');
            Route::get('/spj/{spj}/laporan', [SpjUsulanBelanjaController::class, 'report'])
                ->name('spj.report');
            Route::get('/pengadaan', [PengadaanWorkflowController::class, 'index'])
                ->name('pengadaan.index');
            Route::get('/pengadaan/{spj}', [PengadaanWorkflowController::class, 'show'])
                ->name('pengadaan.show');
            Route::get('/pengadaan/{spj}/dokumen/{document}', [PengadaanWorkflowController::class, 'document'])
                ->name('pengadaan.document');
            Route::get('/spj/{spj}/pengadaan', [PengadaanWorkflowController::class, 'panel'])
                ->name('spj.pengadaan');
            Route::post('/pengadaan/{spj}/pesanan', [PengadaanWorkflowController::class, 'storePesanan'])
                ->name('pengadaan.pesanan');
            Route::post('/pengadaan/{spj}/foto', [PengadaanWorkflowController::class, 'storeFoto'])
                ->name('pengadaan.foto');
            Route::post('/pengadaan/{spj}/validasi', [PengadaanWorkflowController::class, 'validasiBarang'])
                ->name('pengadaan.validasi');
            Route::post('/pengadaan/{spj}/bast', [PengadaanWorkflowController::class, 'storeBast'])
                ->name('pengadaan.bast');
            Route::put('/pengadaan/{spj}/bast', [PengadaanWorkflowController::class, 'updateBast'])
                ->name('pengadaan.bast.update');
            Route::post('/pengadaan/{spj}/tukar-faktur', [PengadaanWorkflowController::class, 'storeTukarFaktur'])
                ->name('pengadaan.tukar-faktur');
            Route::put('/pengadaan/{spj}/tukar-faktur', [PengadaanWorkflowController::class, 'updateTukarFaktur'])
                ->name('pengadaan.tukar-faktur.update');
            Route::post('/pengadaan/{spj}/penyerahan-dokumen', [PengadaanWorkflowController::class, 'storePenyerahanSpjAdmin'])
                ->name('pengadaan.penyerahan-dokumen');
            Route::post('/pengadaan/{spj}/lanjutan', [PengadaanWorkflowController::class, 'storeLanjutan'])
                ->name('pengadaan.lanjutan');
            Route::get('/pengadaan/penugasan/pendukung-ppk', [PengadaanWorkflowController::class, 'assignments'])
                ->name('pengadaan.assignments');
            Route::put('/pengadaan/penugasan/pendukung-ppk/{subKategori}', [PengadaanWorkflowController::class, 'updateAssignment'])
                ->name('pengadaan.assignments.update');
            Route::put('/spj/{spj}/item/{detail}', [SpjUsulanBelanjaController::class, 'updateItem'])
                ->name('spj.items.update');
            Route::post('/spj/{spj}/item', [SpjUsulanBelanjaController::class, 'addItem'])
                ->name('spj.items.add');
            Route::delete('/spj/{spj}/item/{detail}', [SpjUsulanBelanjaController::class, 'deleteItem'])
                ->name('spj.items.delete');
            Route::get('/{usulanBelanja}/spj/create', [SpjUsulanBelanjaController::class, 'create'])
                ->name('spj.create');
            Route::post('/{usulanBelanja}/spj', [SpjUsulanBelanjaController::class, 'store'])
                ->name('spj.store');

            Route::get('/{usulanBelanja}/print', [
                UsulanBelanjaController::class,
                'print',
            ])->name('print');

            Route::get('/{usulanBelanja}/print-surat-perintah', [
                UsulanBelanjaController::class,
                'printSuratPerintah',
            ])->name('print-surat-perintah');

            Route::get('/create', [
                UsulanBelanjaController::class,
                'create',
            ])->name('create');

            Route::post('/', [
                UsulanBelanjaController::class,
                'store',
            ])->name('store');

            Route::post('/{usulanBelanja}/items', [
                UsulanBelanjaController::class,
                'addItem',
            ])->name('items.store');

            Route::put('/{usulanBelanja}/items', [
                UsulanBelanjaController::class,
                'updateItems',
            ])->name('items.update');

            Route::delete('/{usulanBelanja}/items/{item}', [
                UsulanBelanjaController::class,
                'deleteItem',
            ])->name('items.destroy');

            Route::delete('/{usulanBelanja}', [
                UsulanBelanjaController::class,
                'delete',
            ])->name('destroy');

            Route::get('/validasi', [
                ValidasiUsulanBelanjaController::class,
                'index',
            ])->name('validasi.index');

            Route::get('/{usulanBelanja}', [
                UsulanBelanjaController::class,
                'show',
            ])->name('show');

            Route::post('/{usulanBelanja}/ajukan', [
                UsulanBelanjaController::class,
                'ajukan',
            ])->name('ajukan');

            Route::post('/{usulanBelanja}/validasi', [
                ValidasiUsulanBelanjaController::class,
                'proses',
            ])->name('validasi.proses');
        });

    Route::prefix('rkbu')
        ->name('rkbu.')
        ->middleware(EnforceRkbuPhaseAccess::class)
        ->group(function () {

            Route::get('/', [RkbuController::class, 'index'])
                ->name('index');
            Route::get('/barjas/print', [RkbuBarjasController::class, 'print'])
                ->name('barjas.print');
            Route::get('/barjas/template', [RkbuBulkImportController::class, 'template'])->defaults('module', 'barjas')->name('barjas.template');
            Route::post('/barjas/import', [RkbuBulkImportController::class, 'import'])->defaults('module', 'barjas')->name('barjas.import');
            Route::resource('barjas', RkbuBarjasController::class);
            Route::post('/barjas/{id}/submit', [RkbuBarjasController::class, 'submit'])
                ->name('barjas.submit');
            Route::post('/barjas/bulk-submit', [RkbuBarjasController::class, 'bulkSubmit'])
                ->name('barjas.bulk-submit');

            Route::get('/persediaan/print', [RkbuPersediaanController::class, 'print'])
                ->name('persediaan.print');
            Route::get('/persediaan/template', [RkbuPersediaanController::class, 'downloadTemplate'])
                ->name('persediaan.template');
            Route::post('/persediaan/import', [RkbuPersediaanController::class, 'import'])
                ->name('persediaan.import');
            Route::resource('persediaan', RkbuPersediaanController::class);
            Route::post('/persediaan/{id}/submit', [RkbuPersediaanController::class, 'submit'])
                ->name('persediaan.submit');
            Route::post('/persediaan/bulk-submit', [RkbuPersediaanController::class, 'bulkSubmit'])
                ->name('persediaan.bulk-submit');

            Route::get('/modal_kantor/print', [RkbuModalKantorController::class, 'print'])
                ->name('modal_kantor.print');
            Route::get('/modal_kantor/template', [RkbuBulkImportController::class, 'template'])->defaults('module', 'modal_kantor')->name('modal_kantor.template');
            Route::post('/modal_kantor/import', [RkbuBulkImportController::class, 'import'])->defaults('module', 'modal_kantor')->name('modal_kantor.import');
            Route::get('/modal_kantor/{id}/analisa/preview', [RkbuModalKantorController::class, 'previewAnalysis'])->name('modal_kantor.analysis-preview');
            Route::get('/modal_kantor/{id}/analisa', [RkbuModalKantorController::class, 'downloadAnalysis'])->name('modal_kantor.analysis-download');
            Route::resource('modal_kantor', RkbuModalKantorController::class);
            Route::post('/modal_kantor/{id}/submit', [RkbuModalKantorController::class, 'submit'])
                ->name('modal_kantor.submit');
            Route::post('/modal_kantor/bulk-submit', [RkbuModalKantorController::class, 'bulkSubmit'])
                ->name('modal_kantor.bulk-submit');

            Route::get('/modal_alkes/print', [RkbuModalAlkesController::class, 'print'])
                ->name('modal_alkes.print');
            Route::get('/modal_alkes/template', [RkbuBulkImportController::class, 'template'])->defaults('module', 'modal_alkes')->name('modal_alkes.template');
            Route::post('/modal_alkes/import', [RkbuBulkImportController::class, 'import'])->defaults('module', 'modal_alkes')->name('modal_alkes.import');
            Route::get('/modal_alkes/{id}/analisa/preview', [RkbuModalAlkesController::class, 'previewAnalysis'])->name('modal_alkes.analysis-preview');
            Route::get('/modal_alkes/{id}/analisa', [RkbuModalAlkesController::class, 'downloadAnalysis'])->name('modal_alkes.analysis-download');
            Route::resource('modal_alkes', RkbuModalAlkesController::class);
            Route::post('/modal_alkes/{id}/submit', [RkbuModalAlkesController::class, 'submit'])
                ->name('modal_alkes.submit');
            Route::post('/modal_alkes/bulk-submit', [RkbuModalAlkesController::class, 'bulkSubmit'])
                ->name('modal_alkes.bulk-submit');

            Route::post('/pegawai/{id}/submit', [RkbuModuleController::class, 'submit'])
                ->defaults('rkbuModule', 'pegawai')
                ->name('pegawai.submit');
            Route::post('/pegawai/bulk-submit', [RkbuModuleController::class, 'bulkSubmit'])
                ->defaults('rkbuModule', 'pegawai')
                ->name('pegawai.bulk-submit');
            Route::get('/pegawai/template', [RkbuBulkImportController::class, 'template'])->defaults('module', 'pegawai')->name('pegawai.template');
            Route::post('/pegawai/import', [RkbuBulkImportController::class, 'import'])->defaults('module', 'pegawai')->name('pegawai.import');
            Route::get('/pegawai', [RkbuModuleController::class, 'index'])
                ->defaults('rkbuModule', 'pegawai')
                ->name('pegawai.index');
            Route::get('/pegawai/create', [RkbuModuleController::class, 'create'])
                ->defaults('rkbuModule', 'pegawai')
                ->name('pegawai.create');
            Route::post('/pegawai', [RkbuModuleController::class, 'store'])
                ->defaults('rkbuModule', 'pegawai')
                ->name('pegawai.store');
            Route::get('/pegawai/{id}/edit', [RkbuModuleController::class, 'edit'])
                ->defaults('rkbuModule', 'pegawai')
                ->whereUuid('id')
                ->name('pegawai.edit');
            Route::get('/pegawai/{id}', [RkbuModuleController::class, 'show'])
                ->defaults('rkbuModule', 'pegawai')
                ->whereUuid('id')
                ->name('pegawai.show');
            Route::put('/pegawai/{id}', [RkbuModuleController::class, 'update'])
                ->defaults('rkbuModule', 'pegawai')
                ->whereUuid('id')
                ->name('pegawai.update');
            Route::delete('/pegawai/{id}', [RkbuModuleController::class, 'destroy'])
                ->defaults('rkbuModule', 'pegawai')
                ->whereUuid('id')
                ->name('pegawai.destroy');
        });

    Route::prefix('approvalrkbu')->group(function () {

        Route::post(
            '/{id}/approve',
            [ApprovalRkbuController::class, 'approve']
        )
            ->name('approval.approve');

        Route::post(
            '/{id}/revision',
            [ApprovalRkbuController::class, 'revision']
        )
            ->name('approval.revision');

        Route::post(
            '/{id}/reject',
            [ApprovalRkbuController::class, 'reject']
        )
            ->name('approval.reject');
    });
});
