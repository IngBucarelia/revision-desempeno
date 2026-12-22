(() => {
    const syncProgressRings = () => {
        const rings = document.querySelectorAll('progress.progress-ring');
        if (!rings.length) {
            return;
        }

        const supportsTypedAttr =
            typeof CSS !== 'undefined' &&
            typeof CSS.supports === 'function' &&
            CSS.supports('width: attr(value type(<number>))');

        const prefersReduced =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        rings.forEach((progress) => {
            const target = Number(progress.dataset.targetValue ?? progress.getAttribute('value') ?? 0);

            if (!supportsTypedAttr) {
                const observer = new MutationObserver(() => {
                    const current = progress.getAttribute('value') ?? '0';
                    progress.style.setProperty('--value', current);
                });
                observer.observe(progress, {
                    attributes: true,
                    attributeFilter: ['value'],
                });
            }

            if (prefersReduced) {
                progress.style.setProperty('--value', String(target));
                return;
            }

            // Animación sutil desde 0 al valor real en el primer pintado
            progress.style.setProperty('--value', '0');
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    progress.style.setProperty('--value', String(target));
                });
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncProgressRings, { once: true });
    } else {
        syncProgressRings();
    }
})();
