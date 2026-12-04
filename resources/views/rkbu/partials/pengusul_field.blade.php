@if (auth()->user()?->hasRole('Super Admin'))
    <div class="card card-bordered mb-6">
        <div class="card-body py-4">
            <label for="rkbu-created-by" class="form-label fw-bold">User Pengusul RKBU</label>
            <select id="rkbu-created-by" name="created_by" class="form-select" data-control="select2" data-placeholder="Pilih user pengusul" required>
                @foreach ($pengusulUsers as $pengusul)
                    <option value="{{ $pengusul->id }}" @selected(old('created_by', $rkbu->created_by) === $pengusul->id)>
                        {{ $pengusul->nama }}{{ $pengusul->username ? ' · '.$pengusul->username : '' }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Perubahan pengusul akan memperbarui pemilik RKBU.</div>
        </div>
    </div>
@endif
