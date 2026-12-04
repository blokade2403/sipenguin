@if ($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            html: `
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            `,
            confirmButtonColor: '#009ef7'
        });
    </script>
@endif

@if (session('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal',
            text: '{{ session('error') }}',
            confirmButtonColor: '#009ef7'
        });
    </script>
@endif

@if (session('success'))
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: '{{ session('success') }}',
            confirmButtonColor: '#009ef7',
            timer: 1500,
            showConfirmButton: false
        });
    </script>
@endif

<script>
    $(function () {
        if (!$.fn.select2) return;

        $('select').each(function () {
            const $select = $(this);
            if ($select.is('[data-no-select2], .no-select2') || $select.hasClass('select2-hidden-accessible')) return;

            const placeholder = $select.attr('data-placeholder') || $select.find('option[value=""]').first().text().trim();
            const options = { width: '100%', minimumResultsForSearch: 0 };
            if (placeholder) options.placeholder = placeholder;

            $select.select2(options);
        });
    });
</script>
