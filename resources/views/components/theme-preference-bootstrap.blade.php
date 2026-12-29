<script>
    (() => {
        const storageKeys = ['nap-monitoring-theme', 'filament:theme:mode', 'nap-theme'];
        const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
        const applyTheme = (theme) => {
            const isDark = theme === 'dark' || (theme === 'system' && systemTheme.matches);
            document.documentElement.classList.toggle('dark', isDark);
        };
        const readTheme = () => {
            for (const key of storageKeys) {
                try {
                    const theme = localStorage.getItem(key);

                    if (theme === 'dark' || theme === 'light' || theme === 'system') {
                        return theme;
                    }
                } catch (error) {
                    return 'system';
                }
            }

            return 'system';
        };
        const saveTheme = (theme) => {
            if (theme !== 'dark' && theme !== 'light' && theme !== 'system') {
                return;
            }

            storageKeys.forEach((key) => {
                try {
                    localStorage.setItem(key, theme);
                } catch (error) {
                    // Keep the selected theme active for this page if storage is unavailable.
                }
            });
            applyTheme(theme);
        };

        window.NapThemePreference = { readTheme, saveTheme, applyTheme };

        const savedTheme = readTheme();
        applyTheme(savedTheme);
        systemTheme.addEventListener('change', () => {
            if (readTheme() === 'system') applyTheme('system');
        });
    })();
</script>
