@pushOnce('js')
<script>
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('form[data-access-confirm]') || form.dataset.confirmed === 'true') return;
        event.preventDefault();

        const answer = await Swal.fire({
            title: 'Konfirmasi tindakan',
            text: form.dataset.accessConfirm,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmLabel || 'Lanjutkan',
            cancelButtonText: 'Batal',
            focusCancel: true,
            buttonsStyling: false,
            customClass: { confirmButton: 'btn btn-danger mx-2', cancelButton: 'btn btn-light mx-2' },
        });
        if (answer.isConfirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit();
        }
    });
</script>
@endPushOnce
