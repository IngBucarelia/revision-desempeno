/**
 * Manejador unificado de filtros del servidor para módulos CRUD
 * Palmas Oleaginosas Bucarelia S.A.S.
 * 
 * Este script maneja el envío automático de formularios de filtro
 * al servidor cuando el usuario interactúa con los campos.
 */

(() => {
    'use strict';

    // Evitar múltiples inicializaciones
    if (window.__bucareliaServerFiltersBound) {
        return;
    }
    window.__bucareliaServerFiltersBound = true;

    const initServerFilters = () => {
        if (window.__bucareliaServerFiltersInitialized) {
            return;
        }
        window.__bucareliaServerFiltersInitialized = true;

        console.log('🔍 Inicializando filtros del servidor...');

        /* ==================================================================
           1. Fix básico de interactividad para campos
           ================================================================== */
        const fixElementInteractivity = (element) => {
            if (!element) return;
            
            // Remover atributos que bloqueen
            element.removeAttribute('readonly');
            element.removeAttribute('disabled');
            
            // Asegurar que sea enfocable
            if (element.tabIndex < 0) {
                element.tabIndex = 0;
            }
            
            // Asegurar estilo de cursor
            if (element.tagName === 'SELECT') {
                element.style.cursor = 'pointer';
            } else if (element.tagName === 'INPUT') {
                element.style.cursor = 'text';
            } else if (element.tagName === 'BUTTON') {
                element.style.cursor = 'pointer';
            }
            
            // Asegurar pointer-events
            element.style.pointerEvents = 'auto';
            element.style.userSelect = 'auto';
            
            // Fix específico para selectores
            if (element.tagName === 'SELECT' && element.classList.contains('module-filter-select')) {
                element.style.backgroundImage = `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23186543' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E")`;
                element.style.backgroundRepeat = 'no-repeat';
                element.style.backgroundPosition = 'right 0.75rem center';
                element.style.backgroundSize = '16px';
                element.style.paddingRight = '2.5rem';
                element.style.webkitAppearance = 'menulist';
                element.style.mozAppearance = 'menulist';
                element.style.appearance = 'menulist';
            }
            
            // Fix para inputs de búsqueda
            if (element.type === 'search') {
                element.style.webkitAppearance = 'none';
                element.style.appearance = 'none';
            }
        };

        /* ==================================================================
           2. Manejo principal de formularios con data-server-filters
           ================================================================== */
        const setupFormFilters = (form) => {
            const searchInput = form.querySelector('[data-filter-search]');
            const selectElements = form.querySelectorAll('[data-filter-select]');
            const clearBtn = form.querySelector('[data-filter-clear]');
            const resetLink = form.querySelector('.module-reset-link');

            let searchTimeout = null;
            const DEBOUNCE_DELAY = 450; // ms

            // Aplicar fixes de interactividad
            fixElementInteractivity(searchInput);
            selectElements.forEach(fixElementInteractivity);
            fixElementInteractivity(clearBtn);

            // Función para enviar el formulario
            const submitForm = () => {
                // Cancelar timeout pendiente
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                    searchTimeout = null;
                }

                // Enviar formulario
                console.log(`📤 Enviando filtros: ${form.getAttribute('action')}`);
                
                // Usar requestSubmit si está disponible (más moderno)
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            };

            // Manejar búsqueda con debouncing
            if (searchInput) {
                searchInput.addEventListener('input', (event) => {
                    const value = event.target.value.trim();

                    // Actualizar botón de limpiar
                    if (clearBtn) {
                        clearBtn.hidden = value === '';
                    }

                    // Cancelar timeout anterior
                    if (searchTimeout) {
                        clearTimeout(searchTimeout);
                    }

                    // Configurar nuevo timeout
                    searchTimeout = setTimeout(submitForm, DEBOUNCE_DELAY);
                });

                // Manejar tecla Enter
                searchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        submitForm();
                    }
                });

                // Configurar botón de limpiar inicialmente
                if (clearBtn) {
                    clearBtn.hidden = searchInput.value.trim() === '';
                }
            }

            // Manejar cambios en selectores
            selectElements.forEach((select) => {
                select.addEventListener('change', () => {
                    console.log(`🔘 Selector cambiado: ${select.name} = ${select.value}`);
                    
                    // Cancelar timeout de búsqueda si existe
                    if (searchTimeout) {
                        clearTimeout(searchTimeout);
                        searchTimeout = null;
                    }
                    
                    submitForm();
                });
                
                // Asegurar que el selector sea clickeable
                select.addEventListener('click', (event) => {
                    console.log(`🖱️ Selector clickeado: ${select.name}`);
                    event.stopPropagation(); // Evitar que otros manejadores interfieran
                });
            });

            // Manejar botón de limpiar búsqueda
            if (clearBtn) {
                clearBtn.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    
                    if (searchInput) {
                        searchInput.value = '';
                        searchInput.focus();
                        
                        // Cancelar timeout
                        if (searchTimeout) {
                            clearTimeout(searchTimeout);
                            searchTimeout = null;
                        }
                        
                        submitForm();
                    }
                });
            }

            // Manejar enlace de limpiar filtros
            if (resetLink) {
                resetLink.addEventListener('click', (event) => {
                    event.preventDefault();
                    
                    // Resetear búsqueda
                    if (searchInput) {
                        searchInput.value = '';
                    }

                    // Resetear selectores
                    selectElements.forEach((select) => {
                        select.value = '';
                    });

                    // Actualizar botón de limpiar
                    if (clearBtn) {
                        clearBtn.hidden = true;
                    }

                    // Cancelar timeout
                    if (searchTimeout) {
                        clearTimeout(searchTimeout);
                        searchTimeout = null;
                    }

                    // Enviar formulario
                    submitForm();
                });
            }
            
            console.log(`✅ Formulario configurado: ${form.getAttribute('action')}`);
        };

        /* ==================================================================
           3. Configurar todos los formularios de filtro
           ================================================================== */
        const setupAllFilters = () => {
            const filterForms = document.querySelectorAll('form[data-server-filters]');
            
            if (filterForms.length === 0) {
                console.log('⚠️ No se encontraron formularios con data-server-filters');
                return;
            }
            
            console.log(`📋 Encontrados ${filterForms.length} formularios de filtro`);
            
            filterForms.forEach(setupFormFilters);
        };

        /* ==================================================================
           4. Manejo de tabs
           ================================================================== */
        const setupTabs = () => {
            // Fix para botones que cambian de tab
            document.addEventListener('click', (event) => {
                const tabButton = event.target.closest('[data-tab-target]');
                if (tabButton && tabButton.dataset.tabTarget) {
                    event.preventDefault();
                    const targetTab = document.getElementById(tabButton.dataset.tabTarget);
                    if (targetTab) {
                        targetTab.click();
                    }
                }
            });
            
            // Asegurar que los tabs sean clickeables
            document.querySelectorAll('.module-tab').forEach(tab => {
                fixElementInteractivity(tab);
                tab.style.cursor = 'pointer';
            });
        };

        /* ==================================================================
           5. Inicialización completa
           ================================================================== */
        const initComplete = () => {
            // Aplicar fixes iniciales
            setupAllFilters();
            setupTabs();
            
            // Aplicar fixes también cuando el contenido cambie
            const observer = new MutationObserver((mutations) => {
                for (const mutation of mutations) {
                    if (mutation.type === 'childList') {
                        // Verificar si se agregaron nuevos formularios
                        mutation.addedNodes.forEach(node => {
                            if (node.nodeType === Node.ELEMENT_NODE) {
                                if (node.matches && node.matches('form[data-server-filters]')) {
                                    setupFormFilters(node);
                                }
                                if (node.querySelectorAll) {
                                    node.querySelectorAll('form[data-server-filters]').forEach(setupFormFilters);
                                }
                            }
                        });
                    }
                }
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
            
            console.log('✅ Sistema de filtros completamente inicializado');
        };

        // Inicializar
        initComplete();
    };

    // Cargar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initServerFilters, { once: true });
    } else {
        initServerFilters();
    }
})();