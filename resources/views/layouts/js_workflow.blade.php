<script>
    $.fn.dataTable.ext.errMode = 'none';

    $('#tableApproval').DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: "{{ route('workflowapproval.data') }}",
            data: function(data) {
                data.module = $('#approval-module-filter').val() || 'all';
                data.sumber_dana_id = $('#approval-sumber-dana-filter').val();
                data.sub_kegiatan_id = $('#approval-sub-kegiatan-filter').val();
                data.sub_kategori_rkbu_id = $('#approval-subkategori-filter').val();
                data.approval_status = $('#approval-status-filter').val();
            },
            dataSrc: function(response) {
                if (response.notice) {
                    toastr.warning(response.notice);
                }

                return response.data || [];
            }
        },

        columns: [{
                data: 'checkbox',
                searchable: false,
                orderable: false
            },
            {
                data: 'DT_RowIndex',
                searchable: false,
                orderable: false
            },
            {
                data: 'nama_komponen',
                orderable: false,
                searchable: true
            },
            {
                data: 'persediaan_info',
                orderable: false,
                searchable: false,
                visible: $('#approval-module-filter').val() === 'persediaan'
            },
            {
                data: 'satuan',
                orderable: false,
                searchable: false
            },
            {
                data: 'harga_barang',
                orderable: false,
                searchable: false
            },
            {
                data: 'total',
                orderable: false,
                searchable: false
            },
            {
                data: 'action',
                searchable: false,
                orderable: false
            }
        ]
    });

    $('#tableApproval').on('error.dt', function(event, settings) {
        const xhr = settings.jqXHR;
        const responseMessage = xhr?.status < 500 ? xhr?.responseJSON?.message : null;
        const errorMessage = responseMessage ||
            `Data approval gagal dimuat (HTTP ${xhr?.status || 'tidak diketahui'}). Silakan coba lagi atau hubungi administrator.`;

        toastr.error(errorMessage);
    });

    $('#approval-module-filter, #approval-sumber-dana-filter, #approval-sub-kegiatan-filter, #approval-subkategori-filter, #approval-status-filter').on('change', function() {
        $('#tableApproval').DataTable().ajax.reload();
    });

    $('#approval-module-filter').on('change', function() {
        const url = new URL(window.location.href);
        url.searchParams.set('module', this.value || 'all');
        window.location.assign(url.toString());
    });

    function updateErbaPrintButton() {
        const selectedModule = $('#approval-module-filter').val() || 'all';
        const supported = ['all', 'barjas', 'pegawai'].includes(selectedModule);
        const button = $('#approval-print-erba');
        button.toggleClass('disabled', !supported).attr('aria-disabled', String(!supported));
        $('#approval-print-erba-label').text(selectedModule === 'pegawai' ? 'Cetak e-RBA Pegawai' : 'Cetak e-RBA Jasa');
    }

    updateErbaPrintButton();
    $('#approval-module-filter').on('change', updateErbaPrintButton);

    $('#approval-print-rba, #approval-print-all, #approval-print-erba, #approval-print-kertas-kerja, #approval-preview-kertas-kerja').on('click', function(event) {
        event.preventDefault();
        const selectedModule = $('#approval-module-filter').val() || 'all';
        if (this.id === 'approval-print-erba' && !['all', 'barjas', 'pegawai'].includes(selectedModule)) {
            toastr.info('Cetak e-RBA tersedia untuk modul Barjas dan Pegawai.');
            return;
        }
        const url = new URL(this.href, window.location.origin);
        const printType = this.id === 'approval-print-rba' ? 'rba' :
            (this.id === 'approval-print-erba' ? 'erba' :
                (this.id === 'approval-print-kertas-kerja' ? 'kertas-kerja' : 'rkbu'));
        const filters = {
            module: selectedModule,
            sumber_dana_id: $('#approval-sumber-dana-filter').val(),
            sub_kegiatan_id: $('#approval-sub-kegiatan-filter').val(),
            sub_kategori_rkbu_id: $('#approval-subkategori-filter').val(),
            print_type: printType,
        };
        if (printType === 'erba' && filters.module === 'all') filters.module = 'barjas';
        Object.entries(filters).forEach(([key, value]) => {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        });
        if (this.id === 'approval-preview-kertas-kerja') {
            const preview = $('#approval-kertas-kerja-preview');
            $('#approval-kertas-kerja-frame').attr('src', url.toString());
            $('#approval-kertas-kerja-open').attr('href', url.toString());
            preview.removeClass('d-none');
            preview[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        window.open(url.toString(), '_blank', 'noopener');
    });

    $('#approval-kertas-kerja-close').on('click', function() {
        $('#approval-kertas-kerja-preview').addClass('d-none');
        $('#approval-kertas-kerja-frame').attr('src', 'about:blank');
    });

    function updateApprovalSelection() {
        const table = $('#tableApproval').DataTable();
        const selectedCount = table.$('.approval-row-checkbox:checked').length;
        $('#approval-selected-count').text(selectedCount + ' dipilih');
        $('#approval-bulk-approve, #approval-bulk-revision, #approval-bulk-reject')
            .prop('disabled', selectedCount === 0);
    }

    $(document).on('change', '#tableApproval .approval-row-checkbox', updateApprovalSelection);
    $(document).on('change', '#approval-select-all', function() {
        const table = $('#tableApproval').DataTable();
        table.$('.approval-row-checkbox:not(:disabled)').prop('checked', this.checked);
        updateApprovalSelection();
    });
    $('#tableApproval').on('draw.dt', function() {
        $('#approval-select-all').prop('checked', false);
        updateApprovalSelection();
    });

    $(document).on('click', '#approval-bulk-approve, #approval-bulk-revision, #approval-bulk-reject', function() {
        const action = this.id.replace('approval-bulk-', '');
        const ids = $('#tableApproval').DataTable()
            .$('.approval-row-checkbox:checked')
            .map(function() { return this.value; })
            .get();

        if (!ids.length) {
            return;
        }

        const needsNote = action !== 'approve';
        Swal.fire({
            title: action === 'approve' ? 'Approve semua yang dipilih?' :
                (action === 'revision' ? 'Kembalikan semua yang dipilih untuk revisi?' : 'Reject semua yang dipilih?'),
            input: needsNote ? 'textarea' : undefined,
            inputLabel: needsNote ? 'Catatan wajib diisi' : undefined,
            inputPlaceholder: needsNote ? 'Tulis catatan...' : undefined,
            inputValidator: value => needsNote && !value ? 'Catatan wajib diisi.' : undefined,
            showCancelButton: true,
            confirmButtonText: action === 'approve' ? 'Approve' :
                (action === 'revision' ? 'Revision' : 'Reject'),
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: '{{ route('workflowapproval.bulk-action') }}',
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    ids: ids,
                    action: action,
                    note: result.value || ''
                },
                success: function(response) {
                    $('#tableApproval').DataTable().ajax.reload();
                    const failures = (response.results || []).filter(function(item) {
                        return !item.success;
                    });
                    const detail = failures.map(function(item) {
                        return $('<div>').text(item.message).html();
                    }).join('<br>');
                    Swal.fire({
                        icon: failures.length ? 'warning' : 'success',
                        title: failures.length ? 'Sebagian approval gagal' : 'Berhasil',
                        html: response.message + (detail ? '<br><br>' + detail : '')
                    });
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Gagal memproses approval terpilih.');
                }
            });
        });
    });
</script>

<script>
    $(document).on('click', '.btn-approve, .btn-revision, .btn-reject', function() {
        const button = $(this);
        const action = button.hasClass('btn-approve') ? 'approve' :
            (button.hasClass('btn-revision') ? 'revision' : 'reject');
        const needsNote = action !== 'approve';

        Swal.fire({
            title: action === 'approve' ? 'Setujui RKBU?' :
                (action === 'revision' ? 'Kembalikan untuk revisi?' : 'Tolak RKBU?'),
            input: 'textarea',
            inputLabel: needsNote ? 'Catatan wajib diisi' : 'Catatan (opsional)',
            inputPlaceholder: 'Tulis catatan...',
            showCancelButton: true,
            confirmButtonText: action === 'approve' ? 'Approve' :
                (action === 'revision' ? 'Revision' : 'Reject'),
            cancelButtonText: 'Batal',
            inputValidator: value => needsNote && !value ? 'Catatan wajib diisi.' : undefined
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: button.data('url'),
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    note: result.value || ''
                },
                success: function(response) {
                    $('#tableApproval').DataTable().ajax.reload();
                    toastr.success(response.message || 'Status approval berhasil diperbarui.');
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Gagal memproses approval.');
                }
            });
        });
    });
</script>

<script>
    
    
    let approvalId = null;

    $(document).on('click', '.btn-detail', function() {

        approvalId = $(this).data('id');
        $('#approval-print-pdf').attr('href', '#').addClass('disabled').attr('aria-disabled', 'true');

       $.get($(this).data('url'), function(res) {

    console.log(res);

    // ==========================
    // Header RKBU
    // ==========================
    $('#detail_nomor_rkbu').text(res.rkbu?.nomor_rkbu ?? '-');

    $('#detail_unit').text(res.rkbu?.unit?.nama_unit ?? '-');

    $('#detail_sumber_dana').text(res.rkbu?.sumber_dana?.nama_sumber_dana ?? '-');

    const approvalCreatedAt = res.approval?.created_at ? new Date(res.approval.created_at) : null;
    const formattedApprovalDate = approvalCreatedAt && !Number.isNaN(approvalCreatedAt.getTime())
        ? new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'long',
            timeStyle: 'short',
            timeZone: 'Asia/Jakarta'
        }).format(approvalCreatedAt)
        : '-';
    $('#detail_tanggal').text(formattedApprovalDate);
    $('#approval-print-pdf').attr('href', res.printUrl || '#')
        .toggleClass('disabled', !res.printUrl)
        .attr('aria-disabled', res.printUrl ? 'false' : 'true');
    $('#approval_note').val('');
    $('#btnApprove, #btnRevision, #btnReject').toggle(Boolean(res.canApprove));

    $('#detail_module').text(res.module || '');
    const columns = res.detailColumns || [];
    const componentList = $('#approval-component-list').empty();
    const analysisLabels = ['Latar Belakang', 'Pembahasan / Analisis', 'Maksud dan Tujuan', 'Target dan Sasaran', 'Standar Kebutuhan', 'Eksisting', 'Kondisi Baik', 'Kondisi Rusak Berat', 'User / Pengguna'];
    const groupedLabels = ['Nama Barang', 'Nama Pegawai', 'Spesifikasi', 'Jumlah Volume', 'Volume 1', 'Satuan 1', 'Volume 2', 'Satuan 2', 'Harga Satuan', 'PPN (%)', 'Total Anggaran', 'Penempatan', 'Rating', 'Link E-Katalog', 'Keterangan Status', 'Status Komponen', 'Stok', 'Rata-rata Pemakaian', 'Kebutuhan per Bulan', 'Buffer', 'Pengadaan Sebelumnya', 'Proyeksi Sisa Stok', 'Kebutuhan + Buffer', 'Kebutuhan Tahun X1', 'Rencana Pengadaan Tahun X1', 'NIP', 'Tempat Lahir', 'Tanggal Lahir', 'Pendidikan', 'Jabatan', 'Status Kawin', 'Nomor Kontrak', 'TMT Pegawai', 'Bulan TMT', 'Tahun TMT', 'Bulan', 'Gaji Pokok', 'Koefisien Gaji', 'Total Gaji Pokok', 'Remunerasi', 'Koefisien Remunerasi', 'Total Remunerasi', 'BPJS Kesehatan (%)', 'BPJS TK (%)', 'BPJS JHT (%)'];
    const displayValue = function(label, value) {
        if (value === null || value === undefined || value === '') return '-';
        if (/Anggaran|Harga|Gaji|Remunerasi/i.test(label) && !Number.isNaN(Number(value))) {
            return 'Rp ' + Number(value).toLocaleString('id-ID');
        }
        return String(value);
    };
    const appendLine = function(target, label, value, strongValue) {
        const line = $('<p>');
        $('<strong>').text(label + ': ').appendTo(line);
        if (strongValue) $('<strong>').text(displayValue(label, value)).appendTo(line);
        else line.append(document.createTextNode(displayValue(label, value)));
        target.append(line);
    };
    (res.details || []).forEach(function(item) {
        const meta = item._meta || {};
        const card = $('<article class="approval-component-card">');
        const heading = $('<header class="approval-component-heading">').appendTo(card);
        const headingText = $('<div>').appendTo(heading);
        $('<h6 class="approval-component-name">').text(item['Nama Barang'] || item['Nama Pegawai'] || 'Komponen RKBU').appendTo(headingText);
        $('<div class="approval-component-date">').text(meta.createdAt ? 'Dibuat: ' + meta.createdAt : '').appendTo(headingText);
        if (item['Preview Analisa']) {
            $('<a class="btn btn-light-primary flex-shrink-0">')
                .attr('href', item['Preview Analisa']).attr('target', '_blank').attr('rel', 'noopener')
                .html('<i class="fas fa-eye me-2"></i>Preview Analisa').appendTo(heading);
        }

        const analysisEntries = analysisLabels.filter(function(label) { return item[label] !== undefined && item[label] !== null && item[label] !== ''; });
        if (analysisEntries.length) {
            const analysis = $('<section class="approval-analysis">').appendTo(card);
            $('<div class="approval-analysis-heading">').text('Analisis Kebutuhan RKBU').appendTo(analysis);
            analysisEntries.forEach(function(label) {
                const line = $('<div class="approval-analysis-row">');
                $('<strong>').text(label + ': ').appendTo(line);
                line.append(document.createTextNode(displayValue(label, item[label])));
                analysis.append(line);
            });
        }

        const content = $('<div class="approval-component-content">').appendTo(card);
        if (item['Spesifikasi']) {
            const spec = $('<div class="approval-component-spec">').appendTo(content);
            $('<strong>').text('Spesifikasi Barang: ').appendTo(spec);
            spec.append(document.createTextNode(displayValue('Spesifikasi', item['Spesifikasi'])));
        }
        const amountGroup = $('<div class="approval-component-group">').appendTo(content);
        ['Jumlah Volume', 'Volume 1', 'Satuan 1', 'Volume 2', 'Satuan 2', 'Harga Satuan', 'PPN (%)', 'Total Anggaran'].forEach(function(label) {
            if (item[label] !== undefined && item[label] !== null && item[label] !== '') appendLine(amountGroup, label === 'Jumlah Volume' ? 'Quantity' : label, item[label], label === 'Total Anggaran');
        });
        if (amountGroup.children().length === 0) amountGroup.remove();

        const locationGroup = $('<div class="approval-component-group group-location">').appendTo(content);
        ['Penempatan', 'Rating', 'Keterangan Status'].forEach(function(label) {
            if (item[label] !== undefined && item[label] !== null && item[label] !== '') appendLine(locationGroup, label, item[label]);
        });
        appendLine(locationGroup, 'ID RKBU', res.rkbu?.id || meta.id || '-');

        if (item['Status Komponen']) {
            const statusGroup = $('<div class="approval-component-group group-location">').css({ border: '1px dashed #dce3ed', borderRadius: '.6rem', padding: '.75rem 1rem' }).appendTo(content);
            $('<strong class="text-primary d-block">').text(item['Status Komponen']).appendTo(statusGroup);
            $('<small class="text-muted">').text('Status Komponen').appendTo(statusGroup);
        }

        const requesterGroup = $('<div class="approval-component-group group-requester">').appendTo(content);
        appendLine(requesterGroup, 'Pengusul', meta.requester || '-');
        appendLine(requesterGroup, 'Unit', meta.unit || '-');
        appendLine(requesterGroup, 'Status RKBU', meta.rkbuStatus || res.rkbu?.status || '-');

        const balanceLabels = ['Sisa Volume RKBU', 'Sisa Anggaran RKBU'];
        if (balanceLabels.some(function(label) { return item[label] !== undefined && item[label] !== null && item[label] !== ''; })) {
            const balance = $('<div class="approval-component-balance">').appendTo(content);
            balanceLabels.forEach(function(label) {
                if (item[label] !== undefined && item[label] !== null && item[label] !== '') appendLine(balance, label, item[label], label === 'Sisa Anggaran RKBU');
            });
        }

        const extraLabels = columns.filter(function(label) {
            return !analysisLabels.includes(label) && !groupedLabels.includes(label) && !['Sisa Volume RKBU', 'Sisa Anggaran RKBU', 'Preview Analisa'].includes(label);
        });
        if (extraLabels.length) {
            const extra = $('<div class="approval-component-group group-location">').appendTo(content);
            extraLabels.forEach(function(label) { appendLine(extra, label, item[label]); });
        }
        componentList.append(card);
    });

    $('#btnEditRkbu').toggle(Boolean(res.canEdit));
    $('#rkbu-edit-panel').hide();
    $('#btnCancelEditRkbu, #btnSaveRkbu').hide();
    $('#btnEditRkbu').show();
    $('#rkbu-edit-form').data('url', res.updateUrl);
    $('#rkbu-edit-form').data('phase-order', Number(res.phaseOrder || 1));
    $('#rkbu-edit-form').data('can-skip-shift-attachment', Boolean(res.canSkipShiftAttachment));
    $('#rkbu-edit-header-fields').toggle(Boolean(res.canManageHeader));
    $('#rkbu-header-locked-notice').toggle(Boolean(res.headerLocked));
    $('#edit-created-by-help').toggle(Boolean(res.canSelectAllOperators));
    $('#rkbu-edit-header-fields select').prop('disabled', !res.canEditHeader || Boolean(res.headerLocked));
    $('#edit_sumber_dana_id, #edit_sub_kegiatan_id').prop('required', false);
    $('#rkbu-edit-form').data('can-edit-header', Boolean(res.canEditHeader) && !Boolean(res.headerLocked));
    $('#approval-next-official-wrapper').toggle(Boolean(res.requiresNextOfficial));

    const sourceSelect = $('#edit_sumber_dana_id').empty()
        .append($('<option>').val('').text('Kosongkan sumber dana'));
    (res.sumberDanas || []).forEach(function(source) {
        sourceSelect.append($('<option>').val(source.id_sumber_dana).text(source.nama_sumber_dana));
    });
    sourceSelect.val(res.rkbu?.sumber_dana_id || '');

    const subCategorySelect = $('#edit_sub_kategori_rkbu_id').empty()
        .append($('<option>').val('').text('Pilih sub kategori'));
    (res.subKategoris || []).forEach(function(item) {
        const label = [item.kode_sub_kategori_rkbu, item.nama_sub_kategori_rkbu].filter(Boolean).join(' - ');
        subCategorySelect.append($('<option>').val(item.id_sub_kategori_rkbu).text(label));
    });
    subCategorySelect.val(res.rkbu?.sub_kategori_rkbu_id || '');

    const proposerSelect = $('#edit_created_by').empty()
        .append($('<option>').val('').text('Pilih pengusul aktif'));
    (res.pengusuls || []).forEach(function(user) {
        const positions = (user.assignments || []).map(function(assignment) {
            return assignment.position?.nama_jabatan;
        }).filter(Boolean);
        const unit = user.unit?.nama_unit;
        const label = user.nama
            + (positions.length ? ' - ' + [...new Set(positions)].join(', ') : '')
            + (unit ? ' (' + unit + ')' : '');
        proposerSelect.append($('<option>').val(user.id).text(label));
    });
    proposerSelect.val(res.rkbu?.created_by || '');

    const subActivities = res.subKegiatans || [];
    window.populateApprovalSubActivities = function(selectedId) {
        const sourceId = sourceSelect.val();
        const subActivitySelect = $('#edit_sub_kegiatan_id').empty()
            .append($('<option>').val('').text('Kosongkan sub kegiatan'));
        subActivities.filter(function(item) {
            return !sourceId || item.id_sumber_dana === sourceId;
        }).forEach(function(item) {
            const label = [item.kode_sub_kegiatan, item.nama_sub_kegiatan].filter(Boolean).join(' - ');
            subActivitySelect.append($('<option>').val(item.id_sub_kegiatan).text(label));
        });
        subActivitySelect.val(selectedId || '');
    };
    window.populateApprovalSubActivities(res.rkbu?.sub_kegiatan_id || '');

    const editableDetails = $('#rkbu-edit-details').empty();
    const numericDetailFields = [
        'jumlah_volume', 'bulan', 'bulan_tmt', 'tahun_tmt', 'volume_1', 'volume_2',
        'harga_satuan', 'ppn', 'total_anggaran', 'rating', 'sisa_vol_rkbu',
        'sisa_anggaran_rkbu', 'stok', 'rata_rata_pemakaian', 'kebutuhan_per_bulan',
        'buffer', 'pengadaan_sebelumnya', 'proyeksi_sisa_stok', 'kebutuhan_plus_buffer',
        'kebutuhan_tahun_x1', 'rencana_pengadaan_tahun_x1', 'gaji_pokok', 'remunerasi',
        'koefisien_remunerasi', 'koefisien_gaji', 'bpjs_kesehatan', 'bpjs_tk',
        'bpjs_jht', 'total_gaji_pokok', 'total_remunerasi', 'eksisting',
        'kondisi_baik', 'kondisi_rusak_berat'
    ];
    (res.editableDetails || []).forEach(function(detail, index) {
        const card = $('<div class="card card-bordered rkbu-edit-detail">').attr('data-id', detail.id);
        const originalFields = detail.fields || {};
        const originalVolume = Number(originalFields.jumlah_volume || 0);
        const originalBudget = Number(originalFields.total_anggaran || 0);
        card.attr('data-reserved-volume', Math.max(0, originalVolume - Number(originalFields.sisa_vol_rkbu ?? originalVolume)));
        card.attr('data-reserved-budget', Math.max(0, originalBudget - Number(originalFields.sisa_anggaran_rkbu ?? originalBudget)));
        const cardBody = $('<div class="card-body">').appendTo(card);
        $('<h6 class="mb-4">').text('Komponen ' + (index + 1)).appendTo(cardBody);
            if (detail.locked) {
            $('<div class="alert alert-warning py-2">')
                    .text('Item ini sudah masuk Usulan Belanja. Perubahan akan diperiksa agar tetap mencukupi reservasi dan pagu anggaran.')
                .appendTo(cardBody);
        }
        const fieldsRow = $('<div class="row g-3">').appendTo(cardBody);
        Object.keys(detail.fields || {}).forEach(function(field) {
            const value = detail.fields[field];
            const isPersediaan = res.module === 'RKBU Persediaan';
            const allowedWhileReserved = isPersediaan
                ? ['nama_barang', 'spesifikasi', 'satuan_1', 'stok', 'rata_rata_pemakaian', 'pengadaan_sebelumnya', 'kebutuhan_per_bulan', 'buffer', 'harga_satuan', 'ppn', 'rating', 'link_ekatalog', 'penempatan'].includes(field)
                : ['volume_1', 'volume_2', 'satuan_1', 'satuan_2', 'harga_satuan'].includes(field);
            const fieldLocked = Boolean(detail.locked) && !allowedWhileReserved;
            const fieldGroup = $('<div class="col-md-6">').appendTo(fieldsRow);
            const label = field.replace(/_/g, ' ').replace(/\b\w/g, function(letter) {
                return letter.toUpperCase();
            });
            $('<label class="form-label">').text(label).appendTo(fieldGroup);
            if (field === 'satuan_1' || field === 'satuan_2') {
                const options = field === 'satuan_1' ? (res.uraianSatus || []) : (res.uraianDuas || []);
                const select = $('<select class="form-select rkbu-edit-value" data-control="select2">').attr('data-field', field)
                    .prop('disabled', fieldLocked)
                    .append($('<option>').val('').text('Pilih ' + label.toLowerCase()));
                options.forEach(function(option) { select.append($('<option>').val(option).text(option)); });
                if (value && !options.includes(String(value))) select.append($('<option>').val(value).text(value));
                select.val(value || '').appendTo(fieldGroup);
                select.select2({
                    dropdownParent: $('#modalDetailApproval'),
                    width: '100%',
                    placeholder: 'Pilih ' + label.toLowerCase(),
                    minimumResultsForSearch: 0
                });
                return;
            }
            if (/spesifikasi|spek|keterangan_status/i.test(field)) {
                $('<textarea class="form-control rkbu-edit-value" rows="3" placeholder="' + (field === 'keterangan_status' ? 'Isi keterangan status' : 'Uraikan spesifikasi barang atau jasa') + '">')
                    .attr('data-field', field)
                    .prop('readonly', fieldLocked)
                    .prop('disabled', fieldLocked)
                    .val(value === null || value === undefined ? '' : value)
                    .appendTo(fieldGroup);
                return;
            }
            if (field === 'ppn') {
                const switchWrap = $('<div class="form-check form-switch pt-2">').appendTo(fieldGroup);
                const toggle = $('<input class="form-check-input rkbu-ppn-toggle" type="checkbox" role="switch">')
                    .prop('checked', Number(value || 0) > 0)
                    .prop('disabled', fieldLocked)
                    .appendTo(switchWrap);
                $('<label class="form-check-label">').text('Kenakan PPN' + (Number(value || 0) > 0 ? ' (' + value + '%)' : ' (11%)')).appendTo(switchWrap);
                $('<input type="hidden" class="rkbu-edit-value">').attr('data-field', field)
                    .val(value === null || value === undefined ? 0 : value).appendTo(fieldGroup);
                return;
            }
            if (['harga_satuan', 'total_anggaran', 'sisa_anggaran_rkbu'].includes(field)) {
                $('<div class="input-group">')
                    .append($('<span class="input-group-text">').text('Rp'))
                    .append($('<input class="form-control rkbu-currency-display" type="text" inputmode="decimal">')
                        .val(new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value || 0))))
                    .appendTo(fieldGroup);
                $('<input type="hidden" class="rkbu-edit-value">').attr('data-field', field)
                    .val(value === null || value === undefined ? '' : value).appendTo(fieldGroup);
                return;
            }
            $('<input class="form-control rkbu-edit-value">')
                .attr({
                    'data-field': field,
                    type: numericDetailFields.includes(field) ? 'number' : 'text',
                    step: numericDetailFields.includes(field) ? 'any' : undefined
                })
                .prop('readonly', fieldLocked)
                .prop('disabled', fieldLocked)
                .val(value === null || value === undefined ? '' : value)
                .appendTo(fieldGroup);
        });
        card.find('.rkbu-edit-value').filter(function() {
            const field = $(this).data('field');
            const isDerivedQuantity = field === 'jumlah_volume'
                && (originalFields.volume_1 !== undefined || originalFields.koefisien_remunerasi !== undefined);
            return isDerivedQuantity || ['total_anggaran', 'sisa_vol_rkbu', 'sisa_anggaran_rkbu', 'total_gaji_pokok', 'total_remunerasi', 'proyeksi_sisa_stok', 'kebutuhan_tahun_x1', 'kebutuhan_plus_buffer', 'rencana_pengadaan_tahun_x1'].includes(field);
        }).prop('readonly', true).addClass('bg-light');
        editableDetails.append(card);
    });

    const editHistoryList = $('#rkbu-edit-history-list').empty();
    if (!(res.editHistory || []).length) {
        $('<div class="text-muted">').text('Belum ada riwayat perubahan RKBU.').appendTo(editHistoryList);
    }
    (res.editHistory || []).forEach(function(entry) {
        const historyCard = $('<div class="border rounded p-3 mb-3">');
        $('<div class="d-flex justify-content-between flex-wrap gap-2">')
            .append($('<strong>').text((entry.createdAt || '-') + ' · ' + (entry.user || '-')))
            .append($('<span class="text-muted">').text('Fase ' + (entry.phaseOrder || '-')))
            .appendTo(historyCard);
        $('<div class="mt-2">').text(entry.reason || 'Perubahan RKBU').appendTo(historyCard);
        if (entry.attachmentUrl) {
            $('<a class="d-inline-block mt-2" target="_blank" rel="noopener">')
                .attr('href', entry.attachmentUrl)
                .text('Buka lampiran perubahan')
                .appendTo(historyCard);
        }
        const details = $('<details class="mt-2">').appendTo(historyCard);
        $('<summary>').text('Lihat rincian sebelum dan sesudah').appendTo(details);
        const table = $('<div class="table-responsive mt-3"><table class="table table-sm table-bordered align-middle mb-0"><thead><tr><th rowspan="2">Item</th><th colspan="3" class="text-center bg-light">Sebelum</th><th colspan="3" class="text-center bg-success-subtle">Sesudah</th><th rowspan="2">Selisih</th></tr><tr><th>Spesifikasi</th><th>Vol</th><th>Total</th><th>Spesifikasi</th><th>Vol</th><th>Total</th></tr></thead><tbody></tbody></table></div>');
        const tbody = table.find('tbody');
        const formatValue = function(value) {
                if (value === null || value === undefined || value === '') return '—';
                if (typeof value === 'number' && Number.isFinite(value)) return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
                return String(value);
        };
        const formatCurrency = function(value) {
            return value === null || value === undefined || value === ''
                ? '—'
                : 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);
        };
        (entry.comparisonRows || []).forEach(function(change) {
            const row = $('<tr>');
            const beforeCategory = change.category_before ? 'Sub Kategori: ' + change.category_before + ' — ' : '';
            const afterCategory = change.category_after ? 'Sub Kategori: ' + change.category_after + ' — ' : '';
            const before = change.before || {};
            const after = change.after || {};
            [change.name,
                beforeCategory + (before.specification || '—'), formatValue(before.volume), formatCurrency(before.total),
                afterCategory + (after.specification || '—'), formatValue(after.volume), formatCurrency(after.total),
                formatCurrency(change.delta)]
                .forEach(function(value) { $('<td>').text(value).appendTo(row); });
            tbody.append(row);
        });
        if (!(entry.comparisonRows || []).length) $('<tr><td colspan="8" class="text-muted">Tidak ada rincian perubahan.</td></tr>').appendTo(tbody);
        details.append(table);
        editHistoryList.append(historyCard);
    });

    function recalculateApprovalDetail(card) {
        const values = {};
        card.find('.rkbu-edit-value').each(function() {
            values[$(this).data('field')] = $(this).val() === '' ? null : Number($(this).val());
        });
        const setValue = function(field, value) {
            const safeValue = Number.isFinite(value) ? value : 0;
            card.find('.rkbu-edit-value[data-field="' + field + '"]').val(safeValue);
            card.find('.rkbu-edit-value[data-field="' + field + '"]').siblings('.input-group').find('.rkbu-currency-display')
                .val(new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(safeValue));
        };
        const reservedVolume = Number(card.attr('data-reserved-volume') || 0);
        const reservedBudget = Number(card.attr('data-reserved-budget') || 0);
        let quantity = Number(values.jumlah_volume || 0);
        let total = Number(values.total_anggaran || 0);

        if (values.koefisien_remunerasi !== undefined) {
            quantity = Number(values.bulan || 0);
            const bpjs = Number(values.gaji_pokok || 0) * quantity * Number(values.koefisien_gaji || 0)
                * (Number(values.bpjs_kesehatan || 0) + Number(values.bpjs_tk || 0) + Number(values.bpjs_jht || 0)) / 100;
            const totalGaji = Number(values.gaji_pokok || 0) * quantity * Number(values.koefisien_gaji || 0) + bpjs;
            const totalRemunerasi = Number(values.remunerasi || 0) * quantity * Number(values.koefisien_remunerasi || 0);
            total = totalGaji + totalRemunerasi;
            setValue('total_gaji_pokok', totalGaji);
            setValue('total_remunerasi', totalRemunerasi);
        } else if (values.stok !== undefined && values.rata_rata_pemakaian !== undefined) {
            const annualNeed = Number(values.rata_rata_pemakaian || 0) * Number(values.kebutuhan_per_bulan || 0);
            const projectedStock = Number(values.stok || 0) + Number(values.pengadaan_sebelumnya || 0) - annualNeed;
            const needWithBuffer = annualNeed + (Number(values.rata_rata_pemakaian || 0) * Number(values.buffer || 0));
            quantity = Math.max(0, needWithBuffer - projectedStock);
            setValue('proyeksi_sisa_stok', projectedStock);
            setValue('kebutuhan_tahun_x1', annualNeed);
            setValue('kebutuhan_plus_buffer', needWithBuffer);
            setValue('rencana_pengadaan_tahun_x1', quantity);
            setValue('jumlah_volume', quantity);
            if (values.harga_satuan !== undefined) {
                total = quantity * Number(values.harga_satuan || 0)
                    * (1 + Number(values.ppn || 0) / 100);
            }
        } else {
            if (values.volume_1 !== undefined && values.volume_2 !== undefined) {
                quantity = Number(values.volume_1 || 0) * Number(values.volume_2 || 0);
            }
            if (values.harga_satuan !== undefined) {
                total = quantity * Number(values.harga_satuan || 0)
                    * (1 + Number(values.ppn || 0) / 100);
            }
        }

        if (values.jumlah_volume !== undefined) setValue('jumlah_volume', quantity);
        if (values.total_anggaran !== undefined) setValue('total_anggaran', total);
        if (values.sisa_vol_rkbu !== undefined) setValue('sisa_vol_rkbu', Math.max(0, quantity - reservedVolume));
        if (values.sisa_anggaran_rkbu !== undefined) setValue('sisa_anggaran_rkbu', Math.max(0, total - reservedBudget));
    }

    $('#rkbu-edit-details').find('.rkbu-edit-detail').each(function() {
        recalculateApprovalDetail($(this));
    });
    $('#rkbu-edit-details').off('change.approvalPpn', '.rkbu-ppn-toggle')
        .on('change.approvalPpn', '.rkbu-ppn-toggle', function() {
            const card = $(this).closest('.rkbu-edit-detail');
            const rate = Number(card.find('.rkbu-edit-value[data-field="ppn"]').val()) || 11;
            card.find('.rkbu-edit-value[data-field="ppn"]').val(this.checked ? rate : 0);
            recalculateApprovalDetail(card);
        });
    $('#rkbu-edit-details').off('input.approvalCurrency', '.rkbu-currency-display')
        .on('input.approvalCurrency', '.rkbu-currency-display', function() {
            const raw = this.value.replace(/[^\d,.-]/g, '').replace(/\./g, '').replace(',', '.');
            const value = Number(raw);
            const hidden = $(this).closest('.input-group').siblings('.rkbu-edit-value');
            hidden.val(Number.isFinite(value) ? value : 0);
            recalculateApprovalDetail($(this).closest('.rkbu-edit-detail'));
        });
    $('#rkbu-edit-details').off('blur.approvalCurrency', '.rkbu-currency-display')
        .on('blur.approvalCurrency', '.rkbu-currency-display', function() {
            const hidden = $(this).closest('.input-group').siblings('.rkbu-edit-value');
            this.value = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(hidden.val()) || 0);
        });
    $('#rkbu-edit-details').off('input.approvalCalc change.approvalCalc', '.rkbu-edit-value')
        .on('input.approvalCalc change.approvalCalc', '.rkbu-edit-value', function() {
            recalculateApprovalDetail($(this).closest('.rkbu-edit-detail'));
        });

    const nextOfficialSelect = $('#approval_next_official').empty()
        .append($('<option>').val('').text('Pilih pejabat aktif'));
    (res.nextOfficials || []).forEach(function(official) {
        nextOfficialSelect.append($('<option>').val(official.id).text(official.label));
    });

    const attachments = $('#approval_attachments').empty();
    if ((res.attachments || []).length) {
        $('<h6>').text('Lampiran KAP').appendTo(attachments);
        const list = $('<div class="d-flex flex-wrap gap-3">').appendTo(attachments);
        res.attachments.forEach(function(attachment) {
            $('<a>')
                .attr({
                    href: attachment.url,
                    target: '_blank',
                    rel: 'noopener'
                })
                .text(attachment.label)
                .appendTo(list);
        });
    }

    const modal = new bootstrap.Modal(
        document.getElementById('modalDetailApproval')
    );

    modal.show();

});

    });
</script>

<script>
    $('#btnEditRkbu').on('click', function() {
        $('#rkbu-edit-panel').show();
        $('#btnEditRkbu').hide();
        $('#btnCancelEditRkbu, #btnSaveRkbu').show();
    });

    $('#btnCancelEditRkbu').on('click', function() {
        $('#rkbu-edit-panel').hide();
        $('#btnEditRkbu').show();
        $('#btnCancelEditRkbu, #btnSaveRkbu').hide();
    });

    $('#edit_sumber_dana_id').on('change', function() {
        if (typeof window.populateApprovalSubActivities === 'function') {
            window.populateApprovalSubActivities('');
        }
    });

    $('#btnSaveRkbu').on('click', function() {
        const details = $('#rkbu-edit-details .rkbu-edit-detail').map(function() {
            const fields = {};
            $(this).find('.rkbu-edit-value').each(function() {
                fields[$(this).data('field')] = $(this).val();
            });
            return {
                id: $(this).data('id'),
                fields: fields
            };
        }).get();

        const formData = new FormData();
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
        if ($('#rkbu-edit-form').data('can-edit-header')) {
            formData.append('sumber_dana_id', $('#edit_sumber_dana_id').val());
            formData.append('sub_kegiatan_id', $('#edit_sub_kegiatan_id').val());
            formData.append('sub_kategori_rkbu_id', $('#edit_sub_kategori_rkbu_id').val());
            formData.append('created_by', $('#edit_created_by').val());
        }
        details.forEach(function(detail, index) {
            formData.append(`details[${index}][id]`, detail.id);
            Object.entries(detail.fields).forEach(function([field, value]) {
                formData.append(`details[${index}][fields][${field}]`, value ?? '');
            });
        });
        const save = function(shiftData) {
            if (shiftData) {
                formData.append('alasan_pergeseran', shiftData.reason);
                if (shiftData.file) formData.append('lampiran_pergeseran', shiftData.file);
            }
            $.ajax({
            url: $('#rkbu-edit-form').data('url'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modalDetailApproval').modal('hide');
                $('#tableApproval').DataTable().ajax.reload();
                toastr.success(response.message || 'Data RKBU berhasil diperbarui.');
            },
            error: function(xhr) {
                const validationMessage = Object.values(xhr.responseJSON?.errors || {})
                    .flat()
                    .join(' ');
                const errorMessage = validationMessage || xhr.responseJSON?.message || 'Gagal memperbarui data RKBU.';
                Swal.fire({
                    title: 'Perubahan tidak dapat disimpan',
                    text: errorMessage,
                    icon: 'error',
                    confirmButtonText: 'Mengerti'
                });
            }
            });
        };
        const confirmSave = function() {
            const canSkipAttachment = Boolean($('#rkbu-edit-form').data('can-skip-shift-attachment'));
            const popupWidth = Math.min(1000, Math.max(320, window.innerWidth - 32)) + 'px';
            Swal.fire({
                target: document.getElementById('modalDetailApproval'),
                title: 'Konfirmasi pergeseran anggaran',
                width: popupWidth,
                padding: '2rem',
                customClass: { popup: 'approval-shift-confirmation' },
                html: '<p class="mb-4">Perubahan RKBU fase ini akan dicatat sebagai pergeseran anggaran' + (canSkipAttachment ? '.' : ' beserta lampirannya.') + '</p>' +
                    '<div class="text-start">' +
                    '<label for="swal-shift-reason" class="form-label fw-semibold">Keterangan pergeseran anggaran <span class="text-danger">*</span></label>' +
                    '<textarea id="swal-shift-reason" class="form-control mb-3" rows="3" style="width:100%;display:block;resize:vertical" placeholder="Jelaskan alasan pergeseran anggaran"></textarea>' +
                    '<label for="swal-shift-file" class="form-label fw-semibold">Lampiran bukti/alasan ' + (canSkipAttachment ? '<span class="text-muted fw-normal">(opsional untuk Super Admin)</span>' : '<span class="text-danger">*</span>') + '</label>' +
                    '<input id="swal-shift-file" type="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">' +
                    '<div class="form-text mt-2">PDF/JPG/PNG, maksimal 5 MB.</div></div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, simpan perubahan',
                cancelButtonText: 'Periksa kembali',
                focusConfirm: false,
                didOpen: function() {
                    document.getElementById('swal-shift-reason')?.focus();
                    const popup = Swal.getPopup();
                    const html = popup?.querySelector('.swal2-html-container');
                    if (popup) { popup.style.maxHeight = 'none'; popup.style.overflow = 'visible'; }
                    if (html) { html.style.maxHeight = 'none'; html.style.overflow = 'visible'; }
                },
                preConfirm: function() {
                    const reason = $('#swal-shift-reason').val().trim();
                    const fileInput = $('#swal-shift-file')[0];
                    const file = fileInput.files[0];
                    if (!reason) {
                        Swal.showValidationMessage('Keterangan pergeseran anggaran wajib diisi.');
                        return false;
                    }
                    if (!file && !canSkipAttachment) {
                        Swal.showValidationMessage('Lampiran bukti/alasan wajib dipilih.');
                        return false;
                    }
                    if (file && file.size > 5 * 1024 * 1024) {
                        Swal.showValidationMessage('Ukuran lampiran maksimal 5 MB.');
                        return false;
                    }
                    return { reason: reason, file: file || null };
                }
            }).then(function(result) { if (result.isConfirmed) save(result.value); });
        };
        if (Number($('#rkbu-edit-form').data('phase-order') || 1) > 1) confirmSave(); else save();
    });
</script>

<script>
    
    $('#btnApprove').click(function() {

        const nextOfficial = $('#approval_next_official').val();
        if ($('#approval-next-official-wrapper').is(':visible') && !nextOfficial) {
            toastr.error('Pilih pejabat pada hirarki berikutnya sebelum melakukan approval.');
            return;
        }

        $.ajax({

            url: '/workflow/approval/' + approvalId + '/approve',

            type: 'POST',

            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                note: $('#approval_note').val(),
                next_assignment_id: nextOfficial
            },

            success: function() {

                $('#modalDetailApproval').modal('hide');

                $('#tableApproval').DataTable().ajax.reload();

                toastr.success('Approval berhasil');

            },
            error: function(xhr) {
                toastr.error(xhr.responseJSON?.message || 'Gagal memproses approval.');
            }

        });

    });
</script>

<script>
    $('#btnReject').click(function() {

        if ($('#approval_note').val() == '') {
            toastr.error('Catatan reject wajib diisi');
            return;
        }

        $.ajax({

            url: '/workflow/approval/' + approvalId + '/reject',

            type: 'POST',

            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                note: $('#approval_note').val()
            },

            success: function() {

                $('#modalDetailApproval').modal('hide');

                $('#tableApproval').DataTable().ajax.reload();

                toastr.success('Dokumen berhasil direject');

            }

        });

    });
</script>

<script>
   $('#btnRevision').click(function() {

    if ($('#approval_note').val() == '') {
        toastr.error('Catatan revisi wajib diisi');
        return;
    }

    $.ajax({

        url: '/workflow/approval/' + approvalId + '/revision',

        type: 'POST',

        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            note: $('#approval_note').val()
        },

        success: function(res) {

            $('#modalDetailApproval').modal('hide');

            $('#tableApproval')
                .DataTable()
                .ajax.reload();

            toastr.success(res.message);
        },

        error: function(xhr) {

            console.log(xhr);

            toastr.error(
                xhr.responseJSON?.message ??
                'Terjadi kesalahan'
            );
        }
    });
});
</script>

<script>
    $('#validator_type').change(function(){

    let type = $(this).val();

    $('#hierarchy_area').hide();

    $('#position_area').hide();

    $('#role_area').hide();

    if(type=='hierarchy'){

        $('#hierarchy_area').show();

    }

    if(type=='position'){

        $('#position_area').show();

    }

    if(type=='role'){

        $('#role_area').show();

    }

});

$('#validator_type').trigger('change');
</script>

{{-- <script>
    
  $(document).on('click', '.btn-detail', function() {

    console.log('DETAIL CLICK');

    let url = $(this).data('url');

    console.log(url);

    $.ajax({
        url: url,
        type: 'GET',

        success: function(res) {

            console.log(res);

            $('#nomor_rkbu').text(res.rkbu.nomor_rkbu ?? '-');
            $('#unit').text(res.rkbu.unit?.nama_unit ?? '-');
            $('#tahun').text(res.rkbu.tahun_anggaran?.tahun ?? '-');

            let html = '';

            $.each(res.rkbu.detail_barjas ?? [], function(i, item) {

                html += `
                    <tr>
                        <td>${item.nama_barang ?? ''}</td>
                        <td>${item.spesifikasi ?? ''}</td>
                        <td>${item.volume_1 ?? ''}</td>
                        <td>${item.harga_satuan ?? ''}</td>
                    </tr>
                `;
            });

            $('#tableDetailBarang tbody').html(html);

            let modal = new bootstrap.Modal(
                document.getElementById('modalDetailApproval')
            );

            modal.show();
        },

        error: function(xhr) {

            console.log(xhr);

            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: xhr.responseJSON?.message ??
                    xhr.responseText
            });
        }
    });

});
</script> --}}
