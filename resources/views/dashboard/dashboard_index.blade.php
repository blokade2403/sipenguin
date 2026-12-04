@extends('layouts.main')

@section('content')
    @php
        $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $realisasiProgress = $approvedUsulanBudget > 0
            ? min(100, round($realisasi / $approvedUsulanBudget * 100, 1))
            : 0;
    @endphp

    <section class="dashboard-hero d-flex flex-wrap align-items-center justify-content-between gap-4 mb-6">
        <div class="dashboard-hero-copy">
            <span class="dashboard-eyebrow"><i class="fas fa-chart-pie me-2"></i>Ringkasan keuangan</span>
            <h1 class="fs-2x fw-bold text-gray-900 mb-2">Dashboard Anggaran</h1>
            <div class="text-gray-600">Pantau RKBU, usulan belanja, dan realisasi pembayaran dalam satu tampilan.</div>
            <nav class="dashboard-jumps d-flex flex-wrap gap-2 mt-5" aria-label="Navigasi dashboard">
                <a href="#ringkasan" class="btn btn-sm btn-light-primary"><i class="fas fa-chart-bar me-1"></i>Ringkasan</a>
                <a href="#perbandingan-blud" class="btn btn-sm btn-light-primary"><i class="fas fa-balance-scale me-1"></i>BLUD</a>
                <a href="#perjalanan-anggaran" class="btn btn-sm btn-light-primary"><i class="fas fa-route me-1"></i>Alur anggaran</a>
                <a href="#input-unit" class="btn btn-sm btn-light-primary"><i class="fas fa-sitemap me-1"></i>Input unit</a>
            </nav>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="dashboard-year d-flex align-items-center gap-3">
            <span class="dashboard-year-icon"><i class="fas fa-calendar-alt"></i></span>
            <div class="d-flex flex-column">
            <label for="tahun_anggaran_id" class="text-muted fw-semibold text-nowrap">Tahun anggaran</label>
            <select id="tahun_anggaran_id" name="tahun_anggaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($tahunAnggarans as $tahun)
                    <option value="{{ $tahun->id }}" @selected($tahun->id === $tahunAnggaranId)>
                        {{ $tahun->nama_tahun_anggaran }}{{ $tahun->status === 'aktif' ? ' · Aktif' : '' }}
                    </option>
                @endforeach
            </select>
            </div>
        </form>
    </section>

    @if (! $tahunAnggaran)
        <div class="alert alert-info">Data tahun anggaran belum tersedia.</div>
    @else
        <div class="row g-5 mb-6" id="ringkasan">
            <div class="col-sm-6 col-xxl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-6">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Total Anggaran Rekening Belanja</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ $rupiah($totalAnggaranRekening) }}</div>
                            </div>
                            <span class="dashboard-icon bg-light-primary text-primary"><i class="fas fa-wallet"></i></span>
                        </div>
                        <div class="text-muted fs-7 mt-3">Total pagu seluruh rekening belanja</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-6">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">RKBU Disetujui</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ number_format($approvedRkbu) }}</div>
                            </div>
                            <span class="dashboard-icon bg-light-success text-success"><i class="fas fa-check"></i></span>
                        </div>
                        <div class="text-muted fs-7 mt-3">Nilai disetujui: {{ $rupiah($approvedRkbuBudget) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-6">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Usulan Belanja Aktif</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ $rupiah($usulanBudget) }}</div>
                            </div>
                            <span class="dashboard-icon bg-light-info text-info"><i class="fas fa-file-invoice-dollar"></i></span>
                        </div>
                        <div class="text-muted fs-7 mt-3">{{ number_format($usulanCount) }} usulan · proses, revisi, atau disetujui</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xxl-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-6">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted fw-semibold mb-2">Realisasi Pembayaran</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ $rupiah($realisasi) }}</div>
                            </div>
                            <span class="dashboard-icon bg-light-warning text-warning"><i class="fas fa-money-bill-wave"></i></span>
                        </div>
                        <div class="text-muted fs-7 mt-3">{{ $realisasiProgress }}% dari nilai usulan yang disetujui</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3" id="perbandingan-blud">
            <h2 class="fs-4 fw-bold text-gray-900 mb-1">Perbandingan Pagu dan Belanja BLUD</h2>
            <div class="text-muted">Pagu rekening dibandingkan dengan total RKBU BLUD berstatus disetujui</div>
        </div>
        <div class="row g-5 mb-6">
            @php
                $bludCards = array_merge([['label' => 'Total Belanja BLUD', 'pagu' => $bludComparisonTotal['pagu'], 'belanja' => $bludComparisonTotal['belanja'], 'selisih' => $bludComparisonTotal['selisih']]], $bludComparisonCategories->all());
            @endphp
            @foreach ($bludCards as $bludCard)
                <div class="col-sm-6 col-xxl-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-6">
                            <div class="text-muted fw-semibold mb-2">{{ $bludCard['label'] }}</div>
                            <div class="fs-2 fw-bold text-gray-900">Belanja: {{ $rupiah($bludCard['belanja']) }}</div>
                            <div class="text-muted fs-7 mt-3">Pagu: {{ $rupiah($bludCard['pagu']) }}</div>
                            <div class="fw-semibold fs-7 mt-1 {{ $bludCard['selisih'] < 0 ? 'text-danger' : 'text-success' }}">
                                {{ $bludCard['selisih'] < 0 ? 'Melebihi pagu: ' . $rupiah(abs($bludCard['selisih'])) : 'Sisa pagu: ' . $rupiah($bludCard['selisih']) }}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm mb-6">
            <div class="card-header border-0 pt-6">
                <div class="card-title d-flex flex-column"><h3 class="fw-bold text-gray-900 mb-1">Selisih Pagu per Rekening BLUD</h3><span class="text-muted fs-7">Belanja dihitung dari RKBU BLUD yang sudah disetujui</span></div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-row-bordered table-row-gray-300 align-middle gy-3">
                        <thead><tr class="text-muted fw-bold fs-7 text-uppercase"><th>No.</th><th>Rekening Belanja</th><th class="text-end">Pagu BLUD</th><th class="text-end">Belanja Disetujui</th><th class="text-end">Selisih</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($bludAccountComparison as $index => $account)
                                <tr>
                                    <td class="text-muted">{{ $index + 1 }}</td>
                                    <td><div class="fw-semibold text-gray-900">{{ $account['name'] }}</div><div class="text-muted fs-7">Kode {{ $account['code'] }}</div></td>
                                    <td class="text-end">{{ $rupiah($account['pagu']) }}</td>
                                    <td class="text-end">{{ $rupiah($account['belanja']) }}</td>
                                    <td class="text-end fw-semibold {{ $account['selisih'] < 0 ? 'text-danger' : 'text-success' }}">{{ $rupiah(abs($account['selisih'])) }}</td>
                                    <td><span class="badge badge-light-{{ $account['selisih'] < 0 ? 'danger' : 'success' }}">{{ $account['selisih'] < 0 ? 'Melebihi pagu' : 'Sisa pagu' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-8">Belum ada pagu BLUD pada tahun anggaran ini.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr class="fw-bold bg-light-primary"><th colspan="2">TOTAL BLUD</th><th class="text-end">{{ $rupiah($bludComparisonTotal['pagu']) }}</th><th class="text-end">{{ $rupiah($bludComparisonTotal['belanja']) }}</th><th class="text-end">{{ $rupiah(abs($bludComparisonTotal['selisih'])) }}</th><th>{{ $bludComparisonTotal['selisih'] < 0 ? 'Melebihi pagu' : 'Sisa pagu' }}</th></tr></tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-5 g-xl-8" id="perjalanan-anggaran">
            <div class="col-xl-7">
                <div class="card h-100">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title d-flex flex-column">
                            <h3 class="fw-bold text-gray-900 mb-1">Anggaran RKBU per Jenis Kategori</h3>
                            <span class="text-muted fs-7">Total nilai RKBU selain status ditolak</span>
                        </div>
                    </div>
                    <div class="card-body pt-2">
                        @forelse ($categoryChart as $category)
                            <div class="mb-6">
                                <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                                    <span class="fw-semibold text-gray-800">{{ $category['kategori'] }}</span>
                                    <span class="text-muted text-nowrap">{{ $rupiah($category['total']) }}</span>
                                </div>
                                <div class="progress h-8px bg-light-primary">
                                    <div class="progress-bar bg-primary rounded" role="progressbar" style="width: {{ min(100, $category['persentase']) }}%" aria-valuenow="{{ $category['persentase'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="text-muted fs-8 mt-1">{{ $category['persentase'] }}% dari total anggaran RKBU</div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-10">Belum ada data anggaran RKBU untuk tahun ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card h-100">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title d-flex flex-column">
                            <h3 class="fw-bold text-gray-900 mb-1">Perjalanan Anggaran</h3>
                            <span class="text-muted fs-7">Dari perencanaan sampai pembayaran</span>
                        </div>
                    </div>
                    <div class="card-body pt-2">
                        <div class="budget-flow-item">
                            <span class="budget-flow-dot bg-primary"></span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="fw-semibold text-gray-800">Anggaran RKBU</span>
                                    <span class="fw-bold text-gray-900 text-nowrap">{{ $rupiah($rkbuBudget) }}</span>
                                </div>
                                <div class="text-muted fs-8">{{ number_format($totalRkbu) }} RKBU</div>
                            </div>
                        </div>
                        <div class="budget-flow-item">
                            <span class="budget-flow-dot bg-success"></span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="fw-semibold text-gray-800">RKBU disetujui</span>
                                    <span class="fw-bold text-gray-900 text-nowrap">{{ $rupiah($approvedRkbuBudget) }}</span>
                                </div>
                                <div class="text-muted fs-8">{{ number_format($approvedRkbu) }} RKBU</div>
                            </div>
                        </div>
                        <div class="budget-flow-item">
                            <span class="budget-flow-dot bg-info"></span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="fw-semibold text-gray-800">Usulan belanja disetujui</span>
                                    <span class="fw-bold text-gray-900 text-nowrap">{{ $rupiah($approvedUsulanBudget) }}</span>
                                </div>
                                <div class="text-muted fs-8">{{ number_format($approvedUsulanCount) }} usulan</div>
                            </div>
                        </div>
                        <div class="budget-flow-item budget-flow-last">
                            <span class="budget-flow-dot bg-warning"></span>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between gap-3">
                                    <span class="fw-semibold text-gray-800">Realisasi pembayaran</span>
                                    <span class="fw-bold text-gray-900 text-nowrap">{{ $rupiah($realisasi) }}</span>
                                </div>
                                <div class="text-muted fs-8">Berdasarkan total transaksi pembayaran yang tercatat</div>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-top">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted fw-semibold">Realisasi terhadap usulan disetujui</span>
                                <span class="fw-bold text-gray-900">{{ $realisasiProgress }}%</span>
                            </div>
                            <div class="progress h-8px bg-light-warning">
                                <div class="progress-bar bg-warning rounded" role="progressbar" style="width: {{ $realisasiProgress }}%" aria-valuenow="{{ $realisasiProgress }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-5 g-xl-8 mt-1">
            <div class="col-xl-8" id="input-unit">
                <div class="card h-100">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title d-flex flex-column">
                            <h3 class="fw-bold text-gray-900 mb-1">Daftar Inputan Unit</h3>
                            <span class="text-muted fs-7">Nilai usulan belanja dan RKBU per unit; RKBU tervalidasi hanya dihitung setelah validator terakhir menyetujui.</span>
                        </div>
                    </div>
                    <div class="card-body pt-2">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                            <label class="d-flex align-items-center gap-2 mb-0 text-muted fs-7" for="unit-page-size">
                                Tampilkan
                                <select id="unit-page-size" class="form-select form-select-sm w-auto" data-no-select2 aria-label="Jumlah entri per halaman">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                                entri
                            </label>
                            <div class="dashboard-table-search">
                                <i class="fas fa-search" aria-hidden="true"></i>
                                <input type="search" id="unit-search" class="form-control form-control-sm" placeholder="Cari nama unit..." aria-label="Cari nama unit">
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                                <thead><tr class="fw-bold text-muted"><th>No.</th><th>Nama Unit</th><th class="text-end">Total Usulan Belanja</th><th class="text-end">Masih Draft</th><th class="text-end">Perlu Validasi Usulan</th><th class="text-end">Usulan Disetujui</th><th class="text-end">Usulan Ditolak</th><th class="text-end">Total RKBU Diajukan</th><th class="text-end">RKBU Draft</th><th class="text-end">RKBU Tervalidasi Akhir</th><th class="text-end">RKBU Ditolak</th></tr></thead>
                                <tbody>
                                    @forelse ($unitInputan as $index => $unit)
                                        <tr data-unit-row><td data-unit-number>{{ $index + 1 }}</td><td class="fw-semibold text-gray-800">{{ $unit->nama_unit }}</td><td class="text-end">{{ $rupiah($unit->total_usulan) }}</td><td class="text-end text-warning fw-semibold">{{ $rupiah($unit->draft_usulan) }}</td><td class="text-end">{{ $rupiah($unit->perlu_validasi) }}</td><td class="text-end text-success fw-semibold">{{ $rupiah($unit->tervalidasi_akhir) }}</td><td class="text-end text-danger">{{ $rupiah($unit->ditolak) }}</td><td class="text-end">{{ $rupiah($unit->rkbu_diajukan) }}</td><td class="text-end text-warning fw-semibold">{{ $rupiah($unit->rkbu_draft) }}</td><td class="text-end text-success fw-semibold">{{ $rupiah($unit->rkbu_tervalidasi_akhir) }}</td><td class="text-end text-danger">{{ $rupiah($unit->rkbu_ditolak) }}</td></tr>
                                    @empty
                                        <tr><td colspan="11" class="text-center text-muted py-8">Belum ada inputan unit pada tahun anggaran ini.</td></tr>
                                    @endforelse
                                    <tr id="unit-no-results" class="d-none"><td colspan="11" class="text-center text-muted py-8">Tidak ada data yang cocok dengan pencarian.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                            <span id="unit-table-info" class="text-muted fs-7" aria-live="polite"></span>
                            <nav aria-label="Navigasi halaman daftar inputan unit">
                                <ul id="unit-pagination" class="pagination pagination-sm mb-0"></ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header border-0 pt-6"><div class="card-title d-flex flex-column"><h3 class="fw-bold text-gray-900 mb-1">Grafik Anggaran BLUD</h3><span class="text-muted fs-7">Berdasarkan jenis belanja tervalidasi</span></div></div>
                    <div class="card-body pt-2">
                        @foreach ($bludCategoryChart as $category)
                            <div class="mb-6"><div class="d-flex justify-content-between align-items-center gap-3 mb-2"><span class="fw-semibold text-gray-800">{{ $category['label'] }}</span><span class="text-muted text-nowrap">{{ $rupiah($category['total']) }}</span></div><div class="progress h-8px bg-light-primary"><div class="progress-bar bg-primary rounded" role="progressbar" style="width: {{ min(100, $category['persentase']) }}%" aria-valuenow="{{ $category['persentase'] }}" aria-valuemin="0" aria-valuemax="100"></div></div><div class="text-muted fs-8 mt-1">{{ $category['persentase'] }}% dari total BLUD</div></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .dashboard-hero { position: relative; overflow: hidden; padding: clamp(1.25rem, 3vw, 2.25rem); border: 1px solid #e8effa; border-radius: 1rem; background: linear-gradient(120deg, #edf5ff 0%, #fff 68%, #f4f8ff 100%); }
        .dashboard-hero::after { content: ''; position: absolute; width: 220px; height: 220px; right: -70px; top: -110px; border: 30px solid rgba(54, 153, 255, .06); border-radius: 50%; pointer-events: none; }
        .dashboard-hero-copy, .dashboard-year { position: relative; z-index: 1; }
        .dashboard-eyebrow { display: inline-block; margin-bottom: .65rem; color: #3699ff; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .dashboard-year { padding: .8rem 1rem; border: 1px solid #e6edf7; border-radius: .8rem; background: rgba(255, 255, 255, .85); }
        .dashboard-year-icon { display: inline-flex; width: 40px; height: 40px; align-items: center; justify-content: center; color: #3699ff; border-radius: 12px; background: #eef6ff; }
        .dashboard-jumps a { border-radius: .6rem; }
        .dashboard-icon { width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; border-radius: 14px; font-size: 18px; transition: transform .18s ease; }
        #ringkasan .card { border-radius: .9rem; transition: transform .18s ease, box-shadow .18s ease; }
        #ringkasan .card:hover { transform: translateY(-3px); box-shadow: 0 1rem 2rem rgba(30, 50, 80, .08) !important; }
        #ringkasan .card:hover .dashboard-icon { transform: scale(1.08); }
        .dashboard-table-search { position: relative; max-width: 320px; }
        .dashboard-table-search input { min-width: 220px; }
        .dashboard-table-search input { padding-left: 2.3rem; }
        .dashboard-table-search i { position: absolute; z-index: 1; left: .8rem; top: 50%; transform: translateY(-50%); color: #99a1b7; }
        .dashboard-hero, #ringkasan, #perbandingan-blud, #perjalanan-anggaran, #input-unit { scroll-margin-top: 1.5rem; }
        @media (max-width: 575.98px) { .dashboard-year { width: 100%; } .dashboard-year > div { flex: 1; } .dashboard-year select { width: 100%; } }
        @media (prefers-reduced-motion: reduce) { #ringkasan .card, .dashboard-icon { transition: none; } }
        .budget-flow-item { display: flex; gap: 14px; position: relative; padding-bottom: 25px; }
        .budget-flow-item::after { content: ''; position: absolute; left: 7px; top: 17px; bottom: 0; width: 2px; background: #e4e6ef; }
        .budget-flow-last::after { display: none; }
        .budget-flow-dot { position: relative; z-index: 1; margin-top: 4px; width: 16px; height: 16px; border: 4px solid #fff; border-radius: 50%; box-shadow: 0 0 0 1px #e4e6ef; flex: 0 0 16px; }
    </style>
    <script>
        (() => {
            const input = document.getElementById('unit-search');
            if (!input) return;
            const rows = [...document.querySelectorAll('[data-unit-row]')];
            const pageSizeSelect = document.getElementById('unit-page-size');
            const info = document.getElementById('unit-table-info');
            const pagination = document.getElementById('unit-pagination');
            const noResults = document.getElementById('unit-no-results');
            let currentPage = 1;

            const addPageButton = (label, page, { active = false, disabled = false, ariaLabel = label } = {}) => {
                const item = document.createElement('li');
                item.className = `page-item${active ? ' active' : ''}${disabled ? ' disabled' : ''}`;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'page-link';
                button.textContent = label;
                button.setAttribute('aria-label', ariaLabel);
                if (active) button.setAttribute('aria-current', 'page');
                button.disabled = disabled;
                button.addEventListener('click', () => {
                    currentPage = page;
                    render();
                });
                item.append(button);
                pagination.append(item);
            };

            const render = () => {
                const query = input.value.trim().toLocaleLowerCase('id');
                const filteredRows = rows.filter(row => row.textContent.toLocaleLowerCase('id').includes(query));
                const pageSize = Number(pageSizeSelect.value) || 10;
                const pageCount = Math.ceil(filteredRows.length / pageSize);
                currentPage = Math.min(Math.max(currentPage, 1), Math.max(pageCount, 1));
                const start = (currentPage - 1) * pageSize;
                const end = Math.min(start + pageSize, filteredRows.length);

                rows.forEach(row => row.classList.add('d-none'));
                filteredRows.slice(start, end).forEach((row, index) => {
                    row.classList.remove('d-none');
                    row.querySelector('[data-unit-number]').textContent = start + index + 1;
                });
                noResults.classList.toggle('d-none', !rows.length || filteredRows.length > 0);
                info.textContent = filteredRows.length
                    ? `Menampilkan ${start + 1}–${end} dari ${filteredRows.length} entri${filteredRows.length !== rows.length ? ` (difilter dari ${rows.length})` : ''}`
                    : `Menampilkan 0 dari ${rows.length} entri`;

                pagination.replaceChildren();
                if (pageCount <= 1) return;
                addPageButton('‹', currentPage - 1, { disabled: currentPage === 1, ariaLabel: 'Halaman sebelumnya' });
                let firstPage = Math.max(1, currentPage - 3);
                let lastPage = Math.min(pageCount, firstPage + 6);
                firstPage = Math.max(1, lastPage - 6);
                for (let page = firstPage; page <= lastPage; page++) {
                    addPageButton(String(page), page, { active: page === currentPage, ariaLabel: `Halaman ${page}` });
                }
                addPageButton('›', currentPage + 1, { disabled: currentPage === pageCount, ariaLabel: 'Halaman berikutnya' });
            };

            input.addEventListener('input', () => {
                currentPage = 1;
                render();
            });
            pageSizeSelect.addEventListener('change', () => {
                currentPage = 1;
                render();
            });
            render();
        })();
    </script>
@endsection
