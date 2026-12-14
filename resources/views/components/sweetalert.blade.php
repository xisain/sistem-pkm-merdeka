<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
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

        const confirmColor = getComputedStyle(document.documentElement)
            .getPropertyValue('--ttdk-brand-700')
            .trim() || '#0d6b67';

        return window.Swal.fire({
            icon,
            title,
            text: html ? undefined : text,
            html: html || undefined,
            confirmButtonText: 'OK',
            confirmButtonColor: confirmColor,
            allowOutsideClick: false,
        }).then(() => {
            if (reload) {
                window.location.reload();
            }
        });
    };
</script>
