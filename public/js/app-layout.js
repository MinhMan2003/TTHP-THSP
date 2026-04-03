(function () {
    if (window.__appLayoutInitialized) {
        return;
    }

    window.__appLayoutInitialized = true;

    const config = window.appLayoutConfig || {};
    const flash = config.flash || {};
    const toastConfig = config.toast || {};
    const toastLabels = toastConfig.labels || {};
    const closeLabel = toastConfig.closeLabel || 'Close notification';
    const mobileBreakpoint = Number(config.mobileBreakpoint || 991);

    const stopEvent = (event) => {
        if (!event) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
    };

    function toggleTopUserPanel(event) {
        stopEvent(event);

        const panel = document.getElementById('topUserPanel');
        if (!panel) {
            return;
        }

        panel.classList.toggle('show');
    }

    function toggleMobileTopbarPanel(event) {
        stopEvent(event);

        const panel = document.getElementById('mobileTopbarPanel');
        if (!panel || window.innerWidth > mobileBreakpoint) {
            return;
        }

        panel.classList.toggle('show');
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (!sidebar || !overlay || window.innerWidth > mobileBreakpoint) {
            return;
        }

        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }

    function bindDismissHandlers() {
        document.addEventListener('click', function (event) {
            const topUserWrap = document.querySelector('.top-user-wrap');
            const topUserPanel = document.getElementById('topUserPanel');

            if (topUserWrap && topUserPanel && !topUserWrap.contains(event.target)) {
                topUserPanel.classList.remove('show');
            }

            const mobileTopbarPanel = document.getElementById('mobileTopbarPanel');
            const mobileTopbarMenuToggle = document.getElementById('mobileTopbarMenuToggle');

            if (
                mobileTopbarPanel &&
                mobileTopbarMenuToggle &&
                !mobileTopbarPanel.contains(event.target) &&
                !mobileTopbarMenuToggle.contains(event.target)
            ) {
                mobileTopbarPanel.classList.remove('show');
            }

            if (window.innerWidth > mobileBreakpoint) {
                return;
            }

            const sidebar = document.getElementById('appSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleButton = document.querySelector('.sidebar-toggle');

            if (!sidebar || !overlay || !sidebar.classList.contains('show')) {
                return;
            }

            const clickedInsideSidebar = sidebar.contains(event.target);
            const clickedToggle = toggleButton && toggleButton.contains(event.target);

            if (!clickedInsideSidebar && !clickedToggle) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });
    }

    function initScrollTopButton() {
        const scrollTopButton = document.getElementById('scrollTopButton');
        if (!scrollTopButton) {
            return;
        }

        let frameId = 0;

        const toggleScrollTopButton = () => {
            scrollTopButton.classList.toggle('is-visible', window.scrollY > 280);
        };

        const scheduleToggleScrollTopButton = () => {
            if (frameId !== 0) {
                return;
            }

            frameId = window.requestAnimationFrame(() => {
                frameId = 0;
                toggleScrollTopButton();
            });
        };

        scrollTopButton.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        window.addEventListener('scroll', scheduleToggleScrollTopButton, { passive: true });
        toggleScrollTopButton();
    }

    function initDesktopTopbar() {
        const contentTopbar = document.getElementById('contentTopbar');
        const contentTopbarShell = document.getElementById('contentTopbarShell');

        if (!contentTopbar || !contentTopbarShell) {
            return;
        }

        let lastScrollY = window.scrollY;
        let downDistance = 0;
        let upDistance = 0;
        const floatOffset = 16;
        const hideThreshold = 56;
        const revealThreshold = 28;
        let frameId = 0;

        const resetDesktopTopbar = () => {
            contentTopbar.classList.remove('is-floating', 'is-hidden');
            contentTopbar.style.removeProperty('width');
            contentTopbar.style.removeProperty('left');
            contentTopbar.style.removeProperty('top');
            contentTopbarShell.style.removeProperty('--content-topbar-height');
            lastScrollY = window.scrollY;
            downDistance = 0;
            upDistance = 0;
        };

        const syncDesktopTopbar = () => {
            if (window.innerWidth <= mobileBreakpoint) {
                resetDesktopTopbar();
                return;
            }

            const shellRect = contentTopbarShell.getBoundingClientRect();
            const topbarHeight = contentTopbar.offsetHeight;
            const currentScrollY = window.scrollY;
            const delta = currentScrollY - lastScrollY;
            const shouldFloat = shellRect.top <= floatOffset;

            contentTopbarShell.style.setProperty('--content-topbar-height', `${topbarHeight}px`);

            if (!shouldFloat) {
                contentTopbar.classList.remove('is-floating', 'is-hidden');
                contentTopbar.style.removeProperty('width');
                contentTopbar.style.removeProperty('left');
                contentTopbar.style.removeProperty('top');
                downDistance = 0;
                upDistance = 0;
                lastScrollY = currentScrollY;
                return;
            }

            contentTopbar.classList.add('is-floating');
            contentTopbar.style.width = `${shellRect.width}px`;
            contentTopbar.style.left = `${shellRect.left}px`;
            contentTopbar.style.top = `${floatOffset}px`;

            if (currentScrollY <= 40) {
                contentTopbar.classList.remove('is-hidden');
                downDistance = 0;
                upDistance = 0;
            } else if (delta > 0) {
                downDistance += delta;
                upDistance = 0;

                if (downDistance >= hideThreshold) {
                    contentTopbar.classList.add('is-hidden');
                    downDistance = 0;
                }
            } else if (delta < 0) {
                upDistance += Math.abs(delta);
                downDistance = 0;

                if (upDistance >= revealThreshold) {
                    contentTopbar.classList.remove('is-hidden');
                    upDistance = 0;
                }
            }

            lastScrollY = currentScrollY;
        };

        const scheduleDesktopTopbarSync = () => {
            if (frameId !== 0) {
                return;
            }

            frameId = window.requestAnimationFrame(() => {
                frameId = 0;
                syncDesktopTopbar();
            });
        };

        window.addEventListener('scroll', scheduleDesktopTopbarSync, { passive: true });
        window.addEventListener('resize', syncDesktopTopbar);
        syncDesktopTopbar();
    }

    function initMobileTopbar() {
        const mobileTopbar = document.querySelector('.mobile-topbar');
        if (!mobileTopbar) {
            return;
        }

        const mobileTopbarPanel = document.getElementById('mobileTopbarPanel');
        let lastScrollY = window.scrollY;
        let frameId = 0;

        const syncMobileTopbar = () => {
            if (window.innerWidth > mobileBreakpoint) {
                mobileTopbar.classList.remove('is-hidden');

                if (mobileTopbarPanel) {
                    mobileTopbarPanel.classList.remove('show');
                }

                lastScrollY = window.scrollY;
                return;
            }

            const currentScrollY = window.scrollY;

            if (currentScrollY <= 24 || currentScrollY < lastScrollY) {
                mobileTopbar.classList.remove('is-hidden');
            } else if (currentScrollY > lastScrollY) {
                mobileTopbar.classList.add('is-hidden');

                if (mobileTopbarPanel) {
                    mobileTopbarPanel.classList.remove('show');
                }
            }

            lastScrollY = currentScrollY;
        };

        const scheduleMobileTopbarSync = () => {
            if (frameId !== 0) {
                return;
            }

            frameId = window.requestAnimationFrame(() => {
                frameId = 0;
                syncMobileTopbar();
            });
        };

        window.addEventListener('scroll', scheduleMobileTopbarSync, { passive: true });
        window.addEventListener('resize', syncMobileTopbar);
        syncMobileTopbar();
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

    function resolveToastContainer() {
        let container = document.getElementById('toast-container');
        if (container) {
            return container;
        }

        container = document.createElement('div');
        container.id = 'toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);

        return container;
    }

    function dismissAppToast(toast) {
        if (!toast || toast.dataset.closing === '1') {
            return;
        }

        toast.dataset.closing = '1';
        toast.classList.remove('is-visible');

        window.setTimeout(() => {
            toast.remove();
        }, 220);
    }

    function showAppToast(level, message, titleOverride) {
        if (!message) {
            return;
        }

        const toastContainer = resolveToastContainer();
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

        toast.className = `app-toast app-toast--${level}`;
        icon.className = 'app-toast__icon';
        icon.innerHTML = `<i class="fas ${icons[level] || icons.info}" aria-hidden="true"></i>`;

        content.className = 'app-toast__content';
        title.className = 'app-toast__title';
        title.textContent = titleOverride || toastLabels[level] || toastLabels.info || 'Notification';
        messageNode.className = 'app-toast__message';
        messageNode.textContent = message;

        closeButton.type = 'button';
        closeButton.className = 'app-toast__close';
        closeButton.setAttribute('aria-label', closeLabel);
        closeButton.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
        closeButton.addEventListener('click', () => dismissAppToast(toast));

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
            dismissAppToast(toast);
        }, 5000);
    }

    function fallbackFlashMessage(payload) {
        if (!payload || typeof payload !== 'object') {
            return '';
        }

        if (typeof payload.text === 'string' && payload.text.trim() !== '') {
            return payload.text;
        }

        if (typeof payload.title === 'string' && payload.title.trim() !== '') {
            return payload.title;
        }

        return '';
    }

    function handleFlashFeedback() {
        const welcomeMessage = flash.welcomeMessage || '';

        if (flash.successModal) {
            if (window.Swal) {
                window.Swal.fire(flash.successModal);
            } else {
                showAppToast('success', fallbackFlashMessage(flash.successModal), toastLabels.success);
            }
        } else if (flash.showWelcomeScreen && welcomeMessage) {
            if (window.Swal) {
                window.Swal.fire({
                    icon: 'success',
                    title: toastLabels.success || 'Thong bao',
                    text: welcomeMessage,
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                });
            } else {
                showAppToast('success', welcomeMessage, toastLabels.success);
            }
        } else if (flash.success) {
            showAppToast('success', flash.success, toastLabels.success);
        }

        if (flash.error) {
            showAppToast('error', flash.error, toastLabels.error);
        }

        if (flash.warning) {
            showAppToast('warning', flash.warning, toastLabels.warning);
        }

        if (flash.info) {
            showAppToast('info', flash.info, toastLabels.info);
        }
    }

    window.toggleTopUserPanel = toggleTopUserPanel;
    window.toggleMobileTopbarPanel = toggleMobileTopbarPanel;
    window.toggleSidebar = toggleSidebar;
    window.showAppToast = showAppToast;

    bindDismissHandlers();
    initScrollTopButton();
    initDesktopTopbar();
    initMobileTopbar();
    initAutoDismissAlerts();
    handleFlashFeedback();
})();
