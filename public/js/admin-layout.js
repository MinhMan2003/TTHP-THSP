(function () {
    if (window.__adminLayoutInitialized) {
        return;
    }

    window.__adminLayoutInitialized = true;

    const config = window.adminLayoutConfig || {};
    const toastConfig = config.toast || {};
    const toastLabels = toastConfig.labels || {};
    const closeLabel = toastConfig.closeLabel || 'Close notification';
    const alerts = config.alerts || {};
    const notifications = config.notifications || {};
    const notificationMessages = notifications.messages || {};
    const sidebarBreakpoint = Number(config.sidebarBreakpoint || 991.98);

    function resolveAdminToastContainer() {
        let container = document.getElementById('admin-toast-container');
        if (container) {
            return container;
        }

        container = document.createElement('div');
        container.id = 'admin-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);

        return container;
    }

    function dismissAdminToast(toast) {
        if (!toast || toast.dataset.closing === '1') {
            return;
        }

        toast.dataset.closing = '1';
        toast.classList.remove('is-visible');

        window.setTimeout(() => {
            toast.remove();
        }, 220);
    }

    function showAdminToast(level, message, titleOverride) {
        if (!message) {
            return;
        }

        const toastContainer = resolveAdminToastContainer();
        const toast = document.createElement('div');
        const icon = document.createElement('span');
        const content = document.createElement('div');
        const title = document.createElement('strong');
        const messageNode = document.createElement('div');
        const closeButton = document.createElement('button');
        const icons = {
            success: 'fa-circle-check',
            error: 'fa-circle-exclamation',
            warning: 'fa-triangle-exclamation',
            info: 'fa-circle-info',
        };

        toast.className = `admin-toast admin-toast--${level}`;
        icon.className = 'admin-toast__icon';
        icon.innerHTML = `<i class="fas ${icons[level] || icons.info}" aria-hidden="true"></i>`;

        content.className = 'admin-toast__content';
        title.className = 'admin-toast__title';
        title.textContent = titleOverride || toastLabels[level] || toastLabels.info || 'Notification';
        messageNode.className = 'admin-toast__message';
        messageNode.textContent = message;

        closeButton.type = 'button';
        closeButton.className = 'admin-toast__close';
        closeButton.setAttribute('aria-label', closeLabel);
        closeButton.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
        closeButton.addEventListener('click', () => dismissAdminToast(toast));

        content.appendChild(title);
        content.appendChild(messageNode);
        toast.appendChild(icon);
        toast.appendChild(content);
        toast.appendChild(closeButton);
        toastContainer.appendChild(toast);

        window.requestAnimationFrame(() => {
            toast.classList.add('is-visible');
        });

        window.setTimeout(() => {
            dismissAdminToast(toast);
        }, 5000);
    }

    function showModalFallback(level, payload, titleFallback) {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        const modalTitle = typeof payload.title === 'string' && payload.title.trim() !== ''
            ? payload.title
            : (titleFallback || toastLabels[level] || toastLabels.info || 'Notification');
        const modalMessage = typeof payload.text === 'string' && payload.text.trim() !== ''
            ? payload.text
            : modalTitle;

        showAdminToast(level, modalMessage, modalTitle);
    }

    function fireSwalAlert(payload, level, titleFallback) {
        if (!payload) {
            return;
        }

        if (window.Swal) {
            window.Swal.fire(payload);
            return;
        }

        showModalFallback(level, payload, titleFallback);
    }

    function showSuccessAlert() {
        const welcomeMessage = alerts.welcomeMessage || '';

        if (alerts.successModal) {
            fireSwalAlert(alerts.successModal, 'success', alerts.successTitle);
            return;
        }

        if (alerts.warningModal) {
            fireSwalAlert(alerts.warningModal, 'warning', alerts.noticeTitle);
            return;
        }

        if (alerts.errorModal) {
            fireSwalAlert(alerts.errorModal, 'error', alerts.errorTitle);
            return;
        }

        if (!alerts.successMessage && !welcomeMessage) {
            return;
        }

        if (alerts.showWelcomeScreen && welcomeMessage) {
            if (window.Swal) {
                window.Swal.fire({
                    icon: 'success',
                    title: alerts.successTitle,
                    text: welcomeMessage,
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                });
                return;
            }

            showAdminToast('success', welcomeMessage, alerts.successTitle);
            return;
        }

        if (window.Swal) {
            window.Swal.fire({
                icon: 'success',
                title: alerts.successTitle,
                text: alerts.successMessage,
                confirmButtonText: alerts.confirmButtonText,
                confirmButtonColor: '#6d5efc',
            });
            return;
        }

        showAdminToast('success', alerts.successMessage, alerts.successTitle);
    }

    function showErrorAlert() {
        if (!alerts.errorMessage) {
            return;
        }

        if (window.Swal) {
            window.Swal.fire({
                icon: 'error',
                title: alerts.errorTitle,
                text: alerts.errorMessage,
                confirmButtonText: alerts.confirmButtonText,
                confirmButtonColor: '#ef4444',
            });
            return;
        }

        showAdminToast('error', alerts.errorMessage, alerts.errorTitle);
    }

    function showWarningAlert() {
        if (!alerts.warningMessage) {
            return;
        }

        if (window.Swal) {
            window.Swal.fire({
                icon: 'warning',
                title: alerts.noticeTitle,
                text: alerts.warningMessage,
                confirmButtonText: alerts.confirmButtonText,
                confirmButtonColor: '#f59e0b',
            });
            return;
        }

        showAdminToast('warning', alerts.warningMessage, alerts.noticeTitle);
    }

    function initAutoDismissAlerts() {
        document.querySelectorAll('.alert[data-auto-dismiss]').forEach((alertElement) => {
            const timeout = Number(alertElement.dataset.autoDismiss || 0);

            if (timeout <= 0) {
                return;
            }

            window.setTimeout(() => {
                if (!alertElement.isConnected) {
                    return;
                }

                if (window.bootstrap?.Alert) {
                    window.bootstrap.Alert.getOrCreateInstance(alertElement).close();
                    return;
                }

                alertElement.classList.remove('show');
                alertElement.remove();
            }, timeout);
        });
    }

    function handleAlertFeedback() {
        showSuccessAlert();
        showErrorAlert();
        showWarningAlert();
    }

    function toggleSidebar() {
        if (window.innerWidth > sidebarBreakpoint) {
            return;
        }

        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }

    function resolveToastLevel(severity) {
        switch (severity) {
            case 'success':
                return 'success';
            case 'error':
                return 'error';
            case 'warning':
                return 'warning';
            default:
                return 'info';
        }
    }

    function initNotificationPolling() {
        if (!notifications.enabled) {
            return;
        }

        const pollUrl = notifications.pollUrl || null;
        const menuUrl = notifications.menuUrl || null;
        const currentUrl = notifications.currentUrl || window.location.href;
        const initialPollDelayMs = Number(notifications.initialPollDelayMs || 6000);
        const configuredPollIntervalMs = Number(notifications.pollIntervalMs || 90000);
        const foregroundPollGraceMs = Number(notifications.foregroundPollGraceMs || 15000);
        const eagerMenuBoot = Boolean(notifications.eagerMenuBoot);
        const menuLoadingLabel = notifications.menuLoadingLabel || 'Loading notifications...';
        const menuErrorLabel = notifications.menuErrorLabel || 'Unable to load notifications.';
        const notificationDropdown = document.getElementById('adminNotificationDropdown');
        const notificationMenuContent = document.getElementById('adminNotificationMenuContent');
        const bootTimestamp = Date.now();
        const badge = document.getElementById('adminNotificationBadge');
        const seenStorageKey = 'admin-notification-toast-seen';
        const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection || null;
        const effectiveType = typeof connection?.effectiveType === 'string' ? connection.effectiveType : '';
        const saveDataEnabled = Boolean(connection?.saveData);
        const constrainedNetwork = saveDataEnabled || effectiveType === 'slow-2g' || effectiveType === '2g';
        const pollIntervalMs = constrainedNetwork
            ? Math.max(configuredPollIntervalMs, 180000)
            : configuredPollIntervalMs;
        let seenIds = new Set();
        let pollInFlight = false;
        let menuInFlight = false;
        let menuLoaded = false;
        let menuDirty = true;
        let menuLastLoadedAt = 0;
        let lastPollAt = 0;

        try {
            const stored = JSON.parse(sessionStorage.getItem(seenStorageKey) || '[]');
            if (Array.isArray(stored)) {
                seenIds = new Set(stored);
            }
        } catch (error) {
            seenIds = new Set();
        }

        function persistSeenIds() {
            try {
                sessionStorage.setItem(seenStorageKey, JSON.stringify(Array.from(seenIds).slice(-120)));
            } catch (error) {
                // Ignore storage errors.
            }
        }

        function updateBadge(count) {
            if (!badge) {
                return;
            }

            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.remove('d-none');
            } else {
                badge.textContent = '0';
                badge.classList.add('d-none');
            }
        }

        function renderMenuStatus(message) {
            if (!notificationMenuContent) {
                return;
            }

            notificationMenuContent.innerHTML = `<div class="p-3 text-muted small">${message}</div>`;
        }

        async function loadNotificationMenu(forceRefresh) {
            if (!menuUrl || !notificationMenuContent || menuInFlight || navigator.onLine === false) {
                return;
            }

            const menuIsFresh = menuLoaded && !menuDirty && (Date.now() - menuLastLoadedAt) < 30000;

            if (!forceRefresh && menuIsFresh) {
                return;
            }

            menuInFlight = true;

            if (!menuLoaded || forceRefresh) {
                renderMenuStatus(menuLoadingLabel);
            }

            try {
                const requestUrl = new URL(menuUrl, window.location.origin);
                requestUrl.searchParams.set('redirect_to', currentUrl);

                const response = await fetch(requestUrl.toString(), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Menu request failed');
                }

                const payload = await response.json();
                notificationMenuContent.innerHTML = payload.html || '';
                updateBadge(Number(payload.unread_count || 0));
                menuLoaded = true;
                menuDirty = false;
                menuLastLoadedAt = Date.now();
            } catch (error) {
                if (!menuLoaded || forceRefresh) {
                    renderMenuStatus(menuErrorLabel);
                }
            } finally {
                menuInFlight = false;
            }
        }

        function showToast(title, message, severity) {
            const level = resolveToastLevel(severity);
            showAdminToast(level, message, title);
        }

        function collectFreshNotifications(items) {
            return (Array.isArray(items) ? items : []).filter((item) => {
                if (!item || !item.id || !item.created_at) {
                    return false;
                }

                const createdAt = Date.parse(item.created_at);

                if (Number.isNaN(createdAt) || createdAt < (bootTimestamp - 5000) || seenIds.has(item.id)) {
                    return false;
                }

                return ['fee_notice_dispatch', 'payment_transfer'].includes(item.notification_type);
            });
        }

        function announceNotifications(items) {
            if (!items.length) {
                return;
            }

            items.forEach((item) => seenIds.add(item.id));
            persistSeenIds();

            const paymentTransfers = items.filter((item) => item.notification_type === 'payment_transfer');
            const feeNoticeItems = items.filter((item) => item.notification_type === 'fee_notice_dispatch');
            const otherItems = items.filter((item) => !['payment_transfer', 'fee_notice_dispatch'].includes(item.notification_type));

            if (paymentTransfers.length > 1) {
                showToast(
                    String(notificationMessages.paymentTransferMultipleTitleTemplate || 'New payment transfers')
                        .replace('{count}', String(paymentTransfers.length)),
                    notificationMessages.paymentTransferMultipleMessage || 'Review the latest transfer notifications.',
                    'success'
                );
            } else if (paymentTransfers.length === 1) {
                const item = paymentTransfers[0];

                showToast(
                    item.title || notificationMessages.paymentTransferSingleTitleFallback || 'New payment transfer',
                    item.summary || notificationMessages.paymentTransferSingleMessageFallback || 'A new payment transfer was recorded.',
                    item.severity || 'success'
                );
            }

            if (feeNoticeItems.length > 3) {
                const sentCount = feeNoticeItems.filter((item) => item.status === 'sent').length;
                const failedCount = feeNoticeItems.filter((item) => item.status === 'failed').length;
                const skippedCount = feeNoticeItems.filter((item) => item.status === 'skipped').length;
                const summaryParts = [];

                if (sentCount > 0) {
                    summaryParts.push(`${sentCount} ${notificationMessages.feeNoticeSentLabel || 'emails sent'}`);
                }

                if (failedCount > 0) {
                    summaryParts.push(`${failedCount} ${notificationMessages.feeNoticeFailedLabel || 'emails failed'}`);
                }

                if (skippedCount > 0) {
                    summaryParts.push(`${skippedCount} ${notificationMessages.feeNoticeSkippedLabel || 'emails skipped'}`);
                }

                showToast(
                    notificationMessages.feeNoticeSummaryTitle || 'Email dispatch updated',
                    summaryParts.join(', '),
                    failedCount > 0 ? 'warning' : 'success'
                );
            } else {
                feeNoticeItems
                    .sort((left, right) => Date.parse(left.created_at) - Date.parse(right.created_at))
                    .forEach((item) => {
                        showToast(
                            item.title || notificationMessages.notificationTitleFallback || 'Admin notification',
                            item.summary || notificationMessages.notificationMessageFallback || 'You have a new notification.',
                            item.severity || 'info'
                        );
                    });
            }

            otherItems
                .sort((left, right) => Date.parse(left.created_at) - Date.parse(right.created_at))
                .forEach((item) => {
                    showToast(
                        item.title || notificationMessages.notificationTitleFallback || 'Admin notification',
                        item.summary || notificationMessages.notificationMessageFallback || 'You have a new notification.',
                        item.severity || 'info'
                    );
                });
        }

        async function pollAdminNotifications() {
            if (!pollUrl || pollInFlight || document.hidden || navigator.onLine === false) {
                return;
            }

            pollInFlight = true;
            lastPollAt = Date.now();

            try {
                const response = await fetch(pollUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const freshNotifications = collectFreshNotifications(payload.notifications || []);

                updateBadge(Number(payload.unread_count || 0));

                if (freshNotifications.length > 0 || menuLoaded) {
                    menuDirty = true;
                }

                announceNotifications(freshNotifications);
            } catch (error) {
                // Ignore polling errors on the UI.
            } finally {
                pollInFlight = false;
            }
        }

        if (notificationDropdown) {
            notificationDropdown.addEventListener('show.bs.dropdown', function () {
                pollAdminNotifications();
                loadNotificationMenu(false);
            });
        }

        window.setTimeout(function () {
            pollAdminNotifications();
        }, constrainedNetwork ? Math.max(initialPollDelayMs, 12000) : initialPollDelayMs);

        if (eagerMenuBoot && !constrainedNetwork) {
            window.setTimeout(function () {
                loadNotificationMenu(false);
            }, Math.max(initialPollDelayMs, 12000));
        }

        window.setInterval(pollAdminNotifications, pollIntervalMs);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && (Date.now() - lastPollAt) >= foregroundPollGraceMs) {
                pollAdminNotifications();
            }
        });
        window.addEventListener('online', function () {
            pollAdminNotifications();
        });
    }

    window.showAdminToast = showAdminToast;
    window.toggleSidebar = toggleSidebar;

    initAutoDismissAlerts();
    handleAlertFeedback();
    initNotificationPolling();
})();
