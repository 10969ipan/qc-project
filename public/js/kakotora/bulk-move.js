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
            title: 'Konfirmasi Pindah Plant',
            text: 'Apakah Anda yakin ingin memindahkan ' + selectedIds.length + ' data terpilih ke plant ' + targetLabel + '?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4e73df',
            cancelButtonColor: '#858796',
            confirmButtonText: 'Ya, Pindahkan!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            Swal.fire({
                title: 'Memindahkan Data...',
                html: 'Mohon tunggu sebentar',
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
                            title: 'Berhasil!',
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
                        Swal.fire('Gagal!', response.message || 'Gagal memindahkan data.', 'error');
                    }
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Terjadi kesalahan sistem.';
                    Swal.fire('Error!', msg, 'error');
                }
            });
        });
    });
});
