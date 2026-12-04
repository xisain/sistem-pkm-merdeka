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
</script>
