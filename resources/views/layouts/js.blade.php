 <script>
     $(document).ready(function() {

         let table = $('#kt_customers_table').DataTable({
             pageLength: parseInt($('#customLength').val(), 10) || 5,
             searching: true,
             paging: true,
             ordering: true,
             info: true,
             lengthChange: false,

             // HILANGKAN SEARCH DEFAULT DATATABLES
             dom: 'rtip',

             language: {
                 paginate: {
                     previous: "Prev",
                     next: "Next"
                 }
             }
         });

         // Custom Search
         $('#customSearch').on('keyup', function() {
             table.search(this.value).draw();
         });

         // Custom Show Entries
         $('#customLength').on('change', function() {
             table.page.len(this.value).draw();
         });

     });
 </script>

 @if (session('success'))
     <script>
         Swal.fire({
             icon: 'success',
             title: 'Berhasil',
             text: '{{ session('success') }}',
             showConfirmButton: false,
             timer: 2500
         });
     </script>
 @endif

 @if (session('error'))
     <script>
         Swal.fire({
             icon: 'error',
             title: 'Gagal',
             text: '{{ session('error') }}',
             showConfirmButton: false,
             timer: 2500
         });
     </script>
 @endif

 @if ($errors->any())
     <script>
         Swal.fire({
             icon: 'warning',
             title: 'Validasi Error',
             html: `
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            `,
         });
     </script>
 @endif

 <script>
     document.querySelectorAll('.form-delete').forEach(form => {

         form.addEventListener('submit', function(e) {

             e.preventDefault();

             Swal.fire({
                 title: 'Yakin hapus data?',
                 text: "Data yang dihapus tidak bisa dikembalikan!",
                 icon: 'warning',
                 showCancelButton: true,
                 confirmButtonColor: '#d33',
                 cancelButtonColor: '#6c757d',
                 confirmButtonText: 'Ya, Hapus!',
                 cancelButtonText: 'Batal'
             }).then((result) => {

                 if (result.isConfirmed) {
                     form.submit();
                 }

             });

         });

     });
 </script>

 <script>
    document.querySelectorAll('.form-submit').forEach(form => {

        form.addEventListener('submit', function(e) {

            e.preventDefault();

            Swal.fire({
                title: 'Apakah anda yakin?',
                text: "Pastikan data yang anda input sudah benar",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#009ef7',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Simpan!',
                cancelButtonText: 'Batal'
            }).then((result) => {

                if (result.isConfirmed) {

                    Swal.fire({
                        title: 'Menyimpan...',
                        text: 'Data sedang diproses',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });

                    form.submit();
                }

            });

        });

    });
</script>

<script>
$(function () {
    if (!$.fn.select2) return;

    function initSearchableSelects(root) {
        const $root = $(root || document);
        const $selects = $root.is('select')
            ? $root.add($root.find('select'))
            : $root.find('select');

        $selects.each(function () {
            const $select = $(this);
            // DataTables manages its own page-length dropdown; wrapping it in
            // Select2 creates overlapping native and custom option menus.
            if ($select.is('[data-no-select2], .no-select2')
                || $select.closest('.dataTables_length, .dt-length').length
                || $select.hasClass('select2-hidden-accessible')) return;

            const modal = $select.closest('.modal');
            const placeholder = $select.attr('data-placeholder') || $select.find('option[value=""]').first().text().trim();
            const options = {
                width: '100%',
                minimumResultsForSearch: 0
            };

            if (placeholder) options.placeholder = placeholder;
            if (modal.length) options.dropdownParent = modal;

            $select.select2(options);
        });
    }

    initSearchableSelects(document);

    // Initialize selects added later by AJAX, modal forms, or repeatable fields.
    const observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (node.nodeType === Node.ELEMENT_NODE) initSearchableSelects(node);
            });
        });
    });
    observer.observe(document.body, { childList: true, subtree: true });
});
</script>
