<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.showOperationAlert = function (options = {}) {
        const {
            icon = 'info',
            title = '',
            text = '',
            html = null,
            reload = false,
        } = options;

        if (typeof window.Swal === 'undefined') {
            if (reload) {
                window.location.reload();
            }

            return Promise.resolve();
        }

        return window.Swal.fire({
            icon,
            title,
            text: html ? undefined : text,
            html: html || undefined,
            confirmButtonText: 'OK',
            confirmButtonColor: '#128f8a',
            allowOutsideClick: false,
        }).then(() => {
            if (reload) {
                window.location.reload();
            }
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        @if (session('success'))
            window.showOperationAlert({
                icon: 'success',
                title: 'Berhasil',
                text: @js(session('success')),
                reload: true,
            });
        @elseif (session('error'))
            window.showOperationAlert({
                icon: 'error',
                title: 'Gagal',
                text: @js(session('error')),
                reload: true,
            });
        @elseif (session('warning'))
            window.showOperationAlert({
                icon: 'warning',
                title: 'Perhatian',
                text: @js(session('warning')),
                reload: false,
            });
        @elseif (session('info'))
            window.showOperationAlert({
                icon: 'info',
                title: 'Informasi',
                text: @js(session('info')),
                reload: false,
            });
        @elseif ($errors->any())
            window.showOperationAlert({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: @js($errors->first()),
                reload: false,
            });
        @endif
    });
</script>
