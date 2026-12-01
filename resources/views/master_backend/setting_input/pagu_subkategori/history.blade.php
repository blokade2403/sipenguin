@extends('layouts.main')

@section('content')
    @php($rupiah = fn ($value) => $value === null ? '—' : 'Rp ' . number_format((float) $value, 0, ',', '.'))
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-6">
        <div>
            <h1 class="fs-2 fw-bold text-gray-900 mb-1">Riwayat Pagu Subkategori</h1>
            <div class="text-muted">{{ $paguSubkategori->jenis_sumber_dana }} · {{ $paguSubkategori->subKategoriRkbu?->nama_sub_kategori_rkbu ?? 'Subkategori' }}</div>
        </div>
        <a href="{{ route('pagu_subkategori.index', ['tahun_anggaran_id' => $paguSubkategori->tahun_anggaran_id]) }}" class="btn btn-light">Kembali</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-row-bordered align-middle gy-4 mb-0">
                <thead><tr class="text-muted fw-bold text-uppercase fs-7"><th>Waktu</th><th>Fase</th><th>Aksi</th><th class="text-end">Pagu sebelumnya</th><th class="text-end">Pagu sesudah</th><th>Alasan</th><th>Pengguna</th></tr></thead>
                <tbody>
                    @forelse ($history as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                            <td>{{ $item->fase ?: 'Tidak tercatat' }}</td>
                            <td>{{ ucfirst($item->aksi) }}</td>
                            <td class="text-end">{{ $rupiah($item->pagu_sebelum) }}</td>
                            <td class="text-end">{{ $rupiah($item->pagu_sesudah) }}</td>
                            <td>{{ $item->alasan ?: '—' }}</td>
                            <td>{{ $item->user?->nama ?? $item->diubah_oleh ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-8">Belum ada riwayat pagu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
