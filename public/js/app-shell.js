(() => {
    if (window.__bucareliaAppShellBound) {
        return;
    }
    window.__bucareliaAppShellBound = true;

    const initAppShell = () => {
        if (window.__bucareliaAppShellInitialized) {
            return;
        }
        window.__bucareliaAppShellInitialized = true;
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const mobileOpenBtn = document.getElementById('mobile-drawer-open');
    const mobileCloseBtn = document.getElementById('mobile-drawer-close');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    const topbar = document.querySelector('.app-topbar');
    const desktopMq = window.matchMedia('(min-width: 992px)');

    if (sidebar) {
        document.body.classList.add('has-app-sidebar');
    }
    if (topbar || sidebar) {
        document.body.classList.add('has-app-shell');
    }

    /* ======================================================================
       1. Colapsar / expandir barra lateral en escritorio
       ====================================================================== */
    const setCollapsedState = (collapsed) => {
        if (collapsed) {
            document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
        } else {
            document.documentElement.removeAttribute('data-sidebar-collapsed');
        }
        if (collapseBtn) {
            collapseBtn.setAttribute('aria-expanded', String(!collapsed));
            collapseBtn.setAttribute(
                'aria-label',
                collapsed ? 'Expandir menú lateral' : 'Colapsar menú lateral'
            );
        }
        try {
            localStorage.setItem('bucarelia_sidebar_collapsed', String(collapsed));
        } catch (e) {}
    };

    if (collapseBtn) {
        const initiallyCollapsed =
            document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
        collapseBtn.setAttribute('aria-expanded', String(!initiallyCollapsed));

        collapseBtn.addEventListener('click', () => {
            const isCollapsed =
                document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
            setCollapsedState(!isCollapsed);
        });
    }

    /* ======================================================================
       2. Acordeones accesibles del menú lateral
       ====================================================================== */
    const groupTriggers = document.querySelectorAll('.sidebar-group-trigger');

    groupTriggers.forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (
                desktopMq.matches &&
                document.documentElement.getAttribute('data-sidebar-collapsed') === 'true'
            ) {
                setCollapsedState(false);
            }

            const panelId = trigger.getAttribute('aria-controls');
            const panel = panelId ? document.getElementById(panelId) : null;
            if (!panel) {
                return;
            }

            const isExpanded = trigger.getAttribute('aria-expanded') === 'true';

            groupTriggers.forEach((otherTrigger) => {
                if (otherTrigger !== trigger) {
                    const otherPanelId = otherTrigger.getAttribute('aria-controls');
                    const otherPanel = otherPanelId
                        ? document.getElementById(otherPanelId)
                        : null;
                    otherTrigger.setAttribute('aria-expanded', 'false');
                    if (otherPanel) {
                        otherPanel.hidden = true;
                    }
                }
            });

            trigger.setAttribute('aria-expanded', String(!isExpanded));
            panel.hidden = isExpanded;
        });
    });

    /* ======================================================================
       3. Drawer móvil (< 992px) con manejo de inert, Escape y foco
       ====================================================================== */
    const setSiblingsInert = (isInert) => {
        if (topbar) {
            topbar.inert = isInert;
        }
        document.querySelectorAll('.app-footer').forEach((el) => {
            el.inert = isInert;
        });
        if (sidebar && sidebar.parentElement) {
            Array.from(sidebar.parentElement.children).forEach((sibling) => {
                if (sibling !== sidebar && sibling !== backdrop) {
                    sibling.inert = isInert;
                }
            });
        }
    };

    const openDrawer = () => {
        if (!sidebar || desktopMq.matches) {
            return;
        }
        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');
        sidebar.classList.add('is-drawer-open');
        if (backdrop) {
            backdrop.hidden = false;
        }
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'true');
        }
        setSiblingsInert(true);
        if (mobileCloseBtn) {
            mobileCloseBtn.focus({ preventScroll: true });
        }
    };

    const closeDrawer = (restoreFocus = true) => {
        if (!sidebar) {
            return;
        }
        sidebar.classList.remove('is-drawer-open');
        sidebar.removeAttribute('aria-modal');
        if (desktopMq.matches) {
            sidebar.removeAttribute('role');
        }
        if (backdrop) {
            backdrop.hidden = true;
        }
        if (mobileOpenBtn) {
            mobileOpenBtn.setAttribute('aria-expanded', 'false');
        }
        setSiblingsInert(false);
        if (restoreFocus && mobileOpenBtn && !desktopMq.matches) {
            mobileOpenBtn.focus({ preventScroll: true });
        }
    };

    if (mobileOpenBtn) {
        mobileOpenBtn.addEventListener('click', openDrawer);
    }
    if (mobileCloseBtn) {
        mobileCloseBtn.addEventListener('click', () => closeDrawer(true));
    }
    if (backdrop) {
        backdrop.addEventListener('click', () => closeDrawer(true));
    }

    document.addEventListener('keydown', (event) => {
        if (
            event.key === 'Escape' &&
            sidebar &&
            sidebar.classList.contains('is-drawer-open')
        ) {
            closeDrawer(true);
        }
    });

    const syncResponsiveSidebarRole = () => {
        if (!sidebar) {
            return;
        }
        if (desktopMq.matches) {
            closeDrawer(false);
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
        } else if (!sidebar.classList.contains('is-drawer-open')) {
            sidebar.setAttribute('role', 'dialog');
        }
    };

    syncResponsiveSidebarRole();
    desktopMq.addEventListener('change', syncResponsiveSidebarRole);

    /* ======================================================================
       4. Menú popover de usuario en Appbar + fallback Anchor Positioning & Focusgroup
       ====================================================================== */
    const userTrigger = document.getElementById('user-menu-trigger');
    const userPopover = document.getElementById('user-menu-popover');

    if (userTrigger && userPopover) {
        const positionPopoverFallback = () => {
            if (CSS.supports('position-area', 'block-end')) {
                return;
            }
            const rect = userTrigger.getBoundingClientRect();
            const popRect = userPopover.getBoundingClientRect();
            const top = Math.min(
                rect.bottom + 8,
                window.innerHeight - popRect.height - 12
            );
            const left = Math.max(
                12,
                Math.min(rect.right - popRect.width, window.innerWidth - popRect.width - 12)
            );
            userPopover.style.top = `${Math.max(12, top)}px`;
            userPopover.style.left = `${left}px`;
        };

        const supportsNativePopover = Object.hasOwn(HTMLElement.prototype, 'popover');

        if (supportsNativePopover) {
            userPopover.addEventListener('toggle', (event) => {
                const isOpen = event.newState === 'open';
                userTrigger.setAttribute('aria-expanded', String(isOpen));
                if (isOpen) {
                    positionPopoverFallback();
                }
            });
        } else {
            // Fallback limpio cuando el navegador no soporta Popover API
            userTrigger.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = !userPopover.classList.contains(':popover-open');
                userPopover.classList.toggle(':popover-open', willOpen);
                userTrigger.setAttribute('aria-expanded', String(willOpen));
                if (willOpen) {
                    positionPopoverFallback();
                }
            });

            document.addEventListener('click', (event) => {
                if (!userPopover.contains(event.target) && event.target !== userTrigger) {
                    userPopover.classList.remove(':popover-open');
                    userTrigger.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Fallback de teclado para focusgroup="menu nomemory" (Firefox / Safari)
        if (!('focusGroup' in HTMLElement.prototype)) {
            const menuGroup = userPopover.querySelector('[focusgroup~="menu"]');
            if (menuGroup) {
                menuGroup.setAttribute('role', 'menu');
                menuGroup.querySelectorAll('a, button').forEach((item) => {
                    item.setAttribute('role', 'menuitem');
                });

                menuGroup.addEventListener('keydown', (event) => {
                    if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                        return;
                    }
                    const items = [...menuGroup.querySelectorAll('a, button')].filter(
                        (item) => !item.disabled
                    );
                    if (!items.length) {
                        return;
                    }
                    const current = items.indexOf(document.activeElement);
                    const next =
                        event.key === 'Home'
                            ? 0
                            : event.key === 'End'
                              ? items.length - 1
                              : current < 0
                                ? 0
                                : (current + (event.key === 'ArrowUp' ? -1 : 1) + items.length) %
                                  items.length;
                    event.preventDefault();
                    items[next].focus({ preventScroll: true });
                });
            }
        }

        userTrigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (supportsNativePopover && !userPopover.matches(':popover-open')) {
                    try {
                        userPopover.showPopover({ source: userTrigger });
                    } catch {
                        userPopover.showPopover();
                    }
                }
                const firstItem = userPopover.querySelector('a, button');
                if (firstItem) {
                    firstItem.focus({ preventScroll: true });
                }
            }
        });
    }

    /* ======================================================================
       5. Cierre de toasts en barra superior
       ====================================================================== */
    document.querySelectorAll('.topbar-toast-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const toast = btn.closest('.topbar-toast');
            if (toast) {
                toast.remove();
            }
        });
    });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAppShell, { once: true });
    } else {
        initAppShell();
    }
})();
