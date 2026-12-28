(() => {
    if (window.__bucareliaModuleCrudBound) {
        return;
    }
    window.__bucareliaModuleCrudBound = true;

    const initModuleCrud = () => {
        if (window.__bucareliaModuleCrudInitialized) {
            return;
        }
        window.__bucareliaModuleCrudInitialized = true;

        /* ==================================================================
           1. Diálogos modales nativos (<dialog>) + animaciones de cierre y light dismiss
           ================================================================== */
        let supportsDisplayTransition;
        const canTransitionDisplay = () => {
            if (supportsDisplayTransition !== undefined) {
                return supportsDisplayTransition;
            }
            if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
                supportsDisplayTransition = false;
                return false;
            }
            const probe = document.createElement('div');
            probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
            document.body.appendChild(probe);
            getComputedStyle(probe).display;
            probe.style.display = 'none';
            supportsDisplayTransition = getComputedStyle(probe).display === 'block';
            probe.remove();
            return supportsDisplayTransition;
        };

        const supportsTopLayerExit = () =>
            Boolean(window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay());

        const closeDialogSmoothly = async (dialog) => {
            if (!dialog || !dialog.open) {
                return;
            }
            if (!supportsTopLayerExit()) {
                dialog.setAttribute('data-closing', '');
                const animations = dialog.getAnimations({ subtree: true });
                if (animations.length > 0) {
                    await Promise.race([
                        Promise.allSettled(animations.map((a) => a.finished)),
                        new Promise((resolve) => setTimeout(resolve, 260)),
                    ]);
                }
                if (!dialog.hasAttribute('data-closing')) {
                    return;
                }
                dialog.removeAttribute('data-closing');
            }
            dialog.close();
        };

        const openModalDialog = (dialog) => {
            if (!dialog) {
                return;
            }
            dialog.removeAttribute('data-closing');
            if (!dialog.open) {
                dialog.showModal();
            }
        };

        const outsideDialog = (event, dialog) => {
            const rect = dialog.getBoundingClientRect();
            return (
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom
            );
        };

        const supportsClosedBy = 'closedBy' in HTMLDialogElement.prototype;
        const supportsCommands = 'commandForElement' in HTMLButtonElement.prototype;

        document.querySelectorAll('dialog.corp-dialog').forEach((dialog) => {
            dialog.addEventListener('cancel', (event) => {
                event.preventDefault();
                closeDialogSmoothly(dialog);
            });

            dialog.addEventListener('close', () => {
                dialog.returnValue = '';
            });

            if (!supportsClosedBy && dialog.getAttribute('closedby') === 'any') {
                let pressedOutside = false;
                dialog.addEventListener('pointerdown', (event) => {
                    pressedOutside = outsideDialog(event, dialog);
                });
                dialog.addEventListener('pointerup', (event) => {
                    if (pressedOutside && outsideDialog(event, dialog)) {
                        closeDialogSmoothly(dialog);
                    }
                    pressedOutside = false;
                });
            }

            if (dialog.hasAttribute('data-auto-open')) {
                openModalDialog(dialog);
            }
        });

        // Fallback cuando el navegador no soporta Invoker Commands (command / commandfor)
        if (!supportsCommands) {
            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[commandfor]');
                if (!trigger) {
                    return;
                }
                const target = document.getElementById(trigger.getAttribute('commandfor'));
                if (!target) {
                    return;
                }
                const cmd = trigger.getAttribute('command');
                if (cmd === 'show-modal') {
                    openModalDialog(target);
                } else if (cmd === 'close' || cmd === 'request-close') {
                    closeDialogSmoothly(target);
                }
            });
        }

        document.addEventListener('click', (event) => {
            const openTrigger = event.target.closest('[data-open-dialog]');
            if (openTrigger && !openTrigger.hasAttribute('commandfor')) {
                openModalDialog(document.getElementById(openTrigger.dataset.openDialog));
                return;
            }

            const closeTrigger = event.target.closest('[data-close-dialog]');
            if (closeTrigger && !closeTrigger.hasAttribute('commandfor')) {
                const dialog = closeTrigger.closest('dialog');
                closeDialogSmoothly(dialog);
            }
        });

        /* ==================================================================
           2. Sincronización accesible :user-invalid + aria-invalid + live region
           ================================================================== */
        const announcer = document.createElement('div');
        announcer.setAttribute('aria-live', 'polite');
        announcer.classList.add('visually-hidden');
        document.body.append(announcer);

        let announceTimer;
        let announcedField;
        const flagged = new WeakSet();
        const announced = new WeakSet();
        const fallbackState = new WeakMap();
        const supportsUserInvalid = window.CSS?.supports?.('selector(:user-invalid)') ?? false;

        const linkError = (el, shown) => {
            const errorId = el.dataset.error;
            if (!errorId) {
                return;
            }
            const ids = (el.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((id) => id && id !== errorId);
            if (shown) {
                ids.push(errorId);
            }
            if (ids.length) {
                el.setAttribute('aria-describedby', ids.join(' '));
            } else {
                el.removeAttribute('aria-describedby');
            }
        };

        const announceError = (el) => {
            const error = document.getElementById(el.dataset.error);
            if (!error) {
                return;
            }
            const label = el.labels?.[0] ? `${el.labels[0].textContent.trim()}: ` : '';
            clearTimeout(announceTimer);
            announcer.textContent = '';
            announcedField = el;
            announceTimer = setTimeout(() => {
                announcer.textContent = `${label}${error.textContent.replace(/\s+/g, ' ').trim()}`;
            }, 450);
        };

        const syncAria = (el, announce = false) => {
            if (!el.matches?.('input, select, textarea')) {
                return;
            }
            const invalid = supportsUserInvalid
                ? el.matches(':user-invalid')
                : el.classList.contains('user-invalid-fallback');

            if (invalid) {
                if (announce && !announced.has(el)) {
                    announceError(el);
                    announced.add(el);
                }
                el.setAttribute('aria-invalid', 'true');
                linkError(el, true);
                flagged.add(el);
            } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
                el.setAttribute('aria-invalid', 'false');
                linkError(el, false);
                flagged.delete(el);
                announced.delete(el);
                if (announcedField === el) {
                    clearTimeout(announceTimer);
                    announcer.textContent = '';
                }
            }
        };

        document.querySelectorAll('.corp-dialog :is(input, select, textarea)').forEach((el) => {
            if (!el.hasAttribute('aria-invalid')) {
                el.setAttribute('aria-invalid', 'false');
            }
            syncAria(el);
        });

        const handleFallbackEvent = (event) => {
            if (supportsUserInvalid) {
                return;
            }
            const input = event.target;
            if (!input.checkValidity) {
                return;
            }
            if (event.type === 'invalid') {
                fallbackState.set(input, { touched: true, blurred: true });
                input.classList.toggle('user-invalid-fallback', !input.validity.valid);
                return;
            }
            const state = fallbackState.get(input) || { touched: false, blurred: false };
            if (event.type === 'blur') {
                state.blurred = true;
            } else {
                state.touched = true;
            }
            fallbackState.set(input, state);
            if (state.touched && state.blurred) {
                input.classList.toggle('user-invalid-fallback', !input.validity.valid);
            }
        };

        document.addEventListener(
            'blur',
            (event) => {
                handleFallbackEvent(event);
                syncAria(event.target, true);
            },
            true
        );

        document.addEventListener('input', (event) => {
            const target = event.target;
            if (target.setCustomValidity) {
                target.setCustomValidity('');
            }
            handleFallbackEvent(event);
            if (target.hasAttribute?.('aria-invalid')) {
                syncAria(target);
            }
        });

        document.addEventListener(
            'change',
            (event) => {
                handleFallbackEvent(event);
                syncAria(event.target, true);
            },
            true
        );

        document.addEventListener(
            'invalid',
            (event) => {
                announced.add(event.target);
                handleFallbackEvent(event);
                syncAria(event.target);
            },
            true
        );

        document.addEventListener(
            'reset',
            (event) => {
                const form = event.target;
                setTimeout(() => {
                    Array.from(form.elements || []).forEach((el) => {
                        fallbackState.delete(el);
                        el.classList?.remove('user-invalid-fallback');
                        el.setCustomValidity?.('');
                        syncAria(el);
                    });
                });
            },
            true
        );

        // Conmutador mostrar/ocultar contraseña en formularios del módulo
        document.addEventListener('click', (event) => {
            const toggleBtn = event.target.closest('.corp-password-toggle');
            if (!toggleBtn) {
                return;
            }
            const targetId = toggleBtn.getAttribute('aria-controls');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', String(reveal));
            toggleBtn.setAttribute('aria-label', reveal ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });

        // Validación de coincidencia de contraseñas + bloqueo anti doble envío
        document.querySelectorAll('form[data-module-form]').forEach((form) => {
            const passInput = form.querySelector('[data-password-main]');
            const confirmInput = form.querySelector('[data-password-confirm]');

            const syncPasswordConfirm = () => {
                if (!passInput || !confirmInput) {
                    return;
                }
                const mainVal = passInput.value;
                const confirmVal = confirmInput.value;
                const isOptional = passInput.dataset.optionalPassword === 'true';

                if (isOptional && mainVal === '' && confirmVal === '') {
                    confirmInput.setCustomValidity('');
                    return;
                }
                if (confirmVal !== mainVal) {
                    confirmInput.setCustomValidity('Las contraseñas no coinciden.');
                } else {
                    confirmInput.setCustomValidity('');
                }
            };

            if (passInput && confirmInput) {
                passInput.addEventListener('input', syncPasswordConfirm);
                confirmInput.addEventListener('input', syncPasswordConfirm);
            }

            form.addEventListener('submit', (event) => {
                syncPasswordConfirm();
                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();
                    const firstInvalid = form.querySelector(':invalid');
                    firstInvalid?.focus();
                    return;
                }
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            });
        });

        /* ==================================================================
           3. Tabla filtrable con paginación ligera y modales de edición/eliminación
           ================================================================== */
        document.querySelectorAll('[data-module-table]').forEach((moduleRoot) => {
            const searchInput = moduleRoot.querySelector('[data-table-search]');
            const clearSearchBtn = moduleRoot.querySelector('[data-table-clear-search]');
            const roleSelect = moduleRoot.querySelector('[data-table-filter="role"]');
            const groupSelect = moduleRoot.querySelector('[data-table-filter="group"]');
            const resetFiltersBtn = moduleRoot.querySelector('[data-table-reset]');
            const countLabel = moduleRoot.querySelector('[data-table-count]');
            const emptyState = moduleRoot.querySelector('[data-table-empty]');
            const emptyResetBtn = moduleRoot.querySelector('[data-table-empty-reset]');
            const paginationBar = moduleRoot.querySelector('[data-table-pagination]');
            const paginationInfo = moduleRoot.querySelector('[data-pagination-info]');
            const paginationControls = moduleRoot.querySelector('[data-pagination-controls]');
            const pageSize = Number(moduleRoot.dataset.pageSize || 12);

            const rows = Array.from(moduleRoot.querySelectorAll('tbody tr[data-row]'));
            let currentPage = 1;

            const normalize = (value) =>
                String(value || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .trim();

            const renderPagination = (totalFiltered, startIdx, endIdx) => {
                if (!paginationBar || !paginationControls || !paginationInfo) {
                    return;
                }
                const totalPages = Math.max(1, Math.ceil(totalFiltered / pageSize));
                if (totalFiltered <= pageSize) {
                    paginationBar.hidden = true;
                    return;
                }
                paginationBar.hidden = false;
                paginationInfo.textContent = `Mostrando ${startIdx + 1}–${endIdx} de ${totalFiltered} registros`;

                paginationControls.replaceChildren();

                const makePageButton = (label, page, disabled = false, active = false) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'module-page-btn';
                    btn.textContent = label;
                    btn.disabled = disabled;
                    if (active) {
                        btn.setAttribute('aria-current', 'page');
                    }
                    btn.addEventListener('click', () => {
                        currentPage = page;
                        applyFilters(false);
                    });
                    return btn;
                };

                paginationControls.appendChild(
                    makePageButton('Anterior', Math.max(1, currentPage - 1), currentPage <= 1)
                );

                for (let p = 1; p <= totalPages; p += 1) {
                    paginationControls.appendChild(makePageButton(String(p), p, false, p === currentPage));
                }

                paginationControls.appendChild(
                    makePageButton('Siguiente', Math.min(totalPages, currentPage + 1), currentPage >= totalPages)
                );
            };

            const applyFilters = (resetPage = true) => {
                if (resetPage) {
                    currentPage = 1;
                }

                const query = normalize(searchInput ? searchInput.value : '');
                const selectedRole = roleSelect ? roleSelect.value : '';
                const selectedGroup = groupSelect ? groupSelect.value : '';
                const hasActiveFilter = query !== '' || selectedRole !== '' || selectedGroup !== '';

                if (clearSearchBtn) {
                    clearSearchBtn.hidden = query === '';
                }
                if (resetFiltersBtn) {
                    resetFiltersBtn.hidden = !hasActiveFilter;
                }

                const matchingRows = rows.filter((row) => {
                    const rowSearch = normalize(row.dataset.search);
                    const rowRole = row.dataset.roleId || '';
                    const rowGroup = row.dataset.roleGroup || '';

                    const matchSearch = query === '' || rowSearch.includes(query);
                    const matchRole = selectedRole === '' || rowRole === selectedRole;
                    const matchGroup = selectedGroup === '' || rowGroup === selectedGroup;

                    return matchSearch && matchRole && matchGroup;
                });

                const totalMatches = matchingRows.length;
                const totalPages = Math.max(1, Math.ceil(totalMatches / pageSize));
                if (currentPage > totalPages) {
                    currentPage = totalPages;
                }

                const startIdx = (currentPage - 1) * pageSize;
                const endIdx = Math.min(startIdx + pageSize, totalMatches);
                const visibleSet = new Set(matchingRows.slice(startIdx, endIdx));

                rows.forEach((row) => {
                    row.hidden = !visibleSet.has(row);
                });

                if (countLabel) {
                    countLabel.textContent = `Mostrando ${visibleSet.size} de ${totalMatches}`;
                }

                if (emptyState) {
                    emptyState.hidden = totalMatches > 0;
                }

                renderPagination(totalMatches, startIdx, endIdx);
            };

            const resetAllFilters = () => {
                if (searchInput) {
                    searchInput.value = '';
                }
                if (roleSelect) {
                    roleSelect.value = '';
                }
                if (groupSelect) {
                    groupSelect.value = '';
                }
                applyFilters(true);
                searchInput?.focus();
            };

            searchInput?.addEventListener('input', () => applyFilters(true));
            roleSelect?.addEventListener('change', () => applyFilters(true));
            groupSelect?.addEventListener('change', () => applyFilters(true));
            clearSearchBtn?.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                    applyFilters(true);
                    searchInput.focus();
                }
            });
            resetFiltersBtn?.addEventListener('click', resetAllFilters);
            emptyResetBtn?.addEventListener('click', resetAllFilters);

            applyFilters(true);
        });

        // Modales dinámicos de Editar y Eliminar colaborador
        const editDialog = document.getElementById('modal-editar-colaborador');
        const editForm = document.getElementById('form-editar-colaborador');
        const editName = document.getElementById('edit-name');
        const editCedula = document.getElementById('edit-cedula');
        const editEmail = document.getElementById('edit-email');
        const editRole = document.getElementById('edit-role-id');
        const editPassword = document.getElementById('edit-password');
        const editPasswordConfirm = document.getElementById('edit-password-confirmation');
        const editSignatureInput = document.getElementById('edit-firma');
        const editSignaturePreview = document.getElementById('edit-signature-preview');
        const editSignatureEmpty = document.getElementById('edit-signature-empty');

        editSignatureInput?.addEventListener('change', () => {
            const file = editSignatureInput.files?.[0];
            if (!file || !editSignaturePreview) return;

            const previewUrl = URL.createObjectURL(file);
            editSignaturePreview.src = previewUrl;
            editSignaturePreview.hidden = false;
            if (editSignatureEmpty) editSignatureEmpty.hidden = true;
        });

        document.addEventListener('click', (event) => {
            const editBtn = event.target.closest('[data-edit-user]');
            if (editBtn && editDialog && editForm) {
                const actionTemplate = editForm.dataset.actionTemplate || '';
                const userId = editBtn.dataset.userId || '';
                editForm.action = actionTemplate.replace('__ID__', userId);
                if (editName) editName.value = editBtn.dataset.userName || '';
                if (editCedula) editCedula.value = editBtn.dataset.userCedula || '';
                if (editEmail) editEmail.value = editBtn.dataset.userEmail || '';
                if (editRole) editRole.value = editBtn.dataset.userRoleId || '';
                if (editPassword) editPassword.value = '';
                if (editPasswordConfirm) editPasswordConfirm.value = '';
                if (editSignatureInput) editSignatureInput.value = '';
                if (editSignaturePreview) {
                    const signatureUrl = editBtn.dataset.userFirma || '';
                    editSignaturePreview.src = signatureUrl;
                    editSignaturePreview.hidden = !signatureUrl;
                }
                if (editSignatureEmpty) {
                    editSignatureEmpty.hidden = Boolean(editBtn.dataset.userFirma);
                }
                editForm.querySelectorAll('.corp-dialog-server-errors').forEach((el) => {
                    el.hidden = true;
                });
                openModalDialog(editDialog);
                editName?.focus();
                return;
            }

            const deleteBtn = event.target.closest('[data-delete-user]');
            if (deleteBtn) {
                const deleteDialog = document.getElementById('modal-eliminar-colaborador');
                const deleteForm = document.getElementById('form-eliminar-colaborador');
                const targetName = document.getElementById('delete-user-name');
                const targetEmail = document.getElementById('delete-user-email');

                if (deleteDialog && deleteForm) {
                    const actionTemplate = deleteForm.dataset.actionTemplate || '';
                    deleteForm.action = actionTemplate.replace('__ID__', deleteBtn.dataset.userId || '');
                    if (targetName) targetName.textContent = deleteBtn.dataset.userName || '';
                    if (targetEmail) targetEmail.textContent = deleteBtn.dataset.userEmail || '';
                    openModalDialog(deleteDialog);
                }
            }
        });

        /* ==================================================================
           4. Pestañas accesibles con selection-follows-focus, until-found y scroll cues
           ================================================================== */
        document.querySelectorAll('[data-module-tabs]').forEach((tabsRoot) => {
            const tablist = tabsRoot.querySelector('.module-tablist');
            const tabs = Array.from(tabsRoot.querySelectorAll('.module-tab'));
            const panelsRoot = tabsRoot.querySelector('.module-tabpanels');
            const panels = Array.from(tabsRoot.querySelectorAll('[role="tabpanel"]'));

            if (!tablist || tabs.length === 0 || panels.length === 0) {
                return;
            }

            const panelForTab = (tab) =>
                panels.find((p) => p.getAttribute('aria-labelledby') === tab.id) || null;

            const tabForPanel = (panel) =>
                tabs.find((t) => t.id === panel.getAttribute('aria-labelledby')) || null;

            const selectTab = (nextTab, moveFocus = false) => {
                if (!nextTab) {
                    return;
                }
                const targetPanel = panelForTab(nextTab);

                tabs.forEach((tab) => {
                    const isSelected = tab === nextTab;
                    tab.setAttribute('aria-selected', String(isSelected));
                    tab.toggleAttribute('focusgroupstart', isSelected);
                    if (!Object.hasOwn(HTMLElement.prototype, 'focusGroup')) {
                        tab.tabIndex = isSelected ? 0 : -1;
                    }
                });

                panels.forEach((panel) => {
                    const isActive = panel === targetPanel;
                    if (isActive) {
                        panel.removeAttribute('hidden');
                        panel.tabIndex = 0;
                    } else {
                        panel.setAttribute('hidden', 'until-found');
                        panel.removeAttribute('tabindex');
                    }
                });

                nextTab.scrollIntoView({
                    block: 'nearest',
                    inline: 'nearest',
                    container: 'nearest',
                });

                if (moveFocus) {
                    nextTab.focus();
                }
            };

            const initialSelected =
                tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0];
            selectTab(initialSelected, false);

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    selectTab(tab, false);
                });

                tab.addEventListener('focus', () => {
                    selectTab(tab, false);
                });
            });

            if (!Object.hasOwn(HTMLElement.prototype, 'focusGroup')) {
                tablist.setAttribute('role', 'tablist');
                tabs.forEach((tab) => tab.setAttribute('role', 'tab'));

                tablist.addEventListener('keydown', (event) => {
                    const currentIdx = tabs.indexOf(document.activeElement);
                    if (currentIdx < 0) {
                        return;
                    }
                    let nextIdx = -1;
                    if (event.key === 'ArrowRight') {
                        nextIdx = (currentIdx + 1) % tabs.length;
                    } else if (event.key === 'ArrowLeft') {
                        nextIdx = (currentIdx - 1 + tabs.length) % tabs.length;
                    } else if (event.key === 'Home') {
                        nextIdx = 0;
                    } else if (event.key === 'End') {
                        nextIdx = tabs.length - 1;
                    }
                    if (nextIdx >= 0) {
                        event.preventDefault();
                        selectTab(tabs[nextIdx], true);
                    }
                });
            }

            if (panelsRoot) {
                panelsRoot.addEventListener('beforematch', (event) => {
                    const matchedPanel = event.target.closest?.('[role="tabpanel"]');
                    const ownerTab = matchedPanel ? tabForPanel(matchedPanel) : null;
                    if (ownerTab) {
                        selectTab(ownerTab, false);
                    }
                });
            }

            if (!window.CSS?.supports?.('animation-timeline', 'scroll()') && 'IntersectionObserver' in window) {
                const startSentinel = document.createElement('span');
                const endSentinel = document.createElement('span');
                startSentinel.setAttribute('aria-hidden', 'true');
                endSentinel.setAttribute('aria-hidden', 'true');
                startSentinel.style.cssText = 'flex: 0 0 1px; min-inline-size: 1px; min-block-size: 1px; margin-inline-end: -0.25rem;';
                endSentinel.style.cssText = 'flex: 0 0 1px; min-inline-size: 1px; min-block-size: 1px; margin-inline-start: -0.25rem;';
                tablist.prepend(startSentinel);
                tablist.append(endSentinel);

                const observer = new IntersectionObserver(
                    (entries) => {
                        for (const entry of entries) {
                            tablist.classList.toggle(
                                entry.target === startSentinel ? 'more-start' : 'more-end',
                                !entry.isIntersecting
                            );
                        }
                    },
                    { root: tablist, threshold: 0.99 }
                );
                observer.observe(startSentinel);
                observer.observe(endSentinel);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModuleCrud, { once: true });
    } else {
        initModuleCrud();
    }
})();
