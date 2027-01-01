import Swal from 'sweetalert2';

const buttons = { confirmButton: 'btn btn-primary ms-2', cancelButton: 'btn btn-outline-secondary' };
const dialog = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    customClass: buttons,
});

export async function confirmAction(text, confirmButtonText = 'Continue', isDestructive = false) {
    const { isConfirmed } = await dialog.fire({
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText,
        customClass: { ...buttons, confirmButton: `btn ${isDestructive ? 'btn-danger' : 'btn-primary'} ms-2` },
    });

    return isConfirmed;
}

export function showError(text) {
    return dialog.fire({ title: 'That did not work', text, icon: 'error', confirmButtonText: 'Close' });
}
