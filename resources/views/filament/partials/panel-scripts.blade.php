@include('components.sidebar-resizer')
@include('components.numeric-input-guard')

<script>
    (() => {
        const root = document.documentElement;
        const subscriberApplicationCountUrl = @json(route('subscriber-applications.count'));
        let themeTransitionTimeout;
        let wasDarkMode = root.classList.contains('dark');

        const refreshSubscriberApplicationBadge = async () => {
            if (document.hidden) return;

            const link = [...document.querySelectorAll('.fi-sidebar-item-btn')].find((item) =>
                item.querySelector('.fi-sidebar-item-label')?.textContent.trim() === 'Subscriber Applications',
            );

            if (!link) return;

            try {
                const response = await fetch(subscriberApplicationCountUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) return;

                const { count } = await response.json();
                const countValue = Number(count);
                let badgeContainer = link.querySelector('.fi-sidebar-item-badge-ctn');

                if (!Number.isFinite(countValue) || countValue < 1) {
                    badgeContainer?.remove();

                    return;
                }

                if (!badgeContainer) {
                    badgeContainer = document.createElement('span');
                    badgeContainer.className = 'fi-sidebar-item-badge-ctn';
                    badgeContainer.innerHTML = '<span class="fi-badge fi-size-sm subscriber-applications-live-badge"><span class="fi-badge-label-ctn"><span class="fi-badge-label"></span></span></span>';
                    link.append(badgeContainer);
                }

                const badgeLabel = badgeContainer.querySelector('.fi-badge-label');
                if (badgeLabel) badgeLabel.textContent = String(countValue);
            } catch (error) {
                // Keep the last displayed count if the polling request fails.
            }
        };

        refreshSubscriberApplicationBadge();
        window.setInterval(refreshSubscriberApplicationBadge, 5000);

        const persistThemePreference = () => {
            const theme = root.classList.contains('dark') ? 'dark' : 'light';

            ['nap-monitoring-theme', 'filament:theme:mode', 'nap-theme'].forEach((key) => {
                try {
                    localStorage.setItem(key, theme);
                } catch (error) {
                    // The active theme remains in place if browser storage is unavailable.
                }
            });
        };

        persistThemePreference();

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;

            const detailsAction = event.target.closest('.fi-no-notification-actions button, .fi-no-notification-actions a');

            if (detailsAction?.textContent.trim() !== 'View details') return;

            const notification = detailsAction.closest('.fi-no-notification');
            const title = notification?.querySelector('.fi-no-notification-title')?.textContent.trim();
            const body = notification?.querySelector('.fi-no-notification-body')?.textContent.trim();

            if (!body) return;

            event.preventDefault();
            event.stopImmediatePropagation();
            window.alert([title, body].filter(Boolean).join('\n\n'));
        }, true);

        const startThemeTransition = () => {
            root.classList.add('fi-theme-transition');
            window.clearTimeout(themeTransitionTimeout);
            themeTransitionTimeout = window.setTimeout(() => {
                root.classList.remove('fi-theme-transition');
            }, 140);
        };

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;

            const themeButton = event.target.closest('.fi-theme-switcher-btn');

            if (themeButton && themeButton.getAttribute('aria-checked') !== 'true') {
                startThemeTransition();
            }
        }, true);

        new MutationObserver(() => {
            const isDarkMode = root.classList.contains('dark');

            if (isDarkMode === wasDarkMode) return;

            wasDarkMode = isDarkMode;
            persistThemePreference();
            startThemeTransition();
        }).observe(root, { attributes: true, attributeFilter: ['class'] });

        const updateTopbar = (event = null) => {
            const scrollTop = Math.max(
                window.scrollY || 0,
                document.scrollingElement?.scrollTop || 0,
                event?.target instanceof Element ? event.target.scrollTop : 0,
            );

            document.documentElement.classList.toggle('fi-scrolled', scrollTop > 12);
        };

        const initialize = () => {
            updateTopbar();
        };

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.getElementById('two-factor-modal')?.classList.remove('is-open');
        });

        window.addEventListener('scroll', updateTopbar, { passive: true });
        document.addEventListener('scroll', updateTopbar, { passive: true, capture: true });
        document.addEventListener('livewire:navigated', initialize);

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initialize, { once: true });
        } else {
            initialize();
        }
    })();
</script>
@include('components.session-timeout-warning')
