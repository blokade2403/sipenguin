<?php

namespace App\Http\Controllers\Rkbu;

use App\DataTables\Rkbu\RkbuModalKantorDataTable;
use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\Anggaran;
use App\Models\MasterBackend\SettingInput\Komponen;
use App\Models\MasterBackend\SettingInput\JudulHeader;
use App\Models\MasterBackend\SettingInput\Ppn;
use App\Models\MasterBackend\SettingInput\UraianDua;
use App\Models\MasterBackend\SettingInput\UraianSatu;
use App\Models\MasterBackend\SettingRkbu\JenisBelanja;
use App\Models\MasterBackend\SettingRkbu\KategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\Program;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SubKegiatan;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\MasterBackend\UserProfil\User;
use App\Services\Workflow\WorkflowApprovalService;
use App\Support\Rkbu\RkbuListFilters;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RkbuModalKantorController extends Controller
{
    protected $workflowApprovalService;

    public function __construct(
        WorkflowApprovalService $workflowApprovalService
    ) {
        $this->workflowApprovalService = $workflowApprovalService;
    }

    public function index(RkbuModalKantorDataTable $dataTable)
    {
        $rkbumodalkantor        = RkbuDetailModal::all();
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sumber_dana            = SumberDana::all();
        $ppn                    = Ppn::all();


        return $dataTable->render('rkbu.rkbu_modal.index', [
            'title'                 => 'Halaman RKBU Modal',
            'title2'                => 'RKBU Modal',
            'routePrefix'           => 'rkbu.modal_kantor',
            'rkbumodalkantor'       => $rkbumodalkantor,
            'uraian_satu'           => $uraian_satu,
            'uraian_dua'            => $uraian_dua,
            'sumber_dana'           => $sumber_dana,
            'sub_kategori_rkbu'     => RkbuListFilters::availableSubcategories($this->subKategoriOptions(), 'detailModal'),
            'ppn'                   => $ppn,
            'approval_statuses'     => RkbuListFilters::APPROVAL_STATUSES,
            'pengusul_options'      => auth()->user()->hasRole('Super Admin') ? RkbuListFilters::availablePengusuls('detailModal') : collect(),
        ]);
    }

    public function print(RkbuModalKantorDataTable $dataTable)
    {
        $records = $dataTable->query(new RkbuDetailModal())->get();

        return Pdf::loadView('rkbu.rkbu_persediaan.pdf', [
            'records' => $records,
            'title' => 'RKBU Modal',
            'approvalStatuses' => RkbuListFilters::APPROVAL_STATUSES,
            'tahunAnggaran' => session('tahun_anggaran'),
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape')
            ->stream('rkbu-modal-' . now()->format('Ymd-His') . '.pdf');
    }

    public function create()
    {
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sub_kategori_rkbu      = $this->subKategoriOptions()->get();
        $komponens               = Komponen::all();
        $ppn                    = Ppn::where('status', 'aktif')->first();
        $programs = Program::orderBy('nama_program')
            ->get();

        return view('rkbu.rkbu_modal.create', compact('uraian_satu', 'uraian_dua', 'sub_kategori_rkbu', 'ppn', 'komponens', 'programs'), [
            'title' => 'Halaman Tambah RKBU',
            'routePrefix'           => 'rkbu.modal_kantor',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sub_kategori_rkbu_id' => [
                'required',
                'uuid',
                Rule::in($this->subKategoriOptions()->pluck('id_sub_kategori_rkbu')->all()),
            ],
            'nama_barang'          => 'required',
            'volume_1'             => 'required|numeric|min:1',
            'harga_satuan'         => 'required',
            ...$this->analysisRules(),

            'upload_file_1' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_2' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_3' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_4' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_5' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
        ]);

        DB::beginTransaction();

        try {
            $subKategori = $this->subKategoriOptions()->with('kategori')
                ->findOrFail($request->sub_kategori_rkbu_id);
            $kategori = KategoriRkbu::findOrFail(
                $subKategori->id_kategori_rkbu
            );
            $tahunAnggaranId = Session::get('tahun_anggaran_id');
            $unitId = Session::get('unit_id');
            // $sumberDana = SumberDana::firstOrFail();
            $sumberDana = SumberDana::where('nama_sumber_dana', 'BLUD')->firstOrFail();
            $jenisBelanja = JenisBelanja::where(
                'nama_jenis_belanja',
                'LIKE',
                '%Barang%'
            )->firstOrFail();


            $rkbu = Rkbu::create([
                'id' => Str::uuid()->toString(),
                'nomor_rkbu' => $this->generateNomorRkbu(),
                'tahun_anggaran_id' => $tahunAnggaranId,
                'unit_id' => $unitId,
                // 'sumber_dana_id' => null,
                'sumber_dana_id' => $sumberDana->id_sumber_dana,
                'jenis_belanja_id' => $jenisBelanja->id_jenis_belanja,
                'jenis_kategori_rkbu_id'
                => $kategori->id_jenis_kategori_rkbu,
                'sub_kategori_rkbu_id'
                => $subKategori->id_sub_kategori_rkbu,
                'created_by' => auth()->id(),
                'workflow_instance_id' => null,
                'status' => 'draft',
            ]);
            $volume1 = (float) $request->volume_1;
            $volume2 = (float) ($request->volume_2 ?? 1);
            $jumlahVolume = $volume1 * $volume2;
            $hargaSatuan = (float) str_replace(
                '.',
                '',
                $request->harga_satuan
            );
            $ppn = (float) ($request->ppn ?? 0);
            $subtotal = $jumlahVolume * $hargaSatuan;
            $nilaiPpn = ($subtotal * $ppn) / 100;
            $totalAnggaran = $subtotal + $nilaiPpn;

            $uploadFile1 = null;
            $uploadFile2 = null;
            $uploadFile3 = null;
            $uploadFile4 = null;
            $uploadFile5 = null;

            if ($request->hasFile('upload_file_1')) {
                $uploadFile1 = $request->file('upload_file_1')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_2')) {
                $uploadFile2 = $request->file('upload_file_2')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_3')) {
                $uploadFile3 = $request->file('upload_file_3')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_4')) {
                $uploadFile4 = $request->file('upload_file_4')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_5')) {
                $uploadFile5 = $request->file('upload_file_5')
                    ->store('kap', 'public');
            }

            RkbuDetailModal::create([
                'id' => Str::uuid()->toString(),
                'rkbu_id' => $rkbu->id,
                'nama_barang' => $request->nama_barang,
                'spesifikasi' => $request->spesifikasi,
                'volume_1' => $volume1,
                'satuan_1' => $request->satuan_1,
                'volume_2' => $volume2,
                'satuan_2' => $request->satuan_2,
                'jumlah_volume' => $jumlahVolume,
                'harga_satuan' => $hargaSatuan,
                'rating' => $request->rating,
                'link_ekatalog'     => $request->link_ekatalog,
                'ppn' => $ppn,
                'total_anggaran' => $totalAnggaran,
                'penempatan' => $request->penempatan,
                'latar_belakang' => $request->latar_belakang,
                'pembahasan_analisis' => $request->pembahasan_analisis,
                'maksud_tujuan' => $request->maksud_tujuan,
                'target_sasaran' => $request->target_sasaran,
                'standar_kebutuhan' => $request->standar_kebutuhan,
                'eksisting' => $request->eksisting,
                'kondisi_baik' => $request->kondisi_baik,
                'kondisi_rusak_berat' => $request->kondisi_rusak_berat,
                'user_pengguna' => $request->user_pengguna,
                'status_komponen' => 'draft',
                'sisa_vol_rkbu' => $jumlahVolume,
                'sisa_anggaran_rkbu' => $totalAnggaran,

                'upload_file_1' => $uploadFile1,
                'upload_file_2' => $uploadFile2,
                'upload_file_3' => $uploadFile3,
                'upload_file_4' => $uploadFile4,
                'upload_file_5' => $uploadFile5,
            ]);

            DB::commit();

            return redirect()
                ->route('rkbu.modal_kantor.index')
                ->with(
                    'success',
                    'Data RKBU berhasil disimpan.'
                );
        } catch (\Exception $e) {

            DB::rollBack();

            dd($e->getMessage());
        }
    }

    public function edit($id)
    {
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sub_kategori_rkbu      = $this->subKategoriOptions()->get();
        $komponens               = Komponen::all();
        $ppn                    = Ppn::where('status', 'aktif')->first();

        $barjas = RkbuDetailModal::with([
            'rkbu',
            'rkbu.subKegiatan',
            'rkbu.sumberDana'
        ])->findOrFail($id);
        $pengusulUsers = auth()->user()->hasRole('Super Admin')
            ? User::query()->where(fn($query) => $query->where('status_user', 'aktif')->orWhere('id', $barjas->rkbu->created_by))->orderBy('nama')->get(['id', 'nama', 'username'])
            : collect();

        $programs = collect();

        if (auth()->user()->roles->contains('nama_role', 'Administrator')) {

            $programs = Program::orderBy('nama_program')
                ->get();
        }

        return view(
            'rkbu.rkbu_modal.edit',
            compact(
                'barjas',
                'programs',
                'uraian_satu',
                'uraian_dua',
                'sub_kategori_rkbu',
                'ppn',
                'pengusulUsers'
            ),
            ['routePrefix'           => 'rkbu.modal_kantor',]
        );
    }

    public function submit($id)
    {
        $detail = RkbuDetailModal::findOrFail($id);
        $validator = validator($detail->only([
            'latar_belakang',
            'pembahasan_analisis',
            'maksud_tujuan',
            'target_sasaran',
            'standar_kebutuhan',
            'eksisting',
            'kondisi_baik',
            'kondisi_rusak_berat',
            'user_pengguna',
        ]), $this->analysisRules());
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Wajib untuk Input Analisa Kebutuhan RKBU'], 422);
        }

        return $this->workflowApprovalService->submit($id, RkbuDetailModal::class);
    }

    public function bulkSubmit(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|string|distinct',
        ]);

        $details = RkbuDetailModal::whereIn('id', $validated['ids'])
            ->whereHas('rkbu', function ($query) {
                $query->where('created_by', auth()->id())
                    ->whereIn('status', ['draft', 'revision', 'rejected']);
            })
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($validated['ids'] as $id) {
            if (!$details->has($id)) {
                $results[] = [
                    'id' => $id,
                    'success' => false,
                    'message' => 'Data tidak ditemukan, bukan milik Anda, atau statusnya tidak dapat diajukan.',
                ];
                continue;
            }

            $hasIncompleteAnalysis = ! auth()->user()->hasRole('Super Admin') && collect($details[$id]->only([
                'latar_belakang',
                'pembahasan_analisis',
                'maksud_tujuan',
                'target_sasaran',
                'standar_kebutuhan',
                'eksisting',
                'kondisi_baik',
                'kondisi_rusak_berat',
                'user_pengguna',
            ]))->contains(fn($value) => $value === null || $value === '');
            if ($hasIncompleteAnalysis) {
                $results[] = ['id' => $id, 'success' => false, 'message' => 'Wajib untuk Input Analisa Kebutuhan RKBU'];
                continue;
            }

            $response = $this->workflowApprovalService->submit($id, RkbuDetailModal::class);
            $payload = $response->getData(true);
            $results[] = [
                'id' => $id,
                'success' => $response->getStatusCode() < 400 && ($payload['success'] ?? false),
                'message' => $payload['message'] ?? 'Pengajuan gagal diproses.',
            ];
        }

        $successCount = collect($results)->where('success', true)->count();

        return response()->json([
            'success' => $successCount === count($results),
            'message' => "{$successCount} dari " . count($results) . ' RKBU berhasil diajukan.',
            'results' => $results,
        ], 200);
    }



    public function update(Request $request, $id)
    {
        DB::beginTransaction();

        try {

            $detail = RkbuDetailModal::with('rkbu')
                ->findOrFail($id);

            $request->validate([
                'sub_kategori_rkbu_id' => [
                    'required',
                    'uuid',
                    Rule::in($this->subKategoriOptions()->pluck('id_sub_kategori_rkbu')->all()),
                ],
                'nama_barang'   => 'required',
                'volume_1'      => 'required|numeric|min:1',
                'volume_2'      => 'nullable|numeric|min:1',
                ...$this->analysisRules(),

                'upload_file_1' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_2' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_3' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_4' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_5' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            ]);

            $newCreatorId = auth()->user()->hasRole('Super Admin')
                ? $request->validate(['created_by' => ['required', 'uuid', Rule::exists('users', 'id')]])['created_by']
                : null;

            $subKategori = $this->subKategoriOptions()->with('kategori')
                ->findOrFail($request->sub_kategori_rkbu_id);

            $volume1 = (float) $request->volume_1;
            $volume2 = (float) ($request->volume_2 ?? 1);

            $jumlahVolume = $volume1 * $volume2;

            $hargaSatuan = (float) str_replace(
                '.',
                '',
                $request->harga_satuan
            );

            $ppn = (float) ($request->ppn ?? 0);

            $subtotal = $jumlahVolume * $hargaSatuan;

            $nilaiPpn = ($subtotal * $ppn) / 100;

            $totalAnggaran = $subtotal + $nilaiPpn;

            $uploadFile1 = $detail->upload_file_1;
            $uploadFile2 = $detail->upload_file_2;
            $uploadFile3 = $detail->upload_file_3;
            $uploadFile4 = $detail->upload_file_4;
            $uploadFile5 = $detail->upload_file_5;

            if ($request->hasFile('upload_file_1')) {
                $uploadFile1 = $request->file('upload_file_1')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_2')) {
                $uploadFile2 = $request->file('upload_file_2')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_3')) {
                $uploadFile3 = $request->file('upload_file_3')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_4')) {
                $uploadFile4 = $request->file('upload_file_4')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_5')) {
                $uploadFile5 = $request->file('upload_file_5')
                    ->store('kap', 'public');
            }

            $detail->update([
                'nama_barang'       => $request->nama_barang,
                'spesifikasi'       => $request->spesifikasi,
                'volume_1'          => $volume1,
                'satuan_1'          => $request->satuan_1,
                'volume_2'          => $volume2,
                'satuan_2'          => $request->satuan_2,
                'jumlah_volume'     => $jumlahVolume,
                'sisa_vol_rkbu'     => $jumlahVolume,
                'harga_satuan'      => $hargaSatuan,
                'ppn'               => $ppn,
                'total_anggaran'    => $totalAnggaran,
                'sisa_anggaran_rkbu' => $totalAnggaran,
                'rating'            => $request->rating,
                'link_ekatalog'     => $request->link_ekatalog,
                'penempatan'        => $request->penempatan,
                'standar_kebutuhan' => $request->standar_kebutuhan,
                'eksisting'         => $request->eksisting,
                'kondisi_baik'      => $request->kondisi_baik,
                'kondisi_rusak_berat' => $request->kondisi_rusak_berat,
                'latar_belakang' => $request->latar_belakang,
                'pembahasan_analisis' => $request->pembahasan_analisis,
                'maksud_tujuan' => $request->maksud_tujuan,
                'target_sasaran' => $request->target_sasaran,
                'user_pengguna' => $request->user_pengguna,
                'upload_file_1'     => $uploadFile1,
                'upload_file_2'     => $uploadFile2,
                'upload_file_3'     => $uploadFile3,
                'upload_file_4'     => $uploadFile4,
                'upload_file_5'     => $uploadFile5,
                'keterangan_status' => $request->keterangan_status,

            ]);

            $rkbuValues = [
                'jenis_kategori_rkbu_id' => $subKategori->kategori->id_jenis_kategori_rkbu,
                'sub_kategori_rkbu_id' => $subKategori->id_sub_kategori_rkbu,
            ];
            if ($newCreatorId) $rkbuValues['created_by'] = $newCreatorId;
            $detail->rkbu->update($rkbuValues);

            if (
                auth()->user()
                ->roles
                ->contains('nama_role', 'Administrator')
            ) {

                if ($request->filled('sub_kegiatan_id')) {

                    $subKegiatan = SubKegiatan::findOrFail(
                        $request->sub_kegiatan_id
                    );

                    $detail->rkbu->update([

                        'sub_kegiatan_id'
                        => $subKegiatan->id_sub_kegiatan,

                        'sumber_dana_id'
                        => $subKegiatan->id_sumber_dana,

                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('rkbu.modal_kantor.index')
                ->with(
                    'success',
                    'Data berhasil diperbarui'
                );
        } catch (\Exception $e) {

            DB::rollBack();

            return back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    public function show($id)
    {
        $barjas = RkbuDetailModal::with(
            'rkbu.subKategori',
            'rkbu.unit',
            'rkbu.user',
            'rkbu.workflowInstances.approvals.validatorUser',
            'rkbu.workflowInstances.approvals.position',
            'rkbu.workflowInstances.approvals.workflowStep.position',
            'rkbu.workflowInstances.approvals.workflowStep.validatorRole',
            'rkbu.workflowInstances.approvals.logs.user',
            'rkbu.workflowInstances.approvals.logs.position'
        )
            ->findOrFail($id);

        app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)->applyToDetail($barjas);

        $analysisPreviewUrl = route('rkbu.modal_kantor.analysis-preview', $barjas->id);

        return view('rkbu.rkbu_modal.show', compact('barjas', 'analysisPreviewUrl'));
    }

    public function previewAnalysis($id)
    {
        return $this->analysisResponse($id, false);
    }

    public function downloadAnalysis($id)
    {
        return $this->analysisResponse($id, true);
    }

    private function analysisResponse($id, bool $download)
    {
        $barjas = RkbuDetailModal::with(['rkbu.unit', 'rkbu.tahunAnggaran', 'rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu'])
            ->findOrFail($id);
        $barjas->loadMissing('rkbu.creator.position');
        $header = JudulHeader::query()->first();
        $signatureHierarchy = $this->signatureHierarchyFor($barjas->rkbu->creator);
        $kabidPosition = $signatureHierarchy['kabid']['position'];
        $logo = $this->headerLogoData($header?->gambar1 ?: $header?->gambar2);

        $filename = 'Analisa-Kebutuhan-RKBU-' . Str::slug($barjas->nama_barang) . '.doc';
        $downloadUrl = route('rkbu.modal_kantor.analysis-download', $barjas->id);
        $preview = !$download;

        $response = response()->view('rkbu.rkbu_modal.analisa_doc', compact('barjas', 'header', 'kabidPosition', 'signatureHierarchy', 'logo', 'preview', 'downloadUrl'));

        if ($download) {
            return $response
                ->header('Content-Type', 'application/msword; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        return $response->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function signatureHierarchyFor($user): array
    {
        $requesterAssignment = $user ? PositionAssignment::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn($query) => $query->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('created_at')
            ->first() : null;

        $requesterPosition = $requesterAssignment?->position ?: $user?->position;
        $position = $requesterPosition;
        $chain = [];
        while ($position) {
            $chain[] = $position;
            $position = $position->parent_id ? Position::find($position->parent_id) : null;
        }

        $findPosition = fn(array $terms) => collect($chain)->first(
            fn($item) => Str::contains(Str::lower((string) $item->level_jabatan), $terms)
        );
        $ksp = $findPosition(['ksp', 'ka.ins']);
        $kabid = $findPosition(['kabid', 'kabag']);
        $activeUserForPosition = function ($position) {
            if (!$position) return null;

            return PositionAssignment::query()
                ->with('user')
                ->where('position_id', $position->id)
                ->where('is_active', true)
                ->whereDate('tanggal_mulai', '<=', today())
                ->where(fn($query) => $query->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
                ->whereHas('user', fn($query) => $query->where('status_user', 'aktif'))
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('created_at')
                ->first()?->user;
        };

        $kspUser = $activeUserForPosition($ksp);
        $kabidUser = $activeUserForPosition($kabid);

        return [
            'pengusul' => [
                'position' => $requesterPosition?->nama_jabatan ?: ($requesterPosition?->level_jabatan ?: 'Pengusul'),
                'name' => $user?->nama,
                'nip' => $user?->nip,
            ],
            'ksp' => [
                'position' => $ksp?->nama_jabatan ?: 'KSP / Ka.Ins',
                'name' => $kspUser?->nama,
                'nip' => $kspUser?->nip,
            ],
            'kabid' => [
                'position' => $kabid?->nama_jabatan ?: 'Kepala Bidang',
                'name' => $kabidUser?->nama,
                'nip' => $kabidUser?->nip,
            ],
        ];
    }

    private function headerLogoData(?string $file): ?string
    {
        if (!$file) {
            return null;
        }

        $path = 'judul_header/' . basename($file);
        if (!Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($path));
    }

    private function generateNomorRkbu()
    {
        $tahun = date('Y');

        $last = Rkbu::whereYear('created_at', $tahun)
            ->count();

        $urut = str_pad(
            $last + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        return "RKBU-{$tahun}-{$urut}";
    }

    private function analysisRules(): array
    {
        $required = auth()->user()->hasRole('Super Admin') ? 'nullable' : 'required';

        return [
            'latar_belakang' => $required . '|string',
            'pembahasan_analisis' => $required . '|string',
            'maksud_tujuan' => $required . '|string',
            'target_sasaran' => $required . '|string',
            'standar_kebutuhan' => $required . '|integer|min:0',
            'eksisting' => $required . '|integer|min:0',
            'kondisi_baik' => $required . '|integer|min:0',
            'kondisi_rusak_berat' => $required . '|integer|min:0',
            'user_pengguna' => $required . '|string',
        ];
    }

    private function subKategoriOptions()
    {
        return SubKategoriRkbu::query()->whereHas('kategori.jenis_kategori_rkbu', function ($query) {
            $query->whereIn('nama_jenis_kategori_rkbu', ['Modal Kantor', 'Modal Kantor Lainnya']);
        });
    }
}
