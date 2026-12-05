<?php

namespace App\Http\Controllers\WorkFlow;

use App\Http\Controllers\Controller;
use App\DataTables\Workflow\WorkflowApprovalDataTable;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SubKegiatan;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\MasterBackend\SettingInput\JudulHeader;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingInput\TanggalPerencana;
use App\Models\MasterBackend\SettingInput\UraianSatu;
use App\Models\MasterBackend\SettingInput\UraianDua;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuEditHistory;
use App\Support\RkbuEditHistoryPresenter;
use App\Models\WorkFlow\Approval;
use App\Models\WorkFlow\ApprovalLog;
use App\Models\WorkFlow\WorkflowStep;
use App\Services\Workflow\PositionAssignmentService;
use App\Services\Workflow\PaguAnggaranService;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class WorkflowApprovalController extends Controller
{
    private const NUMERIC_DETAIL_FIELDS = [
        'jumlah_volume',
        'bulan',
        'bulan_tmt',
        'tahun_tmt',
        'volume_1',
        'volume_2',
        'harga_satuan',
        'ppn',
        'total_anggaran',
        'rating',
        'sisa_vol_rkbu',
        'sisa_anggaran_rkbu',
        'stok',
        'rata_rata_pemakaian',
        'kebutuhan_per_bulan',
        'buffer',
        'pengadaan_sebelumnya',
        'proyeksi_sisa_stok',
        'kebutuhan_plus_buffer',
        'kebutuhan_tahun_x1',
        'rencana_pengadaan_tahun_x1',
        'gaji_pokok',
        'remunerasi',
        'koefisien_remunerasi',
        'koefisien_gaji',
        'bpjs_kesehatan',
        'bpjs_tk',
        'bpjs_jht',
        'total_gaji_pokok',
        'total_remunerasi',
        'eksisting',
        'kondisi_baik',
        'kondisi_rusak_berat',
    ];

    private const EDITABLE_PERSEDIAAN_FIELDS = [
        'nama_barang',
        'spesifikasi',
        'satuan_1',
        'stok', // Kolom stok menampung nilai sisa stok pada detail persediaan.
        'rata_rata_pemakaian',
        'pengadaan_sebelumnya',
        'kebutuhan_per_bulan',
        'buffer',
        'harga_satuan',
        'ppn',
        'rating',
        'link_ekatalog',
        'penempatan',
    ];

    private const EDITABLE_FIELDS_AFTER_USULAN = [
        'volume_1',
        'volume_2',
        'satuan_1',
        'satuan_2',
        'harga_satuan',
        'jumlah_volume',
        'total_anggaran',
        'sisa_vol_rkbu',
        'sisa_anggaran_rkbu',
        ...self::EDITABLE_PERSEDIAAN_FIELDS,
    ];

    public function index(Request $request, PaguAnggaranService $paguService)
    {
        $this->abortAdministrator();
        $module = $request->query('module', 'all');
        abort_unless(in_array($module, ['all', 'barjas', 'pegawai', 'persediaan', 'modal', 'modal-kantor', 'modal-alkes'], true), 404);
        $subKegiatans = SubKegiatan::query()->with('sumber_danas')->orderBy('kode_sub_kegiatan')->get();

        return view(
            'workflow.approval.index',
            [
                'title' => 'Approval Saya',
                'paguAccountSummary' => $paguService->accountSummary(session('tahun_anggaran_id'), $module),
                'module' => $module,
                'isSuperAdmin' => $this->isSuperAdmin(),
                'sumberDanas' => SumberDana::query()->orderBy('nama_sumber_dana')->get(),
                'subKegiatans' => $subKegiatans,
                'subKegiatanOptions' => \Illuminate\Support\Js::from($subKegiatans->map(fn ($item) => [
                    'id' => $item->id_sub_kegiatan,
                    'sourceId' => $item->id_sumber_dana,
                    'code' => $item->kode_sub_kegiatan,
                    'name' => $item->nama_sub_kegiatan,
                ])->values()),
                'subKategoris' => SubKategoriRkbu::query()
                    ->orderBy('kode_sub_kategori_rkbu')
                    ->get(),
            ]
        );
    }

    private function abortAdministrator(): void
    {
        abort_if(
            auth()->user()->hasRole('Administrator') && ! $this->isSuperAdmin(),
            403,
            'Administrator hanya dapat melihat data RKBU dan tidak dapat melakukan approval.'
        );
    }

    private function isSuperAdmin(): bool
    {
        return auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Administrator');
    }

    public function getData(Request $request)
    {
        $this->abortAdministrator();

        $isSuperAdmin = $this->isSuperAdmin();
        $assignments = $isSuperAdmin
            ? null
            : app(PositionAssignmentService::class)->getCurrentAssignments();

        return app(WorkflowApprovalDataTable::class)->render($request, $isSuperAdmin, $assignments);
    }

    public function show($id)
    {
        $this->abortAdministrator();

        $isSuperAdmin = $this->isSuperAdmin();
        $approvalQuery = $isSuperAdmin
            ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
            : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($this->currentValidatorAssignments());
        $approval = $approvalQuery->with([
            'workflowInstance.rkbu.detailBarjas',
            'workflowInstance.rkbu.detailPegawai',
            'workflowInstance.rkbu.detailPersediaan',
            'workflowInstance.rkbu.detailModal',
            'workflowInstance.rkbu.detailModalAlkes',
            'workflowInstance.rkbu.sumberDana',
            'workflowInstance.rkbu.subKegiatan',
            'workflowInstance.rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu',
            'workflowStep',
            'validatorUser',
            'validatorRole',
            'position',
            'workflowInstance.currentPosition',
        ])
            ->findOrFail($id);

        $rkbu = Rkbu::with([
            'unit',
            'tahunAnggaran',
            'sumberDana',
            'subKegiatan',
            'detailBarjas',
            'detailPegawai',
            'detailPersediaan',
            'detailModal',
            'detailModalAlkes',
            'subKategoriRkbu.kategori.jenis_kategori_rkbu',
            'workflowInstances.approvals.validatorUser',
            'workflowInstances.approvals.validatorUser.position',
            'workflowInstances.approvals.validatorUser.activeAssignment.position',
            'workflowInstances.approvals.assignment.position',
            'workflowInstances.approvals.position',
            'workflowInstances.approvals.workflowStep.position',
            'workflowInstances.approvals.workflowStep.validatorRole',
            'workflowInstances.approvals.logs.user',
            'workflowInstances.approvals.logs.position',
        ])->findOrFail(
            $approval->workflowInstance->dokumen_id
        );
        $paguService = app(PaguAnggaranService::class);
        $phaseOrder = $paguService->phaseOrder($rkbu->tahun_anggaran_id);
        $canEditRkbu = $paguService->isAdministrator()
            || ($phaseOrder === 1 && $approval->status === 'pending' && ! $isSuperAdmin);
        $canManageHeader = $canEditRkbu && $paguService->isAdministrator();
        $details = app(WorkflowApprovalDataTable::class)->detailsForRkbu($rkbu);
        $headerLocked = $details->contains(fn ($detail) => $this->isDetailLockedByUsulan($detail));
        $canEditHeader = $canManageHeader && ! $headerLocked;
        $editHistory = RkbuEditHistory::query()
            ->with('user')
            ->where('rkbu_id', $rkbu->id)
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn ($entry) => [
                'id' => $entry->id,
                'user' => $entry->user?->nama ?? '-',
                'createdAt' => $entry->created_at?->format('d-m-Y H:i'),
                'phaseOrder' => $entry->fase_urutan,
                'reason' => $entry->alasan,
                'attachmentUrl' => $entry->lampiran ? asset('storage/' . $entry->lampiran) : null,
                'before' => ['header' => $entry->header_sebelum, 'details' => $entry->detail_sebelum],
                'after' => ['header' => $entry->header_sesudah, 'details' => $entry->detail_sesudah],
                'comparisonRows' => RkbuEditHistoryPresenter::comparisonRows(
                    ['header' => $entry->header_sebelum, 'details' => $entry->detail_sebelum],
                    ['header' => $entry->header_sesudah, 'details' => $entry->detail_sesudah]
                ),
            ])->values();
        $module = app(WorkflowApprovalDataTable::class)->moduleKey($rkbu, $details);

        $detailRows = $details->map(function ($detail) use ($module, $rkbu) {
            $row = $this->approvalRow($module, $detail);
            $row['_meta'] = [
                'id' => $detail->getKey(),
                'createdAt' => $detail->created_at?->format('d-m-Y H:i:s'),
                'requester' => $rkbu->creator?->nama,
                'unit' => $rkbu->unit?->nama_unit,
                'rkbuStatus' => $rkbu->status,
            ];
            if (in_array($module, ['modal-kantor', 'modal-alkes'], true)) {
                $routeName = $module === 'modal-alkes'
                    ? 'rkbu.modal_alkes.analysis-preview'
                    : 'rkbu.modal_kantor.analysis-preview';
                $row['Preview Analisa'] = route($routeName, $detail->getKey());
            }

            return $row;
        });
        $editableDetails = $canEditRkbu
            ? $details->map(fn($detail) => [
                'id' => $detail->getKey(),
                'locked' => $this->isDetailLockedByUsulan($detail),
                'fields' => $this->editableDetailFields($detail),
            ])->values()
            : collect();
        $attachments = $details->flatMap(function ($detail) {
            return collect(range(1, 5))
                ->map(function ($number) use ($detail) {
                    $path = $detail->{'upload_file_' . $number} ?? null;

                    return $path ? [
                        'label' => 'Lampiran KAP ' . $number,
                        'url' => asset('storage/' . $path),
                    ] : null;
                })
                ->filter();
        })->values();

        $currentPosition = $approval->position
            ?? $approval->validatorUser?->position
            ?? $approval->workflowInstance?->currentPosition;
        $pengusuls = collect();
        if ($canManageHeader) {
            $pengusulQuery = User::query();
            if (auth()->user()->hasRole('Super Admin')) {
                $pengusulQuery->where(function (Builder $query) use ($rkbu) {
                    $query->where(fn (Builder $operators) => $operators
                        ->where('status_user', 'aktif')
                        ->whereHas('roles', fn (Builder $roles) => $roles->where('nama_role', 'Operator')))
                        ->orWhere('id', $rkbu->created_by);
                });
            } else {
                $pengusulQuery->where('unit_id', $rkbu->unit_id)
                    ->where(function (Builder $query) use ($rkbu) {
                        $query->where('id', $rkbu->created_by)
                            ->orWhere(fn (Builder $active) => $active->where('status_user', 'aktif')
                                ->whereHas('assignments', fn (Builder $assignment) => $assignment->where('is_active', true)
                                    ->whereDate('tanggal_mulai', '<=', today())
                                    ->where(fn (Builder $dates) => $dates->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))));
                    });
            }
            $pengusuls = $pengusulQuery
                ->with([
                    'unit',
                    'assignments' => fn ($query) => $query->with('position')->where('is_active', true)
                        ->whereDate('tanggal_mulai', '<=', today())
                        ->where(fn ($dates) => $dates->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today())),
                ])
                ->orderBy('nama')->get(['id', 'nama', 'unit_id']);
        }
        $nextStep = $approval->workflowStep
            ? WorkflowStep::query()
            ->where('workflow_id', $approval->workflowStep->workflow_id)
            ->where('step_order', '>', $approval->workflowStep->step_order)
            ->orderBy('step_order')
            ->first()
            : null;
        $nextOfficials = collect();
        if ($isSuperAdmin && $approval->status === 'pending' && $nextStep && $currentPosition) {
            $nextOfficials = $this->activeAssignmentsForWorkflowStep($nextStep, $currentPosition)
                ->map(fn($official) => [
                    'id' => $official->id,
                    'label' => $official->user->nama . ' - ' . $official->position->nama_jabatan,
                ])
                ->values();
        }

        return response()->json([
            'approval' => $approval,
            'rkbu' => $rkbu,
            'printUrl' => route('workflowapproval.print', $approval->id),
            'module' => app(WorkflowApprovalDataTable::class)->moduleLabel($rkbu, $details),
            'detailColumns' => $detailRows->isNotEmpty() ? array_values(array_filter(array_keys($detailRows->first()), fn ($column) => $column !== '_meta')) : [],
            'details' => $detailRows->values(),
            'attachments' => $attachments,
            'catatan' => $approval->catatan,
            'canApprove' => $approval->status === 'pending',
            'canEdit' => $canEditRkbu,
            'canEditHeader' => $canEditRkbu && $canEditHeader,
            'canManageHeader' => $canManageHeader,
            'canSelectAllOperators' => auth()->user()->hasRole('Super Admin'),
            'headerLocked' => $headerLocked,
            'editHistory' => $editHistory,
            'phaseOrder' => $phaseOrder,
            'canSkipShiftAttachment' => auth()->user()->hasRole('Super Admin'),
            'editableDetails' => $editableDetails,
            'uraianSatus' => $canEditRkbu
                ? UraianSatu::query()->orderBy('nama_uraian_1')->pluck('nama_uraian_1')->values()
                : collect(),
            'uraianDuas' => $canEditRkbu
                ? UraianDua::query()->orderBy('nama_uraian_2')->pluck('nama_uraian_2')->values()
                : collect(),
            'sumberDanas' => $canManageHeader
                ? SumberDana::query()->orderBy('nama_sumber_dana')->get([
                    'id_sumber_dana',
                    'nama_sumber_dana',
                ])
                : collect(),
            'subKegiatans' => $canManageHeader
                ? SubKegiatan::query()->orderBy('kode_sub_kegiatan')->get([
                    'id_sub_kegiatan',
                    'kode_sub_kegiatan',
                    'nama_sub_kegiatan',
                    'id_sumber_dana',
                ])
                : collect(),
            'subKategoris' => $canManageHeader
                ? SubKategoriRkbu::query()->whereHas('kategori', fn (Builder $query) => $query
                    ->where('id_jenis_kategori_rkbu', $rkbu->jenis_kategori_rkbu_id))
                    ->orderBy('kode_sub_kategori_rkbu')
                    ->get(['id_sub_kategori_rkbu', 'id_kategori_rkbu', 'kode_sub_kategori_rkbu', 'nama_sub_kategori_rkbu'])
                : collect(),
            'pengusuls' => $pengusuls,
            'nextOfficials' => $nextOfficials,
            'requiresNextOfficial' => $isSuperAdmin && $approval->status === 'pending' && (bool) $nextStep,
            'updateUrl' => route('workflowapproval.update-rkbu', $approval->id),
        ]);
    }

    public function print(string $id)
    {
        $this->abortAdministrator();

        $isSuperAdmin = $this->isSuperAdmin();
        $approvalQuery = $isSuperAdmin
            ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
            : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($this->currentValidatorAssignments());
        $approval = $approvalQuery->with('workflowInstance')->findOrFail($id);

        $rkbu = Rkbu::with([
            'unit',
            'tahunAnggaran',
            'creator',
            'sumberDana',
            'subKegiatan',
            'subKategoriRkbu.kategori.jenis_kategori_rkbu',
            'detailBarjas',
            'detailPegawai',
            'detailPersediaan',
            'detailModal',
            'detailModalAlkes',
            'workflowInstances.approvals.validatorUser',
            'workflowInstances.approvals.validatorUser.position',
            'workflowInstances.approvals.validatorUser.activeAssignment.position',
            'workflowInstances.approvals.assignment.position',
            'workflowInstances.approvals.position',
            'workflowInstances.approvals.workflowStep.position',
            'workflowInstances.approvals.workflowStep.validatorRole',
            'workflowInstances.approvals.logs.user',
            'workflowInstances.approvals.logs.position',
        ])->findOrFail($approval->workflowInstance->dokumen_id);

        $details = app(WorkflowApprovalDataTable::class)->detailsForRkbu($rkbu);
        $dataTable = app(WorkflowApprovalDataTable::class);
        $moduleKey = $dataTable->moduleKey($rkbu, $details);
        $module = $dataTable->moduleLabel($rkbu, $details);
        $detailColumns = $details->isNotEmpty() ? array_keys($this->approvalRow($moduleKey, $details->first())) : [];
        $detailRows = $details->map(fn ($detail) => $this->approvalRow($moduleKey, $detail));
        $attachments = $details->flatMap(function ($detail) {
            return collect(range(1, 5))->map(function ($number) use ($detail) {
                $path = $detail->{'upload_file_' . $number} ?? null;

                return $path ? [
                    'label' => 'Lampiran ' . $number,
                    'name' => basename($path),
                    'url' => asset('storage/' . $path),
                ] : null;
            })->filter();
        })->values();

        return Pdf::loadView('workflow.approval.pdf', [
            'approval' => $approval,
            'rkbu' => $rkbu,
            'module' => $module,
            'detailColumns' => $detailColumns,
            'detailRows' => $detailRows,
            'attachments' => $attachments,
            'workflowInstances' => $rkbu->workflowInstances->sortBy('created_at'),
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape')
            ->stream('approval-rkbu-' . $rkbu->nomor_rkbu . '.pdf');
    }

    public function printAll(Request $request)
    {
        $this->abortAdministrator();

        $filters = $request->validate([
            'sumber_dana_id' => ['nullable', 'string', 'max:36', $this->sourceFilterRule()],
            'sub_kegiatan_id' => ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
            'sub_kategori_rkbu_id' => ['nullable', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')],
            'print_type' => ['nullable', Rule::in(['rba', 'rkbu', 'erba', 'kertas-kerja'])],
        ]);
        $module = $request->query('module', 'all');
        abort_unless(in_array($module, ['all', 'barjas', 'pegawai', 'persediaan', 'modal', 'modal-kantor', 'modal-alkes'], true), 404);

        $printType = $filters['print_type'] ?? 'rkbu';
        $tanggalPengesahan = null;
        if (in_array($printType, ['rkbu', 'rba'], true)) {
            $tahunAnggaran = TahunAnggaran::find(session('tahun_anggaran_id'));
            if ($tahunAnggaran && $tahunAnggaran->fase_id) {
                $tanggalPengesahan = TanggalPerencana::query()
                    ->where('id_tahun_anggaran', $tahunAnggaran->id)
                    ->where('fase_id', $tahunAnggaran->fase_id)
                    ->where('status', 'aktif')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('created_at')
                    ->first();
            }
        }
        $printScope = $printType === 'erba' ? 'tagged' : 'all';
        if ($printType === 'erba' && $module === 'all') {
            $module = 'barjas';
        }
        $dataTable = app(WorkflowApprovalDataTable::class);
        $recordQuery = Rkbu::query()
            ->where('tahun_anggaran_id', session('tahun_anggaran_id'));
        if (in_array($printType, ['rba', 'kertas-kerja'], true)) {
            $recordQuery->whereHas('workflowInstance', fn ($query) => $query->where('status', 'approved'));
        }
        if ($printScope === 'tagged') {
            $recordQuery->whereNotNull('sub_kegiatan_id')->whereNotNull('sumber_dana_id');
        }
        if (! empty($filters['sumber_dana_id'])) {
            $filters['sumber_dana_id'] === '__none'
                ? $recordQuery->whereNull('sumber_dana_id')
                : $recordQuery->where('sumber_dana_id', $filters['sumber_dana_id']);
        }
        if (! empty($filters['sub_kegiatan_id'])) {
            $recordQuery->where('sub_kegiatan_id', $filters['sub_kegiatan_id']);
        }
        if (! empty($filters['sub_kategori_rkbu_id'])) {
            $recordQuery->where('sub_kategori_rkbu_id', $filters['sub_kategori_rkbu_id']);
        }
        if ($module !== 'all') {
            $dataTable->filterByModule($recordQuery, $module);
        }

        $records = $recordQuery->with([
            'unit',
            'tahunAnggaran',
            'creator',
            'sumberDana',
            'subKegiatan.kegiatan.program',
            'subKegiatan.aktivitas.program',
            'rekeningBelanja',
            'subKategoriRkbu.kategori.jenis_kategori_rkbu',
            'subKategoriRkbu.kategori.obyek_belanja',
            'subKategoriRkbu.sub_kategori_rekening.kategori_rekening',
            'jenisBelanja',
            'detailBarjas',
            'detailPegawai',
            'detailPersediaan',
            'detailModal',
            'detailModalAlkes',
            'workflowInstances.approvals.validatorUser',
            'workflowInstances.approvals.validatorUser.position',
            'workflowInstances.approvals.validatorUser.activeAssignment.position',
            'workflowInstances.approvals.assignment.position',
            'workflowInstances.approvals.position',
            'workflowInstances.approvals.workflowStep.position',
            'workflowInstances.approvals.workflowStep.validatorRole',
            'workflowInstances.approvals.logs.user',
            'workflowInstances.approvals.logs.position',
        ])->orderBy('sub_kategori_rkbu_id')->orderBy('nomor_rkbu')->get();

        $items = $records->map(function (Rkbu $rkbu) use ($dataTable) {
            $details = $dataTable->detailsForRkbu($rkbu);
            $moduleKey = $dataTable->moduleKey($rkbu, $details);
            $moduleLabel = $dataTable->moduleLabel($rkbu, $details);
            $rows = $details->map(fn ($detail) => $this->approvalRow($moduleKey, $detail));
            $attachments = $details->flatMap(function ($detail) {
                return collect(range(1, 5))->map(function ($number) use ($detail) {
                    $path = $detail->{'upload_file_' . $number} ?? null;

                    return $path ? [
                        'label' => 'Lampiran ' . $number,
                        'name' => basename($path),
                        'url' => asset('storage/' . $path),
                    ] : null;
                })->filter();
            })->values();

            return [
                'rkbu' => $rkbu,
                'module' => $moduleLabel,
                'columns' => $rows->isNotEmpty() ? array_keys($rows->first()) : [],
                'details' => $rows,
                'workflowInstances' => $rkbu->workflowInstances->sortBy('created_at'),
                'attachments' => $attachments,
            ];
        });

        $view = $printType === 'kertas-kerja'
            ? 'workflow.approval.print_kertas_kerja'
            : ($printType === 'rba'
            ? ($module === 'pegawai'
                ? 'workflow.approval.print_all_pegawai'
                : ($module === 'persediaan' ? 'workflow.approval.print_all_persediaan' : 'workflow.approval.print_all'))
            : ($printType === 'erba' && $module === 'barjas'
            ? 'workflow.approval.print_all_erba'
            : ($module === 'persediaan'
                ? 'workflow.approval.print_all_persediaan'
                : ($module === 'pegawai'
                    ? 'workflow.approval.print_all_pegawai'
                    : 'workflow.approval.print_all'))));
        $judulHeader = JudulHeader::query()->first();
        $rekeningCatalog = in_array($printType, ['kertas-kerja', 'rba'], true)
            ? \App\Models\MasterBackend\SettingRkbu\RekeningBelanja::query()
                ->orderBy('kode_rekening_belanja')
                ->get(['id_kode_rekening_belanja', 'kode_rekening_belanja', 'nama_rekening_belanja'])
            : collect();
        $headerLogo = static function (?string $path): ?string {
            if (! $path) return null;
            $fullPath = storage_path('app/public/judul_header/' . basename($path));
            if (! is_file($fullPath)) return null;
            $mime = mime_content_type($fullPath) ?: 'image/png';

            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
        };
        $pdf = Pdf::loadView($view, [
            'items' => $items,
            'filters' => $filters,
            'module' => $module,
            'judulHeader' => $judulHeader,
            'headerLogoLeft' => $printType === 'erba' || $module === 'persediaan' ? $headerLogo($judulHeader?->gambar2) : null,
            'headerLogoRight' => $printType === 'erba' || $module === 'persediaan' ? $headerLogo($judulHeader?->gambar1) : null,
            'coverLogo' => in_array($printType, ['kertas-kerja', 'rba'], true)
                ? ($headerLogo($judulHeader?->gambar2) ?? $headerLogo($judulHeader?->gambar1))
                : null,
            'printedAt' => now(),
            'tanggalPengesahan' => $tanggalPengesahan,
            'rekeningCatalog' => $rekeningCatalog,
        ])->setPaper('a4', in_array($module, ['pegawai', 'persediaan'], true) && $printType !== 'kertas-kerja' ? 'landscape' : 'portrait');
        if ($module === 'persediaan' || $module === 'pegawai' || $printType === 'erba') {
            $canvas = $pdf->getDomPDF()->getCanvas();
            $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans', 'italic');
            $canvas->page_text(25, $canvas->get_height() - 18, 'Halaman {PAGE_NUM}/{PAGE_COUNT}', $font, 8, [0, 0, 0]);
        }

        $filename = $printType === 'kertas-kerja'
            ? 'kertas-kerja-rkbu-disetujui'
            : ($printType === 'erba'
            ? ($module === 'pegawai' ? 'e-rba-pegawai' : 'e-rba-jasa')
            : ($printType === 'rba' ? 'rba-rkbu-disetujui' : 'daftar-semua-rkbu'));

        return $pdf->stream($filename . '-' . now()->format('Ymd-His') . '.pdf');
    }

    private function activeAssignmentsForWorkflowStep(WorkflowStep $step, Position $currentPosition)
    {
        $query = $this->activeAssignmentsQuery();
        $validatorType = $step->validator_type
            ?? ($step->position_id ? WorkflowStep::TYPE_POSITION : WorkflowStep::TYPE_HIERARCHY);

        if ($step->position_id) {
            return $query->where('position_id', $step->position_id)->get();
        }

        if ($validatorType === WorkflowStep::TYPE_HIERARCHY) {
            $position = $currentPosition;
            $hierarchyLevel = max(1, (int) $step->hierarchy_level);

            for ($level = 0; $level < $hierarchyLevel; $level++) {
                if (! $position->parent_id) {
                    return collect();
                }

                $position = $position->parent;
            }

            return $query->where('position_id', $position->id)->get();
        }

        if ($validatorType === WorkflowStep::TYPE_ROLE && $step->role_id) {
            return $query->whereHas(
                'user.roles',
                fn(Builder $roleQuery) => $roleQuery->whereKey($step->role_id)
            )->get();
        }

        if ($validatorType === WorkflowStep::TYPE_USER && $step->validator_role_id) {
            return $query->whereHas(
                'user.validatorRoles',
                fn(Builder $roleQuery) => $roleQuery->whereKey($step->validator_role_id)
            )->get();
        }

        return collect();
    }

    private function activeAssignmentsQuery(): Builder
    {
        return PositionAssignment::query()
            ->with(['user', 'position'])
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(function (Builder $query) {
                $query->whereNull('tanggal_selesai')
                    ->orWhereDate('tanggal_selesai', '>=', today());
            })
            ->whereHas('user', fn(Builder $query) => $query->where('status_user', 'aktif'))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('created_at');
    }

    private function editableDetailFields($detail): array
    {
        $fillable = collect($detail->getFillable());
        if ($detail->getTable() === 'rkbu_detail_persediaans') {
            $fillable = $fillable->intersect(self::EDITABLE_PERSEDIAAN_FIELDS);
            $fillable = $fillable->merge([
                'proyeksi_sisa_stok',
                'kebutuhan_tahun_x1',
                'kebutuhan_plus_buffer',
                'rencana_pengadaan_tahun_x1',
                'jumlah_volume',
                'total_anggaran',
                'sisa_vol_rkbu',
                'sisa_anggaran_rkbu',
            ]);
        }

        return $fillable
            ->reject(fn($field) => in_array($field, ['id', 'rkbu_id'], true)
                || str_starts_with($field, 'upload_file_'))
            ->mapWithKeys(fn($field) => [$field => $detail->{$field}])
            ->all();
    }

    private function isDetailLockedByUsulan($detail): bool
    {
        $isSelectedDirectly = DB::table('usulan_belanja_items')
            ->where('detail_id', $detail->getKey())
            ->exists();

        if ($isSelectedDirectly) {
            return true;
        }

        return DB::table('usulan_belanja_items')
                ->where('rkbu_id', $detail->rkbu_id)
                ->whereNull('detail_id')
                ->exists();
    }

    private function sameDetailValue(string $field, $submitted, $current): bool
    {
        if (in_array($field, self::NUMERIC_DETAIL_FIELDS, true)) {
            return (float) ($submitted === '' || $submitted === null ? 0 : $submitted)
                === (float) ($current === '' || $current === null ? 0 : $current);
        }

        return (string) ($submitted ?? '') === (string) ($current ?? '');
    }

    public function updateRkbu(Request $request, $id)
    {
        $paguService = app(PaguAnggaranService::class);
        $isAdministrator = $paguService->isAdministrator();
        $approvalQuery = $isAdministrator
            ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
            : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($this->currentValidatorAssignments());
        $approval = $approvalQuery->with('workflowInstance.rkbu')->findOrFail($id);
        $rkbu = $approval->workflowInstance?->rkbu;
        abort_unless($rkbu, 404, 'Data RKBU tidak ditemukan.');
        $phaseOrder = $paguService->phaseOrder($rkbu->tahun_anggaran_id);
        $rkbuDetails = app(WorkflowApprovalDataTable::class)->detailsForRkbu($rkbu)
            ->keyBy(fn ($detail) => (string) $detail->getKey());
        $headerLocked = $rkbuDetails->contains(fn ($detail) => $this->isDetailLockedByUsulan($detail));
        $canEditHeader = $isAdministrator && ! $headerLocked;
        if ($phaseOrder >= 2) {
            abort_unless($isAdministrator, 403, 'Perubahan RKBU fase ini hanya dapat dilakukan Administrator.');
        } else {
            abort_unless($isAdministrator || $approval->status === 'pending', 403, 'RKBU hanya dapat diubah oleh validator aktif pada fase perencanaan.');
        }

        $rules = [
            'details' => ['required', 'array'],
            'details.*.id' => ['required', 'uuid', 'distinct'],
            'details.*.fields' => ['required', 'array'],
            'details.*.fields.*' => ['nullable', 'string', 'max:5000'],
        ];
        if ($phaseOrder !== 1) {
            $rules['alasan_pergeseran'] = ['required', 'string', 'max:5000'];
            $rules['lampiran_pergeseran'] = [
                auth()->user()->hasRole('Super Admin') ? 'nullable' : 'required',
                'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120',
            ];
        }
        if ($canEditHeader) {
            $rules['sumber_dana_id'] = ['nullable', 'uuid', Rule::exists('sumber_danas', 'id_sumber_dana')];
            $rules['sub_kegiatan_id'] = ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')];
            $rules['sub_kategori_rkbu_id'] = ['required', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')];
            $rules['created_by'] = ['required', 'uuid', Rule::exists('users', 'id')];
        }
        $validated = $request->validate($rules);

        abort_if($isAdministrator && $headerLocked && $request->hasAny([
            'sumber_dana_id', 'sub_kegiatan_id', 'sub_kategori_rkbu_id', 'created_by',
        ]), 422, 'Data header tidak dapat diubah karena item RKBU sudah masuk Usulan Belanja.');

        if ($canEditHeader && filled($validated['sumber_dana_id'] ?? null) && filled($validated['sub_kegiatan_id'] ?? null)) {
            $subKegiatan = SubKegiatan::query()
                ->where('id_sub_kegiatan', $validated['sub_kegiatan_id'])
                ->where('id_sumber_dana', $validated['sumber_dana_id'])
                ->first();
            abort_unless($subKegiatan, 422, 'Sub kegiatan harus menggunakan sumber dana yang sama.');
        }
        if ($canEditHeader) {
            $validSubKategori = SubKategoriRkbu::query()
                ->where('id_sub_kategori_rkbu', $validated['sub_kategori_rkbu_id'])
                ->whereHas('kategori', fn (Builder $query) => $query->where('id_jenis_kategori_rkbu', $rkbu->jenis_kategori_rkbu_id))
                ->exists();
            abort_unless($validSubKategori, 422, 'Sub kategori harus sesuai dengan jenis kategori RKBU.');
            $pengusulQuery = User::query()->whereKey($validated['created_by']);
            if (auth()->user()->hasRole('Super Admin')) {
                $validPengusul = $pengusulQuery->where(function (Builder $query) use ($rkbu) {
                    $query->where(fn (Builder $operators) => $operators
                        ->where('status_user', 'aktif')
                        ->whereHas('roles', fn (Builder $roles) => $roles->where('nama_role', 'Operator')))
                        ->orWhere('id', $rkbu->created_by);
                })->exists();
                abort_unless($validPengusul, 422, 'Pengusul harus merupakan akun aktif dengan role Operator.');
            } else {
                $validPengusul = $pengusulQuery->where('unit_id', $rkbu->unit_id)
                    ->where(function (Builder $query) use ($rkbu) {
                        $query->where('id', $rkbu->created_by)
                            ->orWhere(fn (Builder $active) => $active->where('status_user', 'aktif')
                                ->whereHas('assignments', fn (Builder $assignment) => $assignment->where('is_active', true)
                                    ->whereDate('tanggal_mulai', '<=', today())
                                    ->where(fn (Builder $dates) => $dates->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))));
                    })
                    ->exists();
                abort_unless($validPengusul, 422, 'Pengusul harus merupakan pejabat aktif pada hirarki unit RKBU ini.');
            }
        }

        $snapshot = fn () => $rkbuDetails->map(fn ($detail) => [
            'id' => $detail->getKey(),
            'nama_barang' => $detail->nama_barang ?? $detail->nama_pegawai ?? null,
            'volume' => $detail->jumlah_volume ?? null,
            'volume_1' => $detail->volume_1 ?? null,
            'volume_2' => $detail->volume_2 ?? null,
            'harga_satuan' => $detail->harga_satuan ?? null,
            'ppn' => $detail->ppn ?? null,
            'total_anggaran' => $detail->total_anggaran ?? null,
        ])->values()->all();
        $before = $snapshot();
        $beforeTotal = (float) collect($before)->sum('total_anggaran');
        $beforeAuditHeader = [
            'sumber_dana_id' => $rkbu->sumber_dana_id,
            'sub_kegiatan_id' => $rkbu->sub_kegiatan_id,
            'sub_kategori_rkbu_id' => $rkbu->sub_kategori_rkbu_id,
            'created_by' => $rkbu->created_by,
        ];
        $beforeAuditDetails = $rkbuDetails->map(fn ($detail) => [
            'id' => $detail->getKey(),
            'fields' => collect($this->editableDetailFields($detail))
                ->mapWithKeys(fn ($value, $field) => [$field => $detail->getRawOriginal($field)])
                ->all(),
        ])->values()->all();
        $attachment = $request->hasFile('lampiran_pergeseran')
            ? $request->file('lampiran_pergeseran')->store('pagu/pergeseran', 'public')
            : null;

        DB::transaction(function () use ($validated, $approval, $rkbu, $rkbuDetails, $paguService, $phaseOrder, $before, $beforeTotal, $beforeAuditHeader, $beforeAuditDetails, $attachment, $canEditHeader) {
            if ($canEditHeader) {
                $rkbu->update([
                    'sumber_dana_id' => $validated['sumber_dana_id'] ?? null,
                    'sub_kegiatan_id' => $validated['sub_kegiatan_id'] ?? null,
                    'sub_kategori_rkbu_id' => $validated['sub_kategori_rkbu_id'],
                    'created_by' => $validated['created_by'],
                ]);
            }

            foreach ($validated['details'] as $submittedDetail) {
                $detail = $rkbuDetails->get($submittedDetail['id']);
                abort_unless($detail, 422, 'Detail RKBU yang dikirim tidak sesuai dengan dokumen ini.');

                $allowedFields = array_keys($this->editableDetailFields($detail));
                if ($detail->getTable() === 'rkbu_detail_persediaans') {
                    $allowedFields = array_values(array_intersect($allowedFields, self::EDITABLE_PERSEDIAAN_FIELDS));
                }
                // Only pass model-approved attributes through to fill(); unexpected UI fields
                // are ignored so one stale/extra control cannot block all valid RKBU edits.
                $fields = array_intersect_key(
                    $submittedDetail['fields'],
                    array_fill_keys($allowedFields, true)
                );
                $changedFields = collect($fields)->filter(function ($value, $field) use ($detail) {
                    return ! $this->sameDetailValue($field, $value, $detail->{$field});
                });
                if ($this->isDetailLockedByUsulan($detail)) {
                    $disallowedChanges = $changedFields->keys()->reject(fn ($field) => in_array($field, self::EDITABLE_FIELDS_AFTER_USULAN, true));
                    abort_if($disallowedChanges->isNotEmpty(), 422, 'Item "' . ($detail->nama_barang ?? $detail->nama_pegawai ?? 'RKBU') . '" sudah masuk Usulan Belanja. Field tersebut tidak dapat diubah.');
                }
                if ($changedFields->isEmpty()) {
                    continue;
                }
                foreach ($fields as $field => $value) {
                    abort_if(
                        in_array($field, self::NUMERIC_DETAIL_FIELDS, true)
                            && $value !== null
                            && $value !== ''
                            && ! is_numeric($value),
                        422,
                        'Field ' . str_replace('_', ' ', $field) . ' harus berupa angka.'
                    );
                }

                $detail->fill($fields);

                if ($detail->getTable() === 'rkbu_detail_pegawais') {
                    $bulan = (float) ($detail->bulan ?? 0);
                    $koefisienGaji = (float) ($detail->koefisien_gaji ?? 0);
                    $koefisienRemunerasi = (float) ($detail->koefisien_remunerasi ?? 0);
                    $totalGajiPokok = (float) ($detail->gaji_pokok ?? 0) * $bulan * $koefisienGaji;
                    $totalRemunerasi = (float) ($detail->remunerasi ?? 0) * $bulan * $koefisienRemunerasi;
                    $bpjsTotal = (float) ($detail->gaji_pokok ?? 0) * $bulan * $koefisienGaji * (
                        (float) ($detail->bpjs_kesehatan ?? 0)
                        + (float) ($detail->bpjs_tk ?? 0)
                        + (float) ($detail->bpjs_jht ?? 0)
                    ) / 100;

                    $detail->jumlah_volume = $bulan;
                    $detail->total_gaji_pokok = $totalGajiPokok + $bpjsTotal;
                    $detail->total_remunerasi = $totalRemunerasi;
                    $detail->total_anggaran = $detail->total_gaji_pokok + $totalRemunerasi;
                } else {
                    $quantity = (float) ($detail->jumlah_volume ?? 0);
                    if ($detail->getTable() === 'rkbu_detail_persediaans') {
                        $stok = (float) ($detail->stok ?? 0);
                        $rataRata = (float) ($detail->rata_rata_pemakaian ?? 0);
                        $pengadaan = (float) ($detail->pengadaan_sebelumnya ?? 0);
                        $kebutuhanBulanan = (float) ($detail->kebutuhan_per_bulan ?? 0);
                        $buffer = (float) ($detail->buffer ?? 0);
                        $kebutuhanTahun = $rataRata * $kebutuhanBulanan;
                        $proyeksiSisaStok = $stok + $pengadaan - $kebutuhanTahun;
                        $kebutuhanPlusBuffer = $kebutuhanTahun + ($rataRata * $buffer);
                        $quantity = max(0, $kebutuhanPlusBuffer - $proyeksiSisaStok);
                        $detail->proyeksi_sisa_stok = $proyeksiSisaStok;
                        $detail->kebutuhan_tahun_x1 = $kebutuhanTahun;
                        $detail->kebutuhan_plus_buffer = $kebutuhanPlusBuffer;
                        $detail->rencana_pengadaan_tahun_x1 = $quantity;
                        $detail->jumlah_volume = $quantity;
                    } elseif ($detail->volume_1 !== null && $detail->volume_2 !== null) {
                        $quantity = (float) $detail->volume_1 * (float) $detail->volume_2;
                        $detail->jumlah_volume = $quantity;
                    }

                    if ($detail->harga_satuan !== null) {
                        $subtotal = $quantity * (float) $detail->harga_satuan;
                        $detail->total_anggaran = $subtotal * (1 + (float) ($detail->ppn ?? 0) / 100);
                    }
                }

                app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)
                    ->assertDetailCoversReservations(
                        $detail,
                        (float) ($detail->jumlah_volume ?? 0),
                        (float) ($detail->total_anggaran ?? 0)
                    );

                $detail->sisa_vol_rkbu = $detail->jumlah_volume;
                $detail->sisa_anggaran_rkbu = $detail->total_anggaran;
                $detail->save();
            }

            $rkbu->refresh();
            if ($phaseOrder >= 2) {
                $paguService->assertRkbuWithinPagu($rkbu);
            }
            $afterAuditHeader = [
                'sumber_dana_id' => $rkbu->sumber_dana_id,
                'sub_kegiatan_id' => $rkbu->sub_kegiatan_id,
                'sub_kategori_rkbu_id' => $rkbu->sub_kategori_rkbu_id,
                'created_by' => $rkbu->created_by,
            ];
            $afterAuditDetails = $rkbuDetails->map(fn ($detail) => [
                'id' => $detail->getKey(),
                'fields' => collect($this->editableDetailFields($detail))
                    ->mapWithKeys(fn ($value, $field) => [$field => $detail->getRawOriginal($field)])
                    ->all(),
            ])->values()->all();
            $hasChange = $beforeAuditHeader !== $afterAuditHeader || $beforeAuditDetails !== $afterAuditDetails;
            $afterTotal = (float) $rkbuDetails->sum('total_anggaran');

            if ($hasChange) {
                RkbuEditHistory::query()->create([
                    'rkbu_id' => $rkbu->id,
                    'user_id' => auth()->id(),
                    'approval_id' => $approval->id,
                    'fase_urutan' => $phaseOrder,
                    'alasan' => $validated['alasan_pergeseran'] ?? null,
                    'lampiran' => $attachment,
                    'nilai_sebelum' => $beforeTotal,
                    'nilai_sesudah' => $afterTotal,
                    'selisih' => $afterTotal - $beforeTotal,
                    'header_sebelum' => $beforeAuditHeader,
                    'header_sesudah' => $afterAuditHeader,
                    'detail_sebelum' => $beforeAuditDetails,
                    'detail_sesudah' => $afterAuditDetails,
                ]);
            }

            if ($phaseOrder >= 2 && $hasChange) {
                $beforeById = collect($before)->keyBy('id');
                $after = $rkbuDetails->map(function ($detail) use ($beforeById) {
                    $total = (float) ($detail->total_anggaran ?? 0);
                    $beforeTotalItem = (float) ($beforeById->get($detail->getKey())['total_anggaran'] ?? 0);

                    return [
                        'id' => $detail->getKey(),
                        'nama_barang' => $detail->nama_barang ?? $detail->nama_pegawai ?? null,
                        'volume' => $detail->jumlah_volume ?? null,
                        'volume_1' => $detail->volume_1 ?? null,
                        'volume_2' => $detail->volume_2 ?? null,
                        'harga_satuan' => $detail->harga_satuan ?? null,
                        'ppn' => $detail->ppn ?? null,
                        'total_anggaran' => $total,
                        'selisih_total' => $total - $beforeTotalItem,
                    ];
                })->values()->all();
                $afterTotal = (float) collect($after)->sum('total_anggaran');
                $accountId = $paguService->resolveAccountId($rkbu);
                $pagu = \App\Models\MasterBackend\SettingInput\PaguAnggaran::query()
                    ->where('tahun_anggaran_id', $rkbu->tahun_anggaran_id)
                    ->where('id_kode_rekening_belanja', $accountId)->first();
                $paguService->recordChange([
                    'pagu_anggaran_id' => $pagu?->id,
                    'tahun_anggaran_id' => $rkbu->tahun_anggaran_id,
                    'id_kode_rekening_belanja' => $accountId,
                    'user_id' => auth()->id(),
                    'rkbu_id' => $rkbu->id,
                    'fase_urutan' => $phaseOrder,
                    'jenis_perubahan' => 'pergeseran_rkbu',
                    'alasan' => $validated['alasan_pergeseran'],
                    'lampiran' => $attachment,
                    'nilai_sebelum' => $beforeTotal,
                    'nilai_sesudah' => $afterTotal,
                    'selisih' => $afterTotal - $beforeTotal,
                    'detail_sebelum' => $before,
                    'detail_sesudah' => $after,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Data RKBU berhasil diperbarui.',
        ]);
    }

    public function previewBulkTagging(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin'), 403);
        $filters = $this->validatedBulkTaggingInput($request);
        $this->assertBulkTaggingSubActivity($filters);

        return response()->json([
            'count' => $this->bulkTaggingRkbuIds($filters)->count(),
        ]);
    }

    public function bulkTagging(Request $request)
    {
        abort_unless(auth()->user()->hasRole('Super Admin'), 403);
        $filters = $this->validatedBulkTaggingInput($request);
        $this->assertBulkTaggingSubActivity($filters);
        $ids = $this->bulkTaggingRkbuIds($filters);

        if ($ids->isEmpty()) {
            return response()->json(['message' => 'Tidak ada RKBU yang cocok dengan filter saat ini.', 'updated' => 0], 422);
        }

        $updated = DB::transaction(fn () => Rkbu::query()
            ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
            ->whereIn('id', $ids)
            ->update([
                'sumber_dana_id' => $filters['target_sumber_dana_id'],
                'sub_kegiatan_id' => $filters['target_sub_kegiatan_id'],
                'updated_at' => now(),
            ]));

        return response()->json([
            'message' => $updated . ' RKBU berhasil diperbarui.',
            'updated' => $updated,
        ]);
    }

    private function validatedBulkTaggingInput(Request $request): array
    {
        $validated = $request->validate([
            'module' => ['required', Rule::in(['all', 'barjas', 'pegawai', 'persediaan', 'modal', 'modal-kantor', 'modal-alkes'])],
            'filter_sumber_dana_id' => ['nullable', 'string', 'max:36', $this->sourceFilterRule()],
            'filter_sub_kegiatan_id' => ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
            'sub_kategori_rkbu_id' => ['nullable', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')],
            'approval_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'revision'])],
            'target_sumber_dana_id' => ['required', 'uuid', Rule::exists('sumber_danas', 'id_sumber_dana')],
            'target_sub_kegiatan_id' => ['required', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
        ]);

        return array_merge([
            'module' => 'all',
            'filter_sumber_dana_id' => null,
            'filter_sub_kegiatan_id' => null,
            'sub_kategori_rkbu_id' => null,
            'approval_status' => null,
        ], $validated);
    }

    private function sourceFilterRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if ($value !== '__none' && ! DB::table('sumber_danas')->where('id_sumber_dana', $value)->exists()) {
                $fail('Sumber dana filter tidak valid.');
            }
        };
    }

    private function assertBulkTaggingSubActivity(array $filters): void
    {
        $matches = SubKegiatan::query()
            ->where('id_sub_kegiatan', $filters['target_sub_kegiatan_id'])
            ->where('id_sumber_dana', $filters['target_sumber_dana_id'])
            ->exists();
        abort_unless($matches, 422, 'Sub kegiatan harus menggunakan sumber dana yang dipilih.');
    }

    private function bulkTaggingRkbuIds(array $filters): Collection
    {
        $dataTable = app(WorkflowApprovalDataTable::class);
        $query = $dataTable->approvalsForCurrentYear();
        if (! empty($filters['approval_status'])) {
            $query->where('status', $filters['approval_status']);
        }
        if (
            $filters['module'] !== 'all'
            || ! empty($filters['filter_sumber_dana_id'])
            || ! empty($filters['filter_sub_kegiatan_id'])
            || ! empty($filters['sub_kategori_rkbu_id'])
        ) {
            $query->whereHas('workflowInstance.rkbu', function ($rkbuQuery) use ($filters, $dataTable) {
                if (! empty($filters['filter_sumber_dana_id'])) {
                    $filters['filter_sumber_dana_id'] === '__none'
                        ? $rkbuQuery->whereNull('sumber_dana_id')
                        : $rkbuQuery->where('sumber_dana_id', $filters['filter_sumber_dana_id']);
                }
                if (! empty($filters['filter_sub_kegiatan_id'])) {
                    $rkbuQuery->where('sub_kegiatan_id', $filters['filter_sub_kegiatan_id']);
                }
                if (! empty($filters['sub_kategori_rkbu_id'])) {
                    $rkbuQuery->where('sub_kategori_rkbu_id', $filters['sub_kategori_rkbu_id']);
                }
                if ($filters['module'] !== 'all') {
                    $dataTable->filterByModule($rkbuQuery, $filters['module']);
                }
            });
        }

        return $query->with('workflowInstance')
            ->get()
            ->map(fn ($approval) => $approval->workflowInstance?->dokumen_id)
            ->filter()
            ->unique()
            ->values();
    }

    private function approvalRow(string $module, $detail): array
    {
        $fields = match ($module) {
            'pegawai' => [
                'Nama Pegawai' => 'nama_pegawai',
                'NIP' => 'nip',
                'Tempat Lahir' => 'tempat_lahir',
                'Tanggal Lahir' => 'tanggal_lahir',
                'Pendidikan' => 'pendidikan',
                'Jabatan' => 'jabatan',
                'Status Kawin' => 'status_kawin',
                'Nomor Kontrak' => 'nomor_kontrak',
                'TMT Pegawai' => 'tmt_pegawai',
                'Bulan TMT' => 'bulan_tmt',
                'Tahun TMT' => 'tahun_tmt',
                'Bulan' => 'bulan',
                'Gaji Pokok' => 'gaji_pokok',
                'Koefisien Gaji' => 'koefisien_gaji',
                'Total Gaji Pokok' => 'total_gaji_pokok',
                'Remunerasi' => 'remunerasi',
                'Koefisien Remunerasi' => 'koefisien_remunerasi',
                'Total Remunerasi' => 'total_remunerasi',
                'BPJS Kesehatan (%)' => 'bpjs_kesehatan',
                'BPJS TK (%)' => 'bpjs_tk',
                'BPJS JHT (%)' => 'bpjs_jht',
                'Sisa Volume RKBU' => 'sisa_vol_rkbu',
                'Sisa Anggaran RKBU' => 'sisa_anggaran_rkbu',
                'Total Anggaran' => 'total_anggaran',
                'Status Komponen' => 'status_komponen',
            ],
            'persediaan' => [
                'Nama Barang' => 'nama_barang',
                'Spesifikasi' => 'spesifikasi',
                'Satuan' => 'satuan_1',
                'Jumlah Volume' => 'jumlah_volume',
                'Harga Satuan' => 'harga_satuan',
                'PPN (%)' => 'ppn',
                'Total Anggaran' => 'total_anggaran',
                'Rating' => 'rating',
                'Link E-Katalog' => 'link_ekatalog',
                'Keterangan Status' => 'keterangan_status',
                'Penempatan' => 'penempatan',
                'Stok' => 'stok',
                'Rata-rata Pemakaian' => 'rata_rata_pemakaian',
                'Kebutuhan per Bulan' => 'kebutuhan_per_bulan',
                'Buffer' => 'buffer',
                'Pengadaan Sebelumnya' => 'pengadaan_sebelumnya',
                'Proyeksi Sisa Stok' => 'proyeksi_sisa_stok',
                'Kebutuhan + Buffer' => 'kebutuhan_plus_buffer',
                'Kebutuhan Tahun X1' => 'kebutuhan_tahun_x1',
                'Rencana Pengadaan Tahun X1' => 'rencana_pengadaan_tahun_x1',
                'Sisa Volume RKBU' => 'sisa_vol_rkbu',
                'Sisa Anggaran RKBU' => 'sisa_anggaran_rkbu',
                'Status Komponen' => 'status_komponen',
            ],
            'modal-kantor', 'modal-alkes' => [
                'Nama Barang' => 'nama_barang',
                'Spesifikasi' => 'spesifikasi',
                'Latar Belakang' => 'latar_belakang',
                'Pembahasan / Analisis' => 'pembahasan_analisis',
                'Maksud dan Tujuan' => 'maksud_tujuan',
                'Target dan Sasaran' => 'target_sasaran',
                'User / Pengguna' => 'user_pengguna',
                'Volume 1' => 'volume_1',
                'Satuan 1' => 'satuan_1',
                'Volume 2' => 'volume_2',
                'Satuan 2' => 'satuan_2',
                'Jumlah Volume' => 'jumlah_volume',
                'Harga Satuan' => 'harga_satuan',
                'PPN (%)' => 'ppn',
                'Total Anggaran' => 'total_anggaran',
                'Rating' => 'rating',
                'Link E-Katalog' => 'link_ekatalog',
                'Keterangan Status' => 'keterangan_status',
                'Penempatan' => 'penempatan',
                'Sisa Volume RKBU' => 'sisa_vol_rkbu',
                'Sisa Anggaran RKBU' => 'sisa_anggaran_rkbu',
                'Standar Kebutuhan' => 'standar_kebutuhan',
                'Eksisting' => 'eksisting',
                'Kondisi Baik' => 'kondisi_baik',
                'Kondisi Rusak Berat' => 'kondisi_rusak_berat',
                'Status Komponen' => 'status_komponen',
            ],

            default => [
                'Nama Barang' => 'nama_barang',
                'Spesifikasi' => 'spesifikasi',
                'Volume 1' => 'volume_1',
                'Satuan 1' => 'satuan_1',
                'Volume 2' => 'volume_2',
                'Satuan 2' => 'satuan_2',
                'Jumlah Volume' => 'jumlah_volume',
                'Harga Satuan' => 'harga_satuan',
                'PPN (%)' => 'ppn',
                'Total Anggaran' => 'total_anggaran',
                'Rating' => 'rating',
                'Link E-Katalog' => 'link_ekatalog',
                'Keterangan Status' => 'keterangan_status',
                'Penempatan' => 'penempatan',
                'Sisa Volume RKBU' => 'sisa_vol_rkbu',
                'Sisa Anggaran RKBU' => 'sisa_anggaran_rkbu',
                'Status Komponen' => 'status_komponen',
                'Standar Kebutuhan' => 'standar_kebutuhan',
                'Eksisting' => 'eksisting',
                'Kondisi Baik' => 'kondisi_baik',
                'Kondisi Rusak Berat' => 'kondisi_rusak_berat',
            ],
        };

        return collect($fields)
            ->mapWithKeys(fn($attribute, $label) => [$label => $detail->{$attribute}])
            ->all();
    }

    private function currentValidatorAssignments(): Collection
    {
        $this->abortAdministrator();

        $assignments = app(PositionAssignmentService::class)->getCurrentAssignments();

        abort_unless($assignments->isNotEmpty(), 403, 'User tidak memiliki assignment jabatan yang aktif.');

        return $assignments;
    }

    private function assignmentForApproval(Approval $approval, Collection $assignments): ?PositionAssignment
    {
        return $assignments->firstWhere('id', $approval->position_assignment_id)
            ?? $assignments->firstWhere('position_id', $approval->position_id)
            ?? $assignments->firstWhere('position_id', $approval->workflowInstance?->current_position_id);
    }

    private function logApprovalAction(
        Approval $approval,
        ?PositionAssignment $assignment,
        string $action,
        ?string $note
    ): void {
        ApprovalLog::create([
            'approval_id' => $approval->id,
            'workflow_instance_id' => $approval->workflow_instance_id,
            'user_id' => auth()->id(),
            'position_id' => $assignment?->position_id ?? $approval->position_id,
            'position_assignment_id' => $assignment?->id ?? $approval->position_assignment_id,
            'aksi' => $action,
            'catatan' => $note,
            'aksi_at' => now(),
        ]);
    }

    public function approve(Request $request, $id)
    {
        $this->abortAdministrator();

        DB::beginTransaction();
        try {
            $isSuperAdmin = $this->isSuperAdmin();
            $assignments = $isSuperAdmin ? collect() : $this->currentValidatorAssignments();
            $assignment = $isSuperAdmin
                ? app(PositionAssignmentService::class)->getCurrentAssignment()
                : null;
            $approvalQuery = $isSuperAdmin
                ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
                : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($assignments);
            $approval = $approvalQuery->with([
                'workflowInstance.rkbu',
                'workflowStep',
                'validatorUser.position',
                'position',
                'workflowInstance.currentPosition',
            ])
                ->findOrFail($id);
            if (! $isSuperAdmin) {
                $assignment = $this->assignmentForApproval($approval, $assignments);
                abort_unless($assignment, 403, 'Approval tidak terkait dengan assignment aktif Anda.');
            }
            if ($approval->status != 'pending') {
                throw new Exception('Approval sudah diproses.');
            }

            $approvalRkbu = $approval->workflowInstance?->rkbu;
            if ($approvalRkbu) {
                $paguService = app(PaguAnggaranService::class);
                if ($paguService->phaseOrder($approvalRkbu->tahun_anggaran_id) >= 2) {
                    abort_unless($paguService->isAdministrator(), 403, 'Approval RKBU pada fase perubahan hanya dapat dilakukan Administrator.');
                }
            }

            $currentPosition = $approval->position
                ?? $approval->validatorUser?->position
                ?? $assignment?->position
                ?? $approval->workflowInstance?->currentPosition;
            if (! $currentPosition) {
                throw new Exception('Posisi validator tidak ditemukan.');
            }

            $nextStep = WorkflowStep::where(
                'workflow_id',
                $approval->workflowStep->workflow_id
            )
                ->where(
                    'step_order',
                    '>',
                    $approval->workflowStep->step_order
                )
                ->orderBy('step_order')
                ->first();

            $nextAssignment = null;
            if ($nextStep) {
                $nextAssignments = $this->activeAssignmentsForWorkflowStep($nextStep, $currentPosition);
                if ($nextAssignments->isEmpty()) {
                    throw new Exception('Tidak ada pejabat aktif yang sesuai dengan workflow step berikutnya.');
                }

                if ($isSuperAdmin) {
                    $nextAssignmentId = $request->input('next_assignment_id');
                    if (! $nextAssignmentId) {
                        DB::rollBack();

                        return response()->json([
                            'success' => false,
                            'message' => 'Pilih pejabat pada jabatan hirarki berikutnya.',
                        ], 422);
                    }

                    $nextAssignment = $nextAssignments->firstWhere('id', $nextAssignmentId);
                    if (! $nextAssignment) {
                        DB::rollBack();

                        return response()->json([
                            'success' => false,
                            'message' => 'Pejabat yang dipilih tidak sesuai dengan workflow step berikutnya.',
                        ], 422);
                    }
                } else {
                    $nextAssignment = $nextAssignments->first();
                }
            }

            if (! $nextStep && $approvalRkbu) {
                app(PaguAnggaranService::class)->assertRkbuWithinPagu($approvalRkbu);
            }

            /**
             * Approval sekarang
             */
            $approval->update([
                'status' => 'approved',
                'catatan' => $request->note,
                'approved_at' => now(),
                'closed_at' => now(),
                'is_current' => ! $nextStep,
            ]);
            $this->logApprovalAction($approval, $assignment, 'approved', $request->note);

            if (! $nextStep) {
                $approval->workflowInstance->update([
                    'status' => 'approved',
                    'current_position_id' => null,
                ]);
                $approval->workflowInstance
                    ->rkbu
                    ->update([
                        'status' => 'approved',
                    ]);
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Approval selesai.',

                ]);
            }

            /**
             * Approval Baru
             */
            Approval::create([
                'workflow_instance_id' => $approval->workflow_instance_id,
                'workflow_step_id' => $nextStep->id,
                'validator_user_id' => $nextAssignment->user_id,
                'position_id' => $nextAssignment->position_id,
                'position_assignment_id' => $nextAssignment->id,
                'sequence' => (int) $approval->sequence + 1,
                'is_current' => true,
                'received_at' => now(),
                'status' => 'pending',
            ]);

            /**
             * Update Workflow
             */
            $approval->workflowInstance->update([
                'status' => 'proses',
                'current_step_id' => $nextStep->id,
                'current_position_id' => $nextAssignment->position_id,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Approval berhasil.',
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function reject(Request $request, $id)
    {
        $this->abortAdministrator();

        DB::beginTransaction();

        try {
            $isSuperAdmin = $this->isSuperAdmin();
            $assignments = $isSuperAdmin ? collect() : $this->currentValidatorAssignments();
            $assignment = $isSuperAdmin
                ? app(PositionAssignmentService::class)->getCurrentAssignment()
                : null;
            $approvalQuery = $isSuperAdmin
                ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
                : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($assignments);
            $approval = $approvalQuery->with('workflowInstance')
                ->where('status', 'pending')
                ->findOrFail($id);
            if (! $isSuperAdmin) {
                $assignment = $this->assignmentForApproval($approval, $assignments);
                abort_unless($assignment, 403, 'Approval tidak terkait dengan assignment aktif Anda.');
            }

            $approval->update([
                'status' => 'rejected',
                'catatan' => $request->note,
                'approved_at' => now(),
            ]);
            $this->logApprovalAction($approval, $assignment, 'rejected', $request->note);

            $approval->workflowInstance->update([
                'status' => 'rejected',
            ]);

            $approval->workflowInstance->rkbu()->update([
                'status' => 'rejected',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function revision(Request $request, $id)
    {
        $this->abortAdministrator();

        DB::beginTransaction();

        try {

            $request->validate([
                'note' => 'required',
            ]);

            $isSuperAdmin = $this->isSuperAdmin();
            $assignments = $isSuperAdmin ? collect() : $this->currentValidatorAssignments();
            $assignment = $isSuperAdmin
                ? app(PositionAssignmentService::class)->getCurrentAssignment()
                : null;
            $approvalQuery = $isSuperAdmin
                ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
                : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($assignments);
            $approval = $approvalQuery->with([
                'workflowInstance.rkbu',
                'workflowInstance.currentPosition',
            ])
                ->where('status', 'pending')
                ->findOrFail($id);
            if (! $isSuperAdmin) {
                $assignment = $this->assignmentForApproval($approval, $assignments);
                abort_unless($assignment, 403, 'Approval tidak terkait dengan assignment aktif Anda.');
            }

            $approval->update([
                'status' => 'revision',
                'catatan' => $request->note,
                'approved_at' => now(),
            ]);
            $this->logApprovalAction($approval, $assignment, 'revision', $request->note);

            $approval->workflowInstance->update([
                'status' => 'revision',
            ]);

            if ($approval->workflowInstance->rkbu) {

                $approval->workflowInstance
                    ->rkbu
                    ->update([
                        'status' => 'revision',
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Dokumen dikembalikan untuk revisi',
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function bulkAction(Request $request)
    {
        $this->abortAdministrator();

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|string|distinct',
            'action' => 'required|in:approve,revision,reject',
            'note' => 'nullable|string|max:5000',
        ]);

        if (in_array($validated['action'], ['revision', 'reject'], true) && trim($validated['note'] ?? '') === '') {
            return response()->json([
                'success' => false,
                'message' => 'Catatan wajib diisi untuk revision atau reject.',
            ], 422);
        }

        if ($this->isSuperAdmin() && $validated['action'] === 'approve') {
            return response()->json([
                'success' => false,
                'message' => 'Approval Super Admin harus dilakukan dari detail agar pejabat hirarki berikutnya dapat dipilih.',
            ], 422);
        }

        $results = [];
        $isSuperAdmin = $this->isSuperAdmin();
        $assignments = $isSuperAdmin ? collect() : $this->currentValidatorAssignments();
        foreach ($validated['ids'] as $id) {
            $approval = ($isSuperAdmin
                ? app(WorkflowApprovalDataTable::class)->approvalsForCurrentYear()
                : app(WorkflowApprovalDataTable::class)->approvalsForCurrentPosition($assignments))->where('id', $id)
                ->where('status', 'pending')
                ->first();

            if (! $approval) {
                $results[] = [
                    'id' => $id,
                    'success' => false,
                    'message' => 'Approval tidak ditemukan, bukan milik Anda, atau sudah diproses.',
                ];

                continue;
            }

            $response = match ($validated['action']) {
                'approve' => $this->approve($request, $id),
                'revision' => $this->revision($request, $id),
                'reject' => $this->reject($request, $id),
            };
            $payload = $response->getData(true);
            $results[] = [
                'id' => $id,
                'success' => $response->getStatusCode() < 400 && ($payload['success'] ?? false),
                'message' => $payload['message'] ?? (($payload['success'] ?? false) ? 'Berhasil diproses.' : 'Gagal diproses.'),
            ];
        }

        $successCount = collect($results)->where('success', true)->count();

        return response()->json([
            'success' => $successCount === count($results),
            'message' => "{$successCount} dari " . count($results) . ' approval berhasil diproses.',
            'results' => $results,
        ]);
    }
}
