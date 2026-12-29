<script>
    (() => {
        const selector = 'input[type="number"], input[inputmode="numeric"], input[inputmode="decimal"], input[data-numeric-only]';
        const isDigitsOnly = (input) => input.type !== 'number' && input.inputMode !== 'decimal';

        const clean = (input) => {
            const digitsOnly = isDigitsOnly(input);
            const previous = input.value;
            let value = digitsOnly ? previous.replace(/\D/g, '') : previous.replace(/[^\d.-]/g, '');

            if (!digitsOnly) {
                const negative = value.startsWith('-');
                value = value.replace(/-/g, '');
                const decimalIndex = value.indexOf('.');
                if (decimalIndex !== -1) {
                    value = value.slice(0, decimalIndex + 1) + value.slice(decimalIndex + 1).replace(/\./g, '');
                }
                value = (negative ? '-' : '') + value;
            }

            if (value !== previous) input.value = value;
        };

        const isAllowedInsertion = (input, text) => {
            if (isDigitsOnly(input)) return /^\d*$/.test(text);
            return /^[\d.-]*$/.test(text) && !/[eE+]/.test(text);
        };

        document.addEventListener('beforeinput', (event) => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || !input.matches(selector) || event.isComposing) return;
            if (event.data !== null && event.inputType.startsWith('insert') && !isAllowedInsertion(input, event.data)) {
                event.preventDefault();
            }
        }, true);

        document.addEventListener('paste', (event) => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || !input.matches(selector) || input.type === 'number') return;
            const pasted = event.clipboardData?.getData('text');
            if (pasted === undefined || isAllowedInsertion(input, pasted)) return;

            event.preventDefault();
            const start = input.selectionStart ?? input.value.length;
            const end = input.selectionEnd ?? start;
            const inserted = isDigitsOnly(input) ? pasted.replace(/\D/g, '') : pasted.replace(/[^\d.-]/g, '');
            input.setRangeText(inserted, start, end, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }, true);

        document.addEventListener('input', (event) => {
            const input = event.target;
            if (input instanceof HTMLInputElement && input.matches(selector)) clean(input);
        }, true);
    })();
</script>
