document.addEventListener('DOMContentLoaded', function () {
    const btnBulkMove = document.getElementById('btnBulkMovePlant');
    if (!btnBulkMove || typeof window.kakotoraBulkMoveConfig === 'undefined') {
        return;
    }

    btnBulkMove.addEventListener('click', function () {
        const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked'))
            .map(function (cb) {
                return cb.value;
            });

        if (selectedIds.length === 0) {
            return;
        }

        const targetPlant = this.getAttribute('data-target-plant');
        const targetLabel = (targetPlant || '').toUpperCase();

        Swal.fire({
            title: 'Confirm Move Plant',
            text: 'Are you sure you want to move ' + selectedIds.length + ' selected record(s) to ' + targetLabel + '?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4e73df',
            cancelButtonColor: '#858796',
            confirmButtonText: 'Yes, Move!',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            Swal.fire({
                title: 'Moving Data...',
                html: 'Please wait a moment',
                allowOutsideClick: false,
                didOpen: function () {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: window.kakotoraBulkMoveConfig.url,
                type: 'POST',
                data: {
                    _token: window.kakotoraBulkMoveConfig.csrfToken,
                    ids: selectedIds,
                    target_plant: targetPlant,
                    current_plant: window.kakotoraBulkMoveConfig.currentPlant
                },
                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(function () {
                            if (response.redirect) {
                                window.location.href = response.redirect;
                            } else {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire('Failed!', response.message || 'Failed to move data.', 'error');
                    }
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'A system error occurred.';
                    Swal.fire('Error!', msg, 'error');
                }
            });
        });
    });
});
