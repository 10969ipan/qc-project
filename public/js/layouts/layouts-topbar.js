document.addEventListener('DOMContentLoaded', function () {
    const config = window.__LAYOUTS_TOPBAR__ || {};
    const notificationList = document.getElementById('notification-list');
    const notificationBadge = document.getElementById('notification-badge');
    const markAllReadBtn = document.getElementById('mark-all-read');
    const clearAllBtn = document.getElementById('clear-all-notifications');
    const menuToggle = document.getElementById('mobile-menu-toggle');
    const navMenu = document.getElementById('topbar-nav-menu');

    function closeAllDropdowns() {
        const openMenus = document.querySelectorAll('.main-nav .dropdown-menu.show, .main-nav .sub-menu.show');
        const expandedItems = document.querySelectorAll('.main-nav .expanded');
        
        openMenus.forEach(menu => menu.classList.remove('show'));
        expandedItems.forEach(item => item.classList.remove('expanded'));
    }

    let notifOffset = 0;
    let isLoadingMoreNotifs = false;
    const NOTIF_PAGE_SIZE = 20;

    function fetchNotifications(append = false, offset = 0) {
        if (!config.notificationsIndexUrl) return;
        if (append && isLoadingMoreNotifs) return;

        if (append) {
            isLoadingMoreNotifs = true;
            const loadMoreWrap = document.getElementById('notif-load-more-wrap');
            if (loadMoreWrap) {
                loadMoreWrap.innerHTML = `
                    <div class="px-3 py-2">
                        <div class="sk-box mb-2" style="height: 16px; width: 85%;"></div>
                        <div class="sk-box" style="height: 14px; width: 65%;"></div>
                    </div>
                `;
            }
        }

        const sep = config.notificationsIndexUrl.includes('?') ? '&' : '?';
        const url = `${config.notificationsIndexUrl}${sep}limit=${NOTIF_PAGE_SIZE}&offset=${offset}`;

        fetch(url)
            .then(response => {
                if (response.status === 419) {
                    window.location.reload();
                    return;
                }
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (!data) return;
                updateBadge(data.unread_count);
                notifOffset = typeof data.next_offset === 'number'
                    ? data.next_offset
                    : (offset + (data.notifications ? data.notifications.length : 0));
                renderNotifications(data.notifications || [], append, Boolean(data.has_more), data.remaining_count || 0);
            })
            .catch(error => {
                console.error('Error fetching notifications:', error);
                if (append) {
                    const loadMoreWrap = document.getElementById('notif-load-more-wrap');
                    if (loadMoreWrap) {
                        loadMoreWrap.innerHTML = '<a href="#" id="btn-notif-load-more" class="font-weight-bold text-danger text-decoration-none d-inline-block py-1" style="font-size: 0.8rem; cursor: pointer;">Failed to load. Retry</a>';
                        const retryBtn = document.getElementById('btn-notif-load-more');
                        if (retryBtn) {
                            retryBtn.addEventListener('click', function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                                fetchNotifications(true, notifOffset);
                            });
                        }
                    }
                } else if (notificationList) {
                    notificationList.innerHTML = '<div class="text-center p-4 small text-muted">Failed to load notifications.</div>';
                }
            })
            .finally(() => {
                isLoadingMoreNotifs = false;
            });
    }

    function updateBadge(count) {
        if (!notificationBadge) return;
        if (count > 0) {
            notificationBadge.textContent = count > 9 ? '9+' : count;
            notificationBadge.classList.remove('d-none');
        } else {
            notificationBadge.classList.add('d-none');
        }
    }

    function buildNotificationItemHtml(notif, avatarUrl) {
        const timeAgo = formatTimeAgo(new Date(notif.created_at));
        const detailUrl = notif.data && notif.data.url ? notif.data.url : '#';
        const unreadClass = notif.is_read ? '' : 'is-unread';
        const requesterName = notif.requester_name || 'Staff';
        const requesterRole = notif.requester_role || 'STAFF';

        let detailHtml = `<div class="small text-secondary line-clamp-notification" style="font-size: 0.78rem; line-height: 1.4;">${notif.message}</div>`;
        if (notif.type === 'calibration_due_soon') {
            detailHtml = `
                <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.35;">
                    Verification due <strong class="text-warning">${notif.target_date || '-'}</strong> &middot; Plant <strong class="text-dark">${notif.plant_name || '-'}</strong>
                </div>
                <div class="notif-meta-row">
                    ${notif.serial_number ? `<span class="notif-meta-chip"><span class="text-muted mr-1">S/N:</span><strong class="font-monospace">${notif.serial_number}</strong></span>` : ''}
                    ${notif.bagian ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Section:</span><strong>${notif.bagian}</strong></span>` : ''}
                </div>
            `;
        } else if (notif.type === 'leveling_ng') {
            const statusColor = notif.ng_status === 'waiting_verify' ? 'text-info' : 'text-danger';
            detailHtml = `
                <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.35;">
                    <strong class="${statusColor}">${notif.status_label || 'NG Finding'}</strong> &middot; Audit ${notif.audit_date || '-'}
                </div>
                <div class="notif-meta-row">
                    ${notif.bagian ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Section:</span><strong>${notif.bagian}</strong></span>` : ''}
                    ${notif.part_name ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Part:</span><strong>${notif.part_name}</strong></span>` : ''}
                </div>
            `;
        } else if (notif.type === 'rejection_alert') {
            detailHtml = `
                <div class="text-secondary line-clamp-notification" style="font-size: 0.78rem; line-height: 1.35;">${notif.message}</div>
                <div class="notif-meta-row">
                    ${notif.checksheet_type ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Module:</span><strong>${notif.checksheet_type}</strong></span>` : ''}
                    ${notif.rejected_by ? `<span class="notif-meta-chip text-danger"><span class="text-muted mr-1">Rejected by:</span><strong>${notif.rejected_by}</strong></span>` : ''}
                </div>
            `;
        } else if (notif.plant_name || notif.part_number || notif.category_name) {
            detailHtml = `
                <div class="text-secondary" style="font-size: 0.78rem; line-height: 1.35;">
                    Pending approval at Plant <strong class="text-dark">${notif.plant_name || '-'}</strong>
                </div>
                <div class="notif-meta-row">
                    ${notif.part_number ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Part:</span><strong class="font-monospace">${notif.part_number}</strong></span>` : ''}
                    ${notif.category_name ? `<span class="notif-meta-chip"><span class="text-muted mr-1">Category:</span><strong>${notif.category_name}</strong></span>` : ''}
                </div>
            `;
        }

        let leftVisual = `<img class="notif-profile-avatar" src="${avatarUrl}" alt="${requesterName}">`;
        if (notif.type === 'calibration_due_soon') {
            leftVisual = `<div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning text-white mb-1" style="width: 38px; height: 38px;"><i class="fas fa-calendar-alt"></i></div>`;
        } else if (notif.type === 'leveling_ng') {
            const bgClass = notif.ng_status === 'waiting_verify' ? 'bg-info' : 'bg-danger';
            const iconClass = notif.ng_status === 'waiting_verify' ? 'fa-clipboard-check' : 'fa-exclamation-circle';
            leftVisual = `<div class="d-inline-flex align-items-center justify-content-center rounded-circle ${bgClass} text-white mb-1" style="width: 38px; height: 38px;"><i class="fas ${iconClass}"></i></div>`;
        } else if (notif.type === 'rejection_alert') {
            leftVisual = `<div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger text-white mb-1" style="width: 38px; height: 38px;"><i class="fas fa-times-circle"></i></div>`;
        }

        return `
            <a class="dropdown-item d-flex notification-item ${unreadClass}" href="${detailUrl}" data-id="${notif.id}" data-type="${notif.type || ''}">
                <div class="notif-profile-col">
                    ${leftVisual}
                    <div class="notif-profile-name">${requesterName}</div>
                    <div class="notif-profile-role">${requesterRole}</div>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem; line-height: 1.3;">${notif.title}</div>
                    ${detailHtml}
                </div>
                <div class="flex-shrink-0 ml-2" style="text-align: right;">
                    <span class="small text-muted text-nowrap" style="font-size: 0.72rem;">${timeAgo}</span>
                </div>
            </a>
        `;
    }

    function bindNotificationItemClicks(rootEl) {
        rootEl.querySelectorAll('.notification-item').forEach(item => {
            if (item.dataset.boundClick === '1') return;
            item.dataset.boundClick = '1';
            item.addEventListener('click', function (e) {
                const id = this.getAttribute('data-id');
                const type = this.getAttribute('data-type');
                const href = this.getAttribute('href');

                // Master item approval, calibration due soon & leveling NG stay persistent until actioned
                const isPersistent = type === 'master_item_approval' || type === 'calibration_due_soon' || type === 'leveling_ng';

                if (!isPersistent) {
                    // Immediately remove the clicked element from the dropdown list
                    this.remove();

                    // Show 'No notifications' if list is empty
                    const remaining = document.querySelectorAll('.notification-item');
                    if (remaining.length === 0) {
                        if (notificationList) {
                            notificationList.innerHTML = '<div class="text-center p-3 small text-muted">No notifications</div>';
                        }
                    }

                    // Update/decrement badge count
                    let currentBadgeText = notificationBadge ? notificationBadge.textContent : '0';
                    if (currentBadgeText.includes('+')) {
                        fetchNotifications(false, 0);
                    } else {
                        let count = parseInt(currentBadgeText) || 0;
                        if (count > 0) {
                            updateBadge(count - 1);
                        }
                    }
                }

                const readUrl = config.markAsReadUrlTemplate
                    ? config.markAsReadUrlTemplate.replace(':id', id)
                    : `/notifications/${id}/read`;

                // Handle navigation and marking as read synchronously/sequentially
                if (e.button === 1 || e.ctrlKey || e.metaKey || e.shiftKey) {
                    // Middle click or ctrl/cmd/shift click: let browser handle new tab/window,
                    // but still fire markAsRead in background.
                    markAsRead(id);
                } else {
                    e.preventDefault();

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    fetch(readUrl, {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    }).then(response => {
                        if (response.status === 419) {
                            window.location.reload();
                        } else if (href && href !== '#') {
                            window.location.href = href;
                        }
                    }).catch(() => {
                        if (href && href !== '#') {
                            window.location.href = href;
                        }
                    });
                }
            });
        });
    }

    function renderNotifications(notifications, append = false, hasMore = false, remainingCount = 0) {
        if (!notificationList) return;

        const avatarUrl = config.defaultAvatarUrl || '/startbootstrap-sb-admin-2-gh-pages/img/undraw_profile.svg';

        const existingLoadMore = document.getElementById('notif-load-more-wrap');
        if (existingLoadMore) {
            existingLoadMore.remove();
        }

        if (!append && notifications.length === 0) {
            notificationList.innerHTML = '<div class="text-center p-3 small text-muted">No notifications</div>';
            return;
        }

        const itemsHtml = notifications.map(notif => buildNotificationItemHtml(notif, avatarUrl)).join('');

        if (append) {
            notificationList.insertAdjacentHTML('beforeend', itemsHtml);
        } else {
            notificationList.innerHTML = itemsHtml;
        }

        if (hasMore) {
            const nextBatch = Math.min(NOTIF_PAGE_SIZE, remainingCount || NOTIF_PAGE_SIZE);
            const loadMoreHtml = `
                <div id="notif-load-more-wrap" class="p-2 text-center border-top" style="background: #f8fafc;">
                    <a href="#" id="btn-notif-load-more" class="font-weight-bold text-dark text-decoration-none d-inline-block py-1" style="font-size: 0.8rem; cursor: pointer;">
                        View more (+${nextBatch}${remainingCount > nextBatch ? ` of ${remainingCount} remaining` : ''})
                    </a>
                </div>
            `;
            notificationList.insertAdjacentHTML('beforeend', loadMoreHtml);
            const loadMoreBtn = document.getElementById('btn-notif-load-more');
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    fetchNotifications(true, notifOffset);
                });
            }
        }

        bindNotificationItemClicks(notificationList);
    }

    function markAsRead(id) {
        const readUrl = config.markAsReadUrlTemplate
            ? config.markAsReadUrlTemplate.replace(':id', id)
            : `/notifications/${id}/read`;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        fetch(readUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        }).then(response => {
            if (response.status === 419) {
                window.location.reload();
            }
        });
    }

    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!config.notificationsMarkAllReadUrl) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch(config.notificationsMarkAllReadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            }).then(response => {
                if (response.status === 419) {
                    window.location.reload();
                    return;
                }
                fetchNotifications(false, 0);
            });
        });
    }

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!config.notificationsClearAllUrl) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            fetch(config.notificationsClearAllUrl, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            }).then(response => {
                if (response.status === 419) {
                    window.location.reload();
                    return;
                }
                return response.json();
            }).then(data => {
                fetchNotifications(false, 0);
            }).catch(error => console.error('Error clearing notifications:', error));
        });
    }

    function formatTimeAgo(date) {
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);
        if (diffInSeconds < 60) return 'Recent';
        if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + 'm ago';
        if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + 'h ago';
        return date.toLocaleDateString();
    }

    window.fetchTopNotifications = fetchNotifications;
    window.addEventListener('notification-updated', function () {
        fetchNotifications(false, 0);
    });

    fetchNotifications();

    // Mobile Menu Toggle
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            navMenu.classList.toggle('show');
        });

        document.addEventListener('click', function (event) {
            if (navMenu.classList.contains('show') && !navMenu.contains(event.target) && !menuToggle.contains(event.target)) {
                navMenu.classList.remove('show');
                closeAllDropdowns();
            }
        });
    }

    $(document).on('show.bs.modal', function () {
        closeAllDropdowns();
        if (navMenu) navMenu.classList.remove('show');
    });

    const leafItems = document.querySelectorAll('.main-nav a:not([href="#"])');
    leafItems.forEach(item => {
        item.addEventListener('click', function () {
            closeAllDropdowns();
            if (navMenu) navMenu.classList.remove('show');
        });
    });

    // Collapsible Menu Toggle (Manual)
    const mainNavItems = document.querySelectorAll('.main-nav > li.dropdown-item-hover > a');
    mainNavItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            const parentLi = this.parentElement;
            const dropdownMenu = this.nextElementSibling;

            if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                const isOpen = dropdownMenu.classList.contains('show');

                const siblings = parentLi.parentElement.querySelectorAll(':scope > li.dropdown-item-hover');
                siblings.forEach(sibling => {
                    if (sibling !== parentLi) {
                        sibling.classList.remove('expanded');
                        const siblingLink = sibling.querySelector(':scope > a');
                        if (siblingLink) siblingLink.classList.remove('expanded');
                        const siblingMenu = sibling.querySelector(':scope > .dropdown-menu');
                        if (siblingMenu) siblingMenu.classList.remove('show');
                    }
                });

                if (isOpen) {
                    this.classList.remove('expanded');
                    dropdownMenu.classList.remove('show');
                } else {
                    this.classList.add('expanded');
                    dropdownMenu.classList.add('show');
                }
            }
        });
    });

    // Nested submenu toggle (Manual)
    const subMenuItems = document.querySelectorAll('.main-nav .dropdown-menu .has-submenu > a');
    subMenuItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const dropdownMenu = this.nextElementSibling;
            if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                const isOpen = dropdownMenu.classList.contains('show');

                const siblings = this.parentElement.parentElement.querySelectorAll(':scope > li.has-submenu');
                siblings.forEach(sibling => {
                    if (sibling !== this.parentElement) {
                        const siblingLink = sibling.querySelector(':scope > a');
                        const siblingMenu = sibling.querySelector(':scope > .dropdown-menu');
                        if (siblingLink) siblingLink.classList.remove('expanded');
                        if (siblingMenu) siblingMenu.classList.remove('show');
                    }
                });

                if (isOpen) {
                    this.classList.remove('expanded');
                    dropdownMenu.classList.remove('show');
                } else {
                    this.classList.add('expanded');
                    dropdownMenu.classList.add('show');
                }
            }
        });
    });

    // User Profile Modal & AJAX Update
    const profileModal = document.getElementById('modalUserProfile');
    const profileForm = document.getElementById('formUserProfile');
    const profileErrors = document.getElementById('profile-form-errors');

    const profileFieldMap = {
        name: { inputId: 'profile_name_input', errorId: 'error_profile_name' },
        current_password: { inputId: 'profile_current_password', errorId: 'error_profile_current_password' },
        new_password: { inputId: 'profile_new_password', errorId: 'error_profile_new_password' },
        new_password_confirmation: { inputId: 'profile_new_password_confirmation', errorId: 'error_profile_new_password_confirmation' }
    };

    function clearProfileErrors() {
        if (profileErrors) {
            profileErrors.classList.add('d-none');
            profileErrors.innerHTML = '';
        }
        Object.values(profileFieldMap).forEach(({ inputId, errorId }) => {
            const input = document.getElementById(inputId);
            const errEl = document.getElementById(errorId);
            if (input) input.classList.remove('is-invalid');
            if (errEl) {
                errEl.classList.add('d-none');
                errEl.textContent = '';
            }
        });
    }

    if (profileModal && typeof $ !== 'undefined') {
        $(profileModal).on('show.bs.modal', function () {
            clearProfileErrors();
            const topbarName = document.getElementById('topbar-user-name');
            const nameInput = document.getElementById('profile_name_input');
            if (topbarName && nameInput) {
                nameInput.value = topbarName.textContent.trim();
            }
            ['profile_current_password', 'profile_new_password', 'profile_new_password_confirmation'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.value = '';
                    el.type = 'password';
                }
            });
            profileModal.querySelectorAll('.btn-toggle-profile-password i').forEach(icon => {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            });
        });

        profileModal.querySelectorAll('.btn-toggle-profile-password').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetSel = this.getAttribute('data-target');
                const input = targetSel ? document.querySelector(targetSel) : null;
                const icon = this.querySelector('i');
                if (!input) return;

                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                if (icon) {
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);
                }
            });
        });
    }

    if (profileForm) {
        Object.values(profileFieldMap).forEach(({ inputId, errorId }) => {
            const input = document.getElementById(inputId);
            const errEl = document.getElementById(errorId);
            if (input) {
                input.addEventListener('input', function () {
                    input.classList.remove('is-invalid');
                    if (errEl) {
                        errEl.classList.add('d-none');
                        errEl.textContent = '';
                    }
                });
            }
        });

        function setProfileFieldError(field, message) {
            const mapping = profileFieldMap[field];
            if (!mapping) return false;
            const input = document.getElementById(mapping.inputId);
            const errEl = document.getElementById(mapping.errorId);
            if (input) input.classList.add('is-invalid');
            if (errEl) {
                errEl.textContent = message;
                errEl.classList.remove('d-none');
                return true;
            }
            return false;
        }

        profileForm.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            const submitBtn = document.getElementById('btnSaveUserProfile');
            const originalHtml = submitBtn ? submitBtn.innerHTML : '';

            clearProfileErrors();

            const nameVal = (document.getElementById('profile_name_input')?.value || '').trim();
            const currentPass = document.getElementById('profile_current_password')?.value || '';
            const newPass = document.getElementById('profile_new_password')?.value || '';
            const confirmPass = document.getElementById('profile_new_password_confirmation')?.value || '';

            let hasClientError = false;
            let firstInvalidId = null;

            if (!nameVal) {
                setProfileFieldError('name', 'Full name is required.');
                hasClientError = true;
                firstInvalidId = firstInvalidId || 'profile_name_input';
            }

            if (currentPass || newPass || confirmPass) {
                if (!currentPass) {
                    setProfileFieldError('current_password', 'Current password is required to change your password.');
                    hasClientError = true;
                    firstInvalidId = firstInvalidId || 'profile_current_password';
                }
                if (!newPass) {
                    setProfileFieldError('new_password', 'New password is required.');
                    hasClientError = true;
                    firstInvalidId = firstInvalidId || 'profile_new_password';
                } else if (newPass.length < 6) {
                    setProfileFieldError('new_password', 'New password must be at least 6 characters.');
                    hasClientError = true;
                    firstInvalidId = firstInvalidId || 'profile_new_password';
                }
                if (newPass && newPass !== confirmPass) {
                    setProfileFieldError('new_password_confirmation', 'New password confirmation does not match.');
                    hasClientError = true;
                    firstInvalidId = firstInvalidId || 'profile_new_password_confirmation';
                }
            }

            if (hasClientError) {
                if (firstInvalidId) {
                    document.getElementById(firstInvalidId)?.focus();
                }
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1"></i> Saving...';
            }

            const formData = new FormData(profileForm);
            fetch(profileForm.getAttribute('action'), {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(async response => {
                    if (response.status === 419) {
                        window.location.reload();
                        return null;
                    }
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        throw { status: response.status, data: data };
                    }
                    return data;
                })
                .then(data => {
                    if (!data) return;
                    if (data.user && data.user.name) {
                        const topbarName = document.getElementById('topbar-user-name');
                        const dropdownName = document.getElementById('dropdown-user-name');
                        const welcomeName = document.getElementById('dashboard-welcome-name');
                        if (topbarName) topbarName.textContent = data.user.name;
                        if (dropdownName) dropdownName.textContent = data.user.name;
                        if (welcomeName) welcomeName.textContent = data.user.name;
                    }
                    if (typeof $ !== 'undefined' && profileModal) {
                        $(profileModal).modal('hide');
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: data.message || 'Profile updated successfully.',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    }
                })
                .catch(err => {
                    const fallbackMessages = [];
                    if (err && err.data && err.data.errors) {
                        Object.entries(err.data.errors).forEach(([field, arr]) => {
                            const msg = Array.isArray(arr) ? arr[0] : arr;
                            if (!msg) return;

                            let targetField = field;
                            if (field === 'new_password' && (msg.toLowerCase().includes('confirmation') || msg.toLowerCase().includes('match'))) {
                                targetField = 'new_password_confirmation';
                            }

                            const mapping = profileFieldMap[targetField];
                            if (mapping) {
                                const input = document.getElementById(mapping.inputId);
                                const errEl = document.getElementById(mapping.errorId);
                                if (input) input.classList.add('is-invalid');
                                if (errEl) {
                                    errEl.textContent = msg;
                                    errEl.classList.remove('d-none');
                                    return;
                                }
                            }
                            fallbackMessages.push(msg);
                        });
                    } else if (err && err.data && err.data.message) {
                        fallbackMessages.push(err.data.message);
                    } else {
                        fallbackMessages.push('An error occurred while saving your profile.');
                    }

                    if (fallbackMessages.length && profileErrors) {
                        profileErrors.innerHTML = '<ul class="mb-0 pl-3">' + fallbackMessages.map(m => `<li>${m}</li>`).join('') + '</ul>';
                        profileErrors.classList.remove('d-none');
                    }
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                });
        });
    }
});
