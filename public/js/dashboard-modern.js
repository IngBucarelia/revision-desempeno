(() => {
    if (window.__bucareliaDashboardBound) {
        return;
    }
    window.__bucareliaDashboardBound = true;

    const initDashboard = () => {
        if (window.__bucareliaDashboardInitialized) {
            return;
        }
        window.__bucareliaDashboardInitialized = true;
    const searchInput = document.getElementById('dashboard-search');
    const clearBtn = document.getElementById('dashboard-search-clear');
    const resetBtn = document.getElementById('dashboard-reset-search');
    const quickCards = Array.from(document.querySelectorAll('[data-quick-card]'));
    const moduleCards = Array.from(document.querySelectorAll('[data-module-card]'));
    const quickSection = document.getElementById('quick-access-section');
    const modulesCountLabel = document.getElementById('modules-count-label');
    const emptyState = document.getElementById('dashboard-empty-state');

    if (!searchInput) {
        return;
    }

    const normalize = (value) =>
        value
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();

    const applyFilter = () => {
        const query = normalize(searchInput.value);

        if (clearBtn) {
            clearBtn.hidden = query.length === 0;
        }

        let visibleQuick = 0;
        quickCards.forEach((card) => {
            const haystack = normalize(
                `${card.dataset.searchTerms || ''} ${card.textContent || ''}`
            );
            const matches = query === '' || haystack.includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleQuick += 1;
            }
        });

        if (quickSection) {
            quickSection.hidden = quickCards.length === 0 || (query !== '' && visibleQuick === 0);
        }

        let visibleModules = 0;
        moduleCards.forEach((card) => {
            const haystack = normalize(
                `${card.dataset.searchTerms || ''} ${card.textContent || ''}`
            );
            const matches = query === '' || haystack.includes(query);
            card.hidden = !matches;
            if (matches) {
                visibleModules += 1;
            }
        });

        if (modulesCountLabel) {
            modulesCountLabel.textContent =
                visibleModules === 1
                    ? '1 módulo disponible'
                    : `${visibleModules} módulos disponibles`;
        }

        if (emptyState) {
            emptyState.hidden = visibleQuick + visibleModules > 0;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    applyFilter();

    const resetSearch = () => {
        searchInput.value = '';
        applyFilter();
        searchInput.focus();
    };

    if (clearBtn) {
        clearBtn.addEventListener('click', resetSearch);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', resetSearch);
    }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboard, { once: true });
    } else {
        initDashboard();
    }
})();
