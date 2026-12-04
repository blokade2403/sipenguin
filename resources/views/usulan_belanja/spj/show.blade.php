@extends('layouts.main')

@section('title', 'Detail SPJ')

@section('content')
    <div class="card card-flush shadow-sm spj-detail-shell">
        @php
            $statusSpjTone = match (strtolower((string) $spj->status_spj)) {
                'selesai', 'approved', 'disetujui' => 'success',
                'ditolak', 'rejected' => 'danger',
                'proses', 'pending', 'diproses' => 'primary',
                default => 'warning',
            };
        @endphp
        <div class="card-header border-0 spj-detail-hero pt-6 pb-5">
            <div class="d-flex align-items-center gap-4">
                <div class="spj-detail-heading-icon"><i class="ki-duotone ki-document fs-2x text-primary"><span class="path1"></span><span class="path2"></span></i></div>
                <div>
                    <h3 class="card-title fw-bold text-gray-900 mb-1">Detail SPJ {{ $spj->nomor_urut }}</h3>
                    <div class="text-muted fs-7">{{ $spj->no_usulan_belanja }}-{{ str_pad((string) $spj->nomor_urut, 2, '0', STR_PAD_LEFT) }}
                        <span class="mx-2">•</span>{{ $namaPerusahaan ?? 'Penyedia belum ditentukan' }}
                    </div>
                </div>
            </div>
            <div class="card-toolbar">
                @if ($direkturApproved ?? false)
                    <a href="{{ route('usulan-belanja.spj.report', $spj->id) }}" target="_blank" rel="noopener" class="btn btn-light-primary me-2">
                        <i class="fas fa-eye me-1"></i>Preview PDF
                    </a>
                    <a href="{{ route('usulan-belanja.spj.report', ['spj' => $spj->id, 'download' => 1]) }}" class="btn btn-primary me-3">
                        <i class="fas fa-download me-1"></i>Unduh PDF
                    </a>
                @endif
                <span class="badge badge-light-{{ $statusSpjTone }} fs-7 me-3 spj-status-badge">{{ $spj->status_spj ?: 'Belum diproses' }}</span>
                <a href="{{ route('usulan-belanja.spj.index') }}" class="btn btn-light-primary">
                    <i class="ki-duotone ki-arrow-left fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>Kembali
                </a>
            </div>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Perubahan tidak dapat disimpan.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    @if ($errors->has('idpaket') && (auth()->user()->hasRole('Administrator') || auth()->user()->hasRole('Super Admin')))
                        <a href="{{ route('usulan-belanja.pengadaan.assignments') }}" class="btn btn-sm btn-light-danger mt-3">
                            Atur Penugasan Pendukung PPK
                        </a>
                    @endif
                </div>
            @endif
            <div class="row g-3 mb-7">
                <div class="col-12 col-sm-6 col-xl-3"><div class="spj-detail-stat"><span>Nomor Usulan</span><strong>{{ $spj->usulanBelanja?->no_usulan_belanja ?? '-' }}</strong></div></div>
                <div class="col-12 col-sm-6 col-xl-3"><div class="spj-detail-stat"><span>Pengusul</span><strong>{{ $spj->usulanBelanja?->nama_pengusul ?? '-' }}</strong></div></div>
                <div class="col-12 col-sm-6 col-xl-3"><div class="spj-detail-stat"><span>Penyedia</span><strong>{{ $namaPerusahaan ?? '-' }}</strong></div></div>
                <div class="col-12 col-sm-6 col-xl-3"><div class="spj-detail-stat"><span>Tahun Anggaran</span><strong>{{ $spj->usulanBelanja?->tahunAnggaran?->nama_tahun_anggaran ?? '-' }}</strong></div></div>
            </div>

            <div class="card card-bordered shadow-xs mb-7 spj-detail-info-card">
                <div class="card-header min-h-60px bg-light">
                    <h4 class="card-title fw-bold text-gray-800"><i class="ki-duotone ki-category fs-3 text-primary me-2"><span class="path1"></span><span class="path2"></span></i>Informasi Program dan RKBU</h4>
                </div>
                <div class="card-body py-2">
                    @php
                        $rkbuInfo = $spj->usulanBelanja?->rkbu;
                        $subKategoriInfo = $rkbuInfo?->subKategoriRkbu;
                        $subKegiatanInfo = $rkbuInfo?->subKegiatan;
                        $sumberDanaInfo = $spj->usulanBelanja?->sumberDana ?? $rkbuInfo?->sumberDana;
                    @endphp
                    <div class="row g-0">
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row"><span>Program</span><strong>{{ $program?->kode_program }} {{ $program?->nama_program ?? '-' }}</strong></div></div>
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row"><span>Kegiatan</span><strong>{{ $kegiatan?->kode_kegiatan }} {{ $kegiatan?->nama_kegiatan ?? '-' }}</strong></div></div>
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row"><span>Subkegiatan</span><strong>{{ $subKegiatanInfo?->kode_sub_kegiatan }} {{ $subKegiatanInfo?->nama_sub_kegiatan ?? '-' }}</strong></div></div>
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row"><span>Rekening Belanja</span><strong>{{ $rekeningBelanja?->kode_rekening_belanja }} {{ $rekeningBelanja?->nama_rekening_belanja ?? '-' }}</strong></div></div>
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row"><span>Sub Kategori RKBU</span><strong>{{ $subKategoriInfo?->kode_sub_kategori_rkbu }} {{ $subKategoriInfo?->nama_sub_kategori_rkbu ?? '-' }}</strong></div></div>
                        <div class="col-12 col-lg-6"><div class="spj-detail-info-row spj-source-fund-row"><span>Sumber Dana</span><strong><span class="spj-source-fund-badge"><i class="fas fa-coins" aria-hidden="true"></i>{{ $sumberDanaInfo?->nama_sumber_dana ?? 'Belum ditentukan' }}</span></strong></div></div>
                    </div>
                </div>
            </div>

           

            @if ($isPaid)
                <div class="alert alert-warning d-flex align-items-center mb-6">
                    <i class="ki-duotone ki-lock fs-2 me-3"><span class="path1"></span><span class="path2"></span></i>
                    SPJ ini sudah memiliki pembayaran. Item dikunci agar dokumen dan nilai pembayaran tidak berubah.
                </div>
            @endif

            @if ($canManageItems)
                <details class="spj-add-items mb-6">
                    <summary class="btn btn-sm btn-light-success">
                        <i class="ki-duotone ki-plus fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>Tambah Item
                    </summary>
                    <div class="table-responsive mt-4">
                        <table class="table table-row-bordered align-middle gy-3">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Nama Item</th>
                                    <th>Nomor RKBU</th>
                                    <th>Sisa Volume Usulan</th>
                                    <th style="width: 220px">Volume Ditambahkan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($availableItems as $availableItem)
                                    <tr>
                                        <td>{{ $availableItem->nama_barang }}</td>
                                        <td>{{ $availableItem->nomor_rkbu }}</td>
                                        <td>{{ rtrim(rtrim(number_format($availableItem->spj_remaining_volume, 3, ',', '.'), '0'), ',') }}
                                            {{ $availableItem->satuan_1 }}</td>
                                        <td>
                                            <form method="POST"
                                                action="{{ route('usulan-belanja.spj.items.add', $spj->id) }}"
                                                id="add-item-{{ $availableItem->link_id }}">
                                                @csrf
                                                <input type="hidden" name="item_id" value="{{ $availableItem->link_id }}">
                                                <input type="number" name="volume" min="0.001"
                                                    max="{{ $availableItem->spj_remaining_volume }}" step="0.001"
                                                    class="form-control form-control-sm" required>
                                            </form>
                                        </td>
                                        <td><button type="submit" form="add-item-{{ $availableItem->link_id }}"
                                                class="btn btn-sm btn-primary">Tambah</button></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">Tidak ada item dengan sisa volume
                                            untuk ditambahkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif

            <div class="card card-bordered shadow-xs mb-7 spj-items-card">
                <div class="card-header bg-light min-h-65px">
                    <div>
                        <h4 class="card-title fw-bold text-gray-800 mb-1">Item dalam SPJ</h4>
                        <span class="text-muted fs-7">Rincian barang, volume, dan nilai pengadaan.</span>
                    </div>
                    <div class="card-toolbar d-flex flex-wrap gap-2">
                        <span class="badge badge-light-primary px-3 py-2">{{ $items->count() }} item</span>
                        <span class="badge badge-light-success px-3 py-2">Total Rp {{ number_format((float) $items->sum('total_anggaran') + (float) $items->sum('total_ppn'), 0, ',', '.') }}</span>
                    </div>
                </div>
                <div class="card-body pt-4">
                    <div class="table-responsive">
                        <table id="spj-items-table" class="table table-row-dashed table-hover align-middle gy-4 spj-items-table">
                    <thead>
                        <tr class="fw-bold text-muted">
                            <th>No.</th>
                            <th>Nama Item</th>
                            <th>Spesifikasi</th>
                            <th>Nomor RKBU</th>
                            <th class="text-end">Volume</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Total + PPN</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->nama_barang }}</td>
                                <td>{{ $item->spesifikasi ?: '-' }}</td>
                                <td>{{ $item->nomor_rkbu }}</td>
                                <td class="text-end">{{ $item->volume }} {{ $item->satuan_1 }}</td>
                                <td class="text-end">Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-end">Rp
                                    {{ number_format((float) $item->total_anggaran + (float) $item->total_ppn, 0, ',', '.') }}
                                </td>
                                <td class="spj-item-action-cell">
                                    <div class="spj-item-actions">
                                    @if ($canManageItems)
                                    <details>
                                        <summary class="btn btn-sm btn-light-primary">Edit</summary>
                                        <form method="POST"
                                            action="{{ route('usulan-belanja.spj.items.update', [$spj->id, $item->spj_detail_id]) }}"
                                            class="mt-3" style="min-width: 260px">
                                            @csrf
                                            @method('PUT')
                                            <div class="mb-2">
                                                <label class="form-label">Spesifikasi</label>
                                                <textarea name="spesifikasi" rows="2" class="form-control">{{ $item->spesifikasi }}</textarea>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Volume ({{ $item->satuan_1 }})</label>
                                                <input type="number" name="volume" min="0.001" step="0.001"
                                                    value="{{ $item->volume }}" class="form-control" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Harga Satuan (Rp)</label>
                                                <input type="number" name="harga_satuan" min="0" step="0.01"
                                                    value="{{ $item->harga_satuan }}" class="form-control" required>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                        </form>
                                    </details>
                                    @if ($canManageItems)
                                        <form method="POST"
                                            action="{{ route('usulan-belanja.spj.items.delete', [$spj->id, $item->spj_detail_id]) }}"
                                            class="m-0" onsubmit="return confirm('Hapus item ini dari SPJ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light-danger">Hapus</button>
                                        </form>
                                    @endif
                                    @elseif ($isPaid)
                                        <button type="button" class="btn btn-sm btn-light-primary" disabled title="SPJ sudah dibayar">Edit</button>
                                        @if ($isAdmin || $canManageItemRoles)
                                            <button type="button" class="btn btn-sm btn-light-danger" disabled title="SPJ sudah dibayar">Hapus</button>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="6" class="text-end">Total</td>
                            <td class="text-end">Rp
                                {{ number_format((float) $items->sum('total_anggaran') + (float) $items->sum('total_ppn'), 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            @if ($isSuperAdmin)
            <div class="card card-bordered shadow-xs mb-7 spj-change-history">
                <div class="card-header bg-light min-h-65px">
                    <div>
                        <h4 class="card-title fw-bold text-gray-800 mb-1">Riwayat Perubahan Usulan Belanja</h4>
                        <span class="text-muted fs-7">Riwayat hanya untuk item dalam SPJ ini, dengan perbandingan data sebelum dan sesudah.</span>
                    </div>
                    <span class="badge badge-light-primary">{{ $changeHistoryCount }} perubahan · {{ $changeHistory->count() }} item</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="spj-change-history-table" class="table table-row-dashed table-hover align-middle gy-2 mb-0">
                            <thead>
                                <tr class="fw-bold text-muted">
                                    <th>Item</th>
                                    <th>Riwayat perubahan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($changeHistory as $itemHistory)
                                    <tr>
                                        <td class="spj-history-item-name">{{ $itemHistory['nama_barang'] ?: 'Nama barang tidak tersedia' }}</td>
                                        <td>
                                            <div class="spj-history-list">
                                                @foreach ($itemHistory['entries'] as $entry)
                                                    <section class="spj-history-change">
                                                        <div class="spj-history-change-heading">
                                                            <span class="fw-semibold">{{ $entry->created_at?->format('d-m-Y H:i:s') ?? '-' }}</span>
                                                            <span class="badge badge-light-primary">{{ ucfirst($entry->aksi) }}</span>
                                                            <span class="text-muted">Oleh {{ $entry->user?->nama ?? 'Akun dihapus' }}</span>
                                                        </div>
                                                        <div class="spj-history-values">
                                                            <div class="spj-history-value-panel">
                                                                <div class="spj-history-value-title">Data sebelum</div>
                                                                @forelse ($entry->riwayat_sebelum_display ?? [] as $value)
                                                                    <div><strong>{{ $value['label'] }}:</strong> {{ $value['value'] }}</div>
                                                                @empty
                                                                    <span class="text-muted">—</span>
                                                                @endforelse
                                                            </div>
                                                            <div class="spj-history-value-panel is-after">
                                                                <div class="spj-history-value-title">Data sesudah</div>
                                                                @forelse ($entry->riwayat_sesudah_display ?? [] as $value)
                                                                    <div><strong>{{ $value['label'] }}:</strong> {{ $value['value'] }}</div>
                                                                @empty
                                                                    <span class="text-muted">—</span>
                                                                @endforelse
                                                            </div>
                                                        </div>
                                                    </section>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted py-7">Belum ada riwayat perubahan untuk item pada SPJ ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
          <div class="card card-bordered shadow-xs mb-7 spj-verification-card">
                <div class="card-header bg-light min-h-65px">
                    <div>
                        <h4 class="card-title fw-bold text-gray-800 mb-1">Status Verifikasi Dokumen</h4>
                        <span class="text-muted fs-7">Checklist mengikuti workflow yang berlaku untuk subkategori RKBU SPJ ini.</span>
                    </div>
                    @if ($workflowChecklist->isNotEmpty())
                        <span class="badge badge-light-primary">{{ $workflowChecklist->where('done', true)->count() }} / {{ $workflowChecklist->count() }} tahap selesai</span>
                    @endif
                </div>
                <div class="card-body">
                    @if ($workflowChecklist->isNotEmpty())
                        <div class="row g-3 spj-workflow-step-grid">
                            @foreach ($workflowChecklist as $workflowStatus)
                                <div class="col-12 col-sm-6 col-xl-4 col-xxl-3">
                                    <article class="spj-workflow-step-card {{ $workflowStatus['done'] ? 'is-done' : 'is-pending' }}">
                                        <div class="spj-workflow-step-icon"><i class="fas {{ $workflowStatus['done'] ? 'fa-check' : 'fa-clock' }}"></i></div>
                                        <div class="spj-workflow-step-copy">
                                            <span class="spj-workflow-step-order">Tahap {{ $workflowStatus['order'] ?? $loop->iteration }}</span>
                                            <strong>{{ $workflowStatus['name'] }}</strong>
                                            <span class="badge badge-light-{{ $workflowStatus['done'] ? 'success' : 'warning' }}">{{ $workflowStatus['done'] ? 'Selesai' : 'Menunggu' }}</span>
                                            @if ($workflowStatus['acted_at'])
                                                <small>{{ \Carbon\Carbon::parse($workflowStatus['acted_at'])->translatedFormat('d M Y, H:i') }}</small>
                                            @endif
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-muted text-center py-7">Workflow pengadaan belum memiliki step untuk subkategori ini.</div>
                    @endif
                </div>
            </div>
        </div>
        
    </div>
        <section class="spj-workflow-section mt-7">
            <div class="spj-workflow-heading">
                <div class="spj-detail-heading-icon"><i class="ki-duotone ki-route fs-2x text-primary"><span class="path1"></span><span class="path2"></span></i></div>
                <div>
                    <h4 class="fw-bold text-gray-900 mb-1">Rangkaian Tahap SPJ</h4>
                    <div class="text-muted fs-7">Status tiap tahap, formulir, dokumen, dan riwayat proses.</div>
                </div>
            </div>
            <div class="spj-workflow-content">
                      @if ($canViewPengadaanPanel ?? false)
                <div class="mt-8">
                    @include('usulan_belanja.pengadaan.show', $pengadaanPanelData ?? [])
                </div>
            @else
                <div class="alert alert-light-info mb-0">Pratinjau verifikasi barang dan pembayaran hanya tersedia bagi pengusul dan validator yang terlibat.</div>
            @endif
            </div>
        </section>

<style>
    .spj-detail-shell { overflow: hidden; border: 1px solid #edf0f5; border-radius: 16px; box-shadow: 0 8px 28px rgba(31,45,61,.045) !important; }
    .spj-detail-shell > .card-header { flex-wrap: wrap; gap: 14px; }
    .spj-detail-hero { background: linear-gradient(115deg,#edf5ff 0%,#fff 75%); border-bottom: 1px solid #e8edf5 !important; }
    .spj-detail-heading-icon { display: grid; place-items: center; flex: 0 0 52px; width: 52px; height: 52px; border-radius: 15px; background: #fff; box-shadow: 0 5px 18px #3e7eff18; }
    .spj-status-badge { padding: .6rem .85rem; border-radius: 999px; font-weight: 700; }
    .spj-detail-stat { display: flex; flex-direction: column; justify-content: center; min-height: 96px; height: 100%; gap: 8px; padding: 17px 19px; border: 1px solid #e8edf5; border-radius: 13px; background: linear-gradient(145deg,#fff,#fbfdff); box-shadow: 0 4px 14px rgba(31,45,61,.035); transition: transform .15s ease, box-shadow .15s ease; }
    .spj-detail-stat:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(31,45,61,.07); }
    .spj-detail-stat span { color: #8a94a6; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .spj-detail-stat strong { color: #263449; font-size: 14px; font-weight: 700; overflow-wrap: anywhere; }
    .spj-detail-info-card, .spj-items-card { overflow: hidden; border: 1px solid #e9edf4 !important; border-radius: 14px; box-shadow: 0 4px 16px rgba(31,45,61,.035) !important; }
    .spj-verification-card { overflow: hidden; border: 1px solid #e9edf4 !important; border-radius: 14px; box-shadow: 0 4px 16px rgba(31,45,61,.035) !important; }
    .spj-verification-card > .card-header { border-bottom: 1px solid #edf0f5; }
    .spj-workflow-step-card { display: flex; align-items: flex-start; gap: 13px; min-height: 118px; height: 100%; padding: 16px; border: 1px solid #e8edf4; border-radius: 13px; background: #fff; box-shadow: 0 3px 12px rgba(31,45,61,.035); transition: transform .16s ease, box-shadow .16s ease; }
    .spj-workflow-step-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(31,45,61,.08); }
    .spj-workflow-step-card.is-done { border-color: #d5eee1; background: linear-gradient(145deg,#f5fcf8,#fff 72%); }
    .spj-workflow-step-card.is-pending { border-color: #f1e4bf; background: linear-gradient(145deg,#fffaf0,#fff 72%); }
    .spj-workflow-step-icon { display: grid; place-items: center; flex: 0 0 36px; width: 36px; height: 36px; border-radius: 11px; background: #e5f6ec; color: #159451; }
    .spj-workflow-step-card.is-pending .spj-workflow-step-icon { background: #fff0ca; color: #bc8300; }
    .spj-workflow-step-copy { display: flex; flex-direction: column; align-items: flex-start; gap: 7px; min-width: 0; }
    .spj-workflow-step-copy strong { color: #263449; font-size: 13px; line-height: 1.4; overflow-wrap: anywhere; }
    .spj-workflow-step-copy small, .spj-workflow-step-order { color: #8994a5; font-size: 11px; }
    .spj-workflow-step-copy .badge { padding: 5px 9px; }
    .spj-detail-info-card > .card-header, .spj-items-card > .card-header { border-bottom: 1px solid #edf0f5; background: #f8faff !important; }
    .spj-detail-info-row { display: flex; align-items: flex-start; gap: 15px; height: calc(100% - 12px); min-height: 58px; margin: 6px; padding: 12px 14px; border: 1px solid #edf0f5; border-radius: 10px; background: #fff; }
    .spj-detail-info-row span { flex: 0 0 145px; color: #8a94a6; font-size: 12px; font-weight: 650; }
    .spj-detail-info-row strong { color: #344054; font-size: 13px; font-weight: 650; overflow-wrap: anywhere; }
    .spj-source-fund-row { border-color: #cfe4ff; background: linear-gradient(110deg, #eff7ff 0%, #fff 100%); }
    .spj-source-fund-badge { display: inline-flex; align-items: center; gap: 8px; padding: 7px 11px; border: 1px solid #b9dcff; border-radius: 999px; background: #e3f2ff; color: #0875c9; font-weight: 750; }
    .spj-add-items summary { list-style: none; cursor: pointer; width: fit-content; }
    .spj-add-items summary::-webkit-details-marker { display: none; }
    .spj-items-table { min-width: 900px; }
    .spj-items-table tbody td { font-size: 13px; line-height: 1.45; }
    .spj-items-table thead th { color: #7e8299; background: #f5f8fa; font-size: 11px; text-transform: uppercase; white-space: nowrap; }
    .spj-items-table tbody tr:hover { background: #f8fbff; }
    .spj-change-history { font-size: 12px; }
    .spj-change-history .card-title { font-size: 15px; }
    .spj-change-history .card-header .text-muted { font-size: 11px !important; }
    .spj-change-history table th { font-size: 11px; }
    .spj-change-history table td { font-size: 12px; line-height: 1.45; }
    .spj-change-history .small { font-size: 11px !important; line-height: 1.45; }
    .spj-change-history .badge { font-size: 10px; }
    .spj-history-item-name { min-width: 180px; color: #263449; font-weight: 700; vertical-align: top !important; }
    .spj-history-list { display: grid; gap: 10px; min-width: 580px; }
    .spj-history-change { overflow: hidden; border: 1px solid #e6ebf2; border-radius: 9px; background: #fff; }
    .spj-history-change-heading { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 11px; border-bottom: 1px solid #edf0f5; background: #f8fafc; color: #596579; }
    .spj-history-values { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .spj-history-value-panel { min-width: 0; padding: 9px 11px; color: #596579; line-height: 1.55; overflow-wrap: anywhere; }
    .spj-history-value-panel + .spj-history-value-panel { border-left: 1px solid #edf0f5; }
    .spj-history-value-panel.is-after { background: #fbfdff; }
    .spj-history-value-title { margin-bottom: 4px; color: #8a94a6; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .spj-detail-shell .form-control, .spj-detail-shell .form-select { border-radius: 8px; }
    .spj-detail-shell .btn { border-radius: 8px; }
    .spj-item-action-cell { width: 132px; min-width: 132px; white-space: nowrap; }
    .spj-item-actions { display: flex; align-items: center; gap: 6px; }
    .spj-item-actions details { margin: 0; }
    .spj-item-actions summary { list-style: none; cursor: pointer; }
    .spj-item-actions summary::-webkit-details-marker { display: none; }
    .spj-item-actions .btn { padding: 7px 10px; font-size: 12px; }
    .spj-workflow-heading { display: flex; align-items: center; gap: 15px; margin-bottom: 14px; padding: 18px 20px; border: 1px solid #e7efff; border-radius: 14px; background: linear-gradient(110deg, #f2f7ff, #fff 68%); }
    .spj-workflow-content { padding: 0 2px; }
    .spj-workflow-content > .mt-8 { margin-top: 0 !important; }
    .spj-workflow-process { display: flex; flex-direction: column; gap: 18px; margin-top: 18px; }
    .spj-workflow-current-heading { display: flex; align-items: center; gap: 16px; padding: 20px 22px; border: 1px solid #dfeaff; border-radius: 16px; background: linear-gradient(115deg,#edf5ff,#fff 72%); box-shadow: 0 5px 18px rgba(31,45,61,.035); }
    .spj-workflow-current-heading h4 { color: #1d2d44; font-weight: 750; }
    .spj-workflow-current-heading p { color: #7d899b; font-size: 13px; }
    .spj-workflow-current-eyebrow, .spj-stage-kicker { display: block; margin-bottom: 5px; color: #5182c4; font-size: 10px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
    .spj-workflow-current-icon { display: grid; place-items: center; flex: 0 0 46px; width: 46px; height: 46px; border-radius: 14px; background: #fff; color: #3284df; box-shadow: 0 4px 14px rgba(50,132,223,.12); font-size: 18px; }
    .spj-workflow-current-badge { flex: 0 0 auto; padding: 9px 12px; white-space: normal; text-align: center; }
    .spj-workflow-process-body { display: flex; flex-direction: column; gap: 18px; }
    .spj-workflow-context { display: flex; flex-wrap: wrap; gap: 8px 20px; padding: 13px 16px; border: 1px solid #e5edf7; border-radius: 12px; background: #f8fbff; color: #5f6d80; font-size: 12px; }
    .spj-workflow-context strong { color: #344054; }
    .spj-stage-summary-card { overflow: hidden; border: 1px solid #e7edf5 !important; border-radius: 15px; box-shadow: 0 5px 18px rgba(31,45,61,.04) !important; }
    .spj-stage-summary-card > .card-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 68px; padding: 15px 20px; border-bottom: 1px solid #edf1f6; background: #f8faff; }
    .spj-stage-summary-card > .card-header .card-title { margin: 0; color: #263449; font-weight: 750; }
    .spj-stage-summary-card > .card-body { padding: clamp(16px,2.5vw,24px); }
    .spj-stage-summary-success { border-color: #d7eee2 !important; }
    .spj-stage-summary-success > .card-header { background: #f3fbf6; }
    .spj-summary-label { display: block; margin-bottom: 5px; color: #8a94a6; font-size: 10px; font-weight: 750; letter-spacing: .05em; text-transform: uppercase; }
    .spj-stage-summary-card .row strong { display: block; color: #344054; font-size: 13px; overflow-wrap: anywhere; }
    .spj-history-event { padding: 15px 17px; border: 1px solid #e8edf4; border-left: 3px solid #82aef2; border-radius: 11px; background: #fff; }
    .spj-history-event + .spj-history-event { margin-top: 10px; }
    .spj-history-event strong { color: #263449; }
    .spj-history-event .spj-history-meta { color: #8994a5; font-size: 11px; }
    .spj-history-event .spj-history-transition { margin-top: 4px; color: #5f6d80; font-size: 12px; }
    @media (max-width: 767.98px) {
        .spj-detail-shell > .card-header { align-items: flex-start; flex-direction: column; padding: 1.2rem !important; }
        .spj-detail-shell > .card-header .card-toolbar { width: 100%; justify-content: space-between; }
        .spj-detail-info-row { flex-direction: column; gap: 3px; }
        .spj-detail-info-row span { flex-basis: auto; }
        .spj-workflow-heading { align-items: flex-start; padding: 15px; }
        .spj-items-card > .card-header { align-items: flex-start; flex-direction: column; gap: 12px; padding-top: 16px; padding-bottom: 16px; }
        .spj-workflow-current-heading { align-items: flex-start; flex-wrap: wrap; padding: 16px; }
        .spj-workflow-current-icon { flex-basis: 40px; width: 40px; height: 40px; }
        .spj-workflow-current-badge { margin-left: 56px; }
        .spj-workflow-context { flex-direction: column; gap: 8px; }
        .spj-stage-summary-card > .card-header { align-items: flex-start; padding: 14px 16px; }
        .spj-history-values { grid-template-columns: 1fr; }
        .spj-history-value-panel + .spj-history-value-panel { border-top: 1px solid #edf0f5; border-left: 0; }
    }
</style>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('#spj-change-history-table').DataTable({
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50],
                order: [],
                autoWidth: false,
                language: {
                    lengthMenu: 'Tampilkan _MENU_ data per halaman',
                    search: 'Cari:',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ item',
                    infoEmpty: 'Menampilkan 0 sampai 0 dari 0 item',
                    zeroRecords: 'Tidak ada riwayat yang cocok dengan pencarian',
                    emptyTable: 'Belum ada riwayat perubahan usulan.',
                    paginate: {
                        first: 'Pertama',
                        last: 'Terakhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            $('#spj-items-table').DataTable({
                pageLength: 5,
                lengthMenu: [5, 10, 25, 50],
                order: [],
                language: {
                    lengthMenu: 'Tampilkan _MENU_ data per halaman',
                    search: 'Cari:',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ item',
                    infoEmpty: 'Menampilkan 0 sampai 0 dari 0 item',
                    zeroRecords: 'Tidak ada item yang cocok dengan pencarian',
                    emptyTable: 'Item SPJ tidak ditemukan.',
                    paginate: {
                        first: 'Pertama',
                        last: 'Terakhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush



