document.addEventListener('DOMContentLoaded', function () {
    const config = window.__LAYOUTS_ADMIN__ || {};

    // Helper for Cookies
    const setCookie = (name, value, days) => {
        let expires = "";
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    };

    const getCookie = (name) => {
        const nameEQ = name + "=";
        const ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    };

    // Global AJAX Setup for CSRF and 419 handled early
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        error: function (jqXHR, textStatus, errorThrown) {
            if (jqXHR.status === 419) {
                window.location.reload();
            }
        }
    });

    // Logout Confirmation
    $(document).on('click', '.btn-logout', function (e) {
        e.preventDefault();
        Swal.fire({
            title: 'Apakah Anda yakin ingin keluar?',
            text: "Anda akan keluar dari sesi ini.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Keluar!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                const logoutForm = document.getElementById('logout-form');
                if (logoutForm) logoutForm.submit();
            }
        });
    });

    // Global Delete Confirmation
    $(document).on('click', '.btn-delete', function (e) {
        e.preventDefault();
        // ponytail: jangan stopPropagation — biarkan Bootstrap menutup dropdown via event bubbling

        const form = $(this).closest('form');
        if (!form.length || form.data('swal-open')) return;
        form.data('swal-open', true);

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74a3b',
            cancelButtonColor: '#858796',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            willOpen: function () {
                // Force-close any Bootstrap 4 dropdown still open after bubbling
                $('.dropdown-menu.show').removeClass('show');
                $('.dropdown-toggle[aria-expanded="true"]').attr('aria-expanded', 'false');
            }
        }).then((result) => {
            form.data('swal-open', false);
            if (result.isConfirmed) {
                form[0].submit();
            }
        });
    });

    // Global Confirmation for Reject Buttons (usually in modals)
    $(document).on('click', '.btn-confirm-reject', function (e) {
        e.preventDefault();
        const form = $(this).closest('form');
        const textarea = form.find('textarea[name="rejection_remarks"]');
        if (textarea.length) {
            const val = (textarea.val() || '').trim();
            if (val.length < 5) {
                textarea.addClass('is-invalid').focus();
                Swal.fire({
                    icon: 'warning',
                    title: 'Alasan Belum Lengkap',
                    text: 'Mohon masukkan alasan rejection minimal 5 karakter sebelum melanjutkan.',
                    confirmButtonColor: '#e74a3b'
                });
                return;
            }
            textarea.removeClass('is-invalid');
        }

        Swal.fire({
            title: 'Konfirmasi Penolakan',
            text: "Apakah Anda yakin ingin menolak data checksheet ini?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74a3b',
            cancelButtonColor: '#858796',
            confirmButtonText: 'Ya, Tolak!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });

    // Realtime Character Counter for rejection remarks
    $(document).on('input', 'textarea[name="rejection_remarks"]', function () {
        const id = $(this).attr('id');
        if (id && id.indexOf('rejection_remarks') === 0) {
            const suffix = id.replace('rejection_remarks', '');
            $('#charCount' + suffix).text(this.value.length);
        }
    });

    // Rejection Alerts for Inspectors
    if (config.unreadRejections && config.unreadRejections.length > 0) {
        config.unreadRejections.forEach(rejection => {
            // "Validation Sekali Muncul": Check if already dismissed in this session/browser
            const cookieName = `rejection_dismissed_${rejection.id}`;
            if (getCookie(cookieName)) {
                return; // Skip if already seen
            }

            Swal.fire({
                title: '<span class="text-danger font-weight-bold">LAPORAN DITOLAK!</span>',
                html: `<div class="text-left mt-2"><b>${rejection.title}</b><br><p class="mt-2">${rejection.message}</p></div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa',
                confirmButtonText: '<i class="fas fa-eye"></i> Lihat Data',
                cancelButtonText: 'Tutup',
                backdrop: `rgba(220, 53, 69, 0.2)`,
                allowOutsideClick: false, // Force user to acknowledge
                didOpen: () => {
                    // Mark as read immediately when shown to ensure it doesn't reappear on refresh
                    if (rejection.markReadUrl) {
                        $.post(rejection.markReadUrl).done(function() {
                            // Set cookie immediately upon successfully reaching the server
                            setCookie(cookieName, "true", 1);
                        }).fail(function(err) {
                            console.error("Gagal menandai notifikasi:", err);
                        });
                    } else {
                        // Fallback: set cookie even if URL missing
                        setCookie(cookieName, "true", 1);
                    }
                }
            }).then((result) => {
                // Set cookie if closed via buttons too, just in case
                setCookie(cookieName, "true", 1);
                
                if (result.isConfirmed && rejection.url) {
                    window.location.href = rejection.url;
                }
            });
        });
    }

    // Optimized Auto Uppercase for text inputs and textareas (prevents layout thrashing on every keypress)
    $(document).on('input', 'input[type="text"]:not(.no-autoupper), textarea:not(.no-autoupper)', function () {
        const val = this.value;
        const upperVal = val.toUpperCase();
        if (val !== upperVal) {
            const start = this.selectionStart;
            const end = this.selectionEnd;
            this.value = upperVal;
            if (start !== null && end !== null) {
                this.setSelectionRange(start, end);
            }
        }
    });

    // Global 419 Handler for Fetch API (Clean & no unresolved promise memory leak)
    const originalFetch = window.fetch;
    window.fetch = function () {
        return originalFetch.apply(this, arguments)
            .then(response => {
                if (response.status === 419) {
                    window.location.reload();
                }
                return response;
            });
    };

    function resolveSkeletonVariant(rawUrl) {
        let pathname = '';
        try {
            const parsed = new URL(rawUrl || '', window.location.origin);
            pathname = (parsed.pathname || '').toLowerCase();
        } catch (err) {
            pathname = String(rawUrl || '').toLowerCase();
        }

        if (pathname === '/' || pathname === '/dashboard' || pathname.endsWith('/dashboard')) {
            return 'dashboard';
        }
        if (
            pathname.includes('/create') ||
            pathname.includes('/edit') ||
            (pathname.includes('sub-assy') && !pathname.includes('checksheets') && !pathname.includes('index'))
        ) {
            return 'form';
        }
        if (
            pathname.includes('traceability') ||
            pathname.includes('lot-trace') ||
            pathname.includes('dandory') ||
            pathname.includes('operator-compliance') ||
            pathname.includes('leveling')
        ) {
            return 'traceability';
        }
        if (
            pathname.includes('monthly-reports') ||
            pathname.includes('customer-claims') ||
            pathname.includes('durability-plating') ||
            pathname.includes('calibration')
        ) {
            return 'report';
        }
        if (
            pathname.includes('settings') ||
            pathname.includes('profile') ||
            pathname.includes('users')
        ) {
            return 'settings';
        }

        return 'table';
    }

    function showGlobalSkeleton(variant) {
        const $loader = $('#global-loader');
        if (!$loader.length) return;

        const targetVariant = variant || 'table';
        $loader.find('.sk-variant').removeClass('is-active');
        const $matched = $loader.find(`.sk-variant[data-skeleton="${targetVariant}"]`);
        if ($matched.length) {
            $matched.addClass('is-active');
        } else {
            $loader.find('.sk-variant[data-skeleton="table"]').addClass('is-active');
        }

        $loader.css({
            'display': 'flex',
            'pointer-events': 'auto'
        });
    }
    window.showGlobalSkeleton = showGlobalSkeleton;

    window.renderModalSkeleton = function (type) {
        const mode = type || 'detail';
        if (mode === 'edit-form') {
            return `
                <div class="sk-modal-wrap">
                    <div class="sk-grid-2">
                        <div class="sk-modal-card">
                            <div class="sk-box" style="height: 16px; width: 55%; margin-bottom: 0.25rem;"></div>
                            <div class="sk-box" style="height: 34px; width: 100%;"></div>
                            <div class="sk-grid-2">
                                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                            </div>
                            <div class="sk-box" style="height: 34px; width: 100%;"></div>
                            <div class="sk-box" style="height: 34px; width: 85%;"></div>
                        </div>
                        <div class="sk-modal-card">
                            <div class="sk-box" style="height: 16px; width: 50%; margin-bottom: 0.25rem;"></div>
                            <div class="sk-grid-2">
                                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                            </div>
                            <div class="sk-box" style="height: 34px; width: 100%;"></div>
                            <div class="sk-box" style="height: 68px; width: 100%;"></div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                        <div class="sk-box" style="height: 34px; width: 90px;"></div>
                        <div class="sk-box" style="height: 34px; width: 130px;"></div>
                    </div>
                </div>
            `;
        }

        if (mode === 'table') {
            return `
                <div class="sk-modal-wrap">
                    <div class="sk-modal-card">
                        <div class="sk-box" style="height: 16px; width: 35%;"></div>
                        <div class="sk-box" style="height: 32px; width: 100%;"></div>
                        <div class="sk-box" style="height: 32px; width: 100%;"></div>
                        <div class="sk-box" style="height: 32px; width: 100%;"></div>
                        <div class="sk-box" style="height: 32px; width: 92%;"></div>
                    </div>
                </div>
            `;
        }

        if (mode === 'preview') {
            return `
                <div class="sk-modal-wrap" style="align-items: center;">
                    <div class="sk-modal-card" style="width: 100%; max-width: 420px; align-items: center;">
                        <div class="sk-box" style="height: 16px; width: 60%;"></div>
                        <div class="sk-box" style="height: 200px; width: 100%;"></div>
                        <div class="sk-box" style="height: 14px; width: 75%;"></div>
                    </div>
                </div>
            `;
        }

        // Default: 'detail' / 'status'
        return `
            <div class="sk-modal-wrap">
                <div class="sk-modal-card">
                    <div class="sk-box" style="height: 18px; width: 45%;"></div>
                    <div class="sk-grid-3">
                        <div class="sk-box" style="height: 44px; width: 100%;"></div>
                        <div class="sk-box" style="height: 44px; width: 100%;"></div>
                        <div class="sk-box" style="height: 44px; width: 100%;"></div>
                    </div>
                </div>
                <div class="sk-modal-card">
                    <div class="sk-box" style="height: 16px; width: 35%;"></div>
                    <div class="sk-box" style="height: 28px; width: 100%;"></div>
                    <div class="sk-box" style="height: 28px; width: 95%;"></div>
                    <div class="sk-box" style="height: 28px; width: 88%;"></div>
                </div>
            </div>
        `;
    };

    window.renderTableRowsSkeleton = function (colSpan, rows) {
        const cols = colSpan || 5;
        const count = rows || 4;
        let html = '';
        for (let i = 0; i < count; i++) {
            html += `
                <tr>
                    <td colspan="${cols}" class="py-2 px-3">
                        <div class="sk-box" style="height: 18px; width: ${92 - (i % 3) * 8}%;"></div>
                    </td>
                </tr>
            `;
        }
        return html;
    };

    // Global Form Submission Loader
    $(document).on('submit', 'form', function (e) {
        if ($(this).attr('method') && $(this).attr('method').toUpperCase() === 'GET') {
            return;
        }

        if (this.checkValidity && !this.checkValidity()) {
            return;
        }

        if ($(this).attr('target') === '_blank') return;

        if ($(this).hasClass('ajax-form') || $(this).hasClass('no-loader') || e.isDefaultPrevented()) {
            return;
        }

        showGlobalSkeleton('form');

        setTimeout(() => {
            $(this).find('button[type="submit"]').prop('disabled', true);
        }, 10);
    });

    // Page Navigation Loader
    $(document).on('click', 'a', function (e) {
        const href = $(this).attr('href');
        const dataToggle = $(this).attr('data-toggle');

        // Aggressive exclusion: don't show loader for table links, modals, or simple hash links
        if (!href ||
            href === '#' ||
            href.startsWith('javascript:') ||
            $(this).attr('target') === '_blank' ||
            href.startsWith('#') ||
            $(this).closest('table').length || // NEW: Ignore links inside tables
            $(this).hasClass('no-loader') ||
            $(this).hasClass('btn-edit-tool') ||
            $(this).hasClass('btn-logout') ||
            $(this).hasClass('dropdown-toggle') ||
            dataToggle === 'modal' ||
            dataToggle === 'dropdown' ||
            e.isDefaultPrevented()) {
            return;
        }

        showGlobalSkeleton(resolveSkeletonVariant(href));

        // Safety: auto-hide loader if navigation doesn't complete (e.g. external link, back nav)
        if (window.__globalLoaderTimeout) clearTimeout(window.__globalLoaderTimeout);
        window.__globalLoaderTimeout = setTimeout(function () {
            $('#global-loader').fadeOut(function() {
                $(this).css('pointer-events', 'none'); // Ensure it's not blocking after fade
            });
        }, 3000);
    });

    // Hide loader if it was shown but navigation didn't complete
    $(window).on('pageshow', function (event) {
        $('#global-loader').fadeOut();
    });

    // Session Heartbeat
    if (config.sessionPingUrl) {
        setInterval(function () {
            $.get(config.sessionPingUrl).catch(function (err) {
                console.warn("Session heartbeat failed");
            });
        }, 10 * 60 * 1000); // 10 minutes
    }


    $(document).ajaxError(function (event, xhr, settings) {
        if (xhr.status === 419) {
            Swal.fire({
                icon: 'error',
                title: 'Sesi Berakhir',
                text: 'Sesi anda telah berakhir atau token keamanan kadaluarsa. Silakan refresh halaman untuk melanjutkan.',
                confirmButtonText: 'Refresh Halaman',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.reload();
                }
            });
        }
    });

    // Specific handler for downloads
    $(document).on('click', '.btn-download', function () {
        $('#global-loader').css('display', 'flex');
        setTimeout(function () {
            $('#global-loader').fadeOut();
        }, 5000);
    });
    // Global Native Validation Indonesian Translation
    document.addEventListener('invalid', (function () {
        return function (e) {
            e.preventDefault();
            const target = e.target;
            if (target.validity.valueMissing) {
                target.setCustomValidity('Harap isi bidang ini.');
            } else if (target.validity.typeMismatch && target.type === 'email') {
                target.setCustomValidity('Harap masukkan alamat email yang valid.');
            }
        };
    })(), true);

    document.addEventListener('input', function (e) {
        if (e.target && typeof e.target.setCustomValidity === 'function') {
            e.target.setCustomValidity('');
        }
    });
});
