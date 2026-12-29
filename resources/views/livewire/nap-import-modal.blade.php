<div class="nap-import-launcher">
    <x-filament::modal id="nap-import-modal" width="2xl" sticky-header sticky-footer>
        <x-slot name="heading">Import NAPs</x-slot>
        <x-slot name="description">
            Upload the NAP template as .xlsx or .csv. Required: lcp_name, nap_number, nap_name, and lcp_port. Add olt_name if LCP names repeat. Existing files with lcp_id are also supported.
        </x-slot>

        <form wire:submit="import" class="nap-import-form">
            <label for="nap-import-file" class="nap-import-form__label">Excel or CSV file</label>
            <input
                id="nap-import-file"
                type="file"
                accept=".xlsx,.csv"
                wire:model="file"
                class="nap-import-form__input"
            >
            @error('file')
                <p class="nap-import-form__error">{{ $message }}</p>
            @enderror
            <p class="nap-import-form__help">Maximum file size: 5 MB. Blank status values default to ACTIVE.</p>

            <div class="nap-import-form__actions">
                <x-filament::button
                    type="button"
                    color="gray"
                    x-on:click="$dispatch('close-modal', { id: 'nap-import-modal' })"
                >
                    Cancel
                </x-filament::button>
                <x-filament::button
                    type="submit"
                    icon="heroicon-o-arrow-up-tray"
                    wire:loading.attr="disabled"
                    wire:target="import,file"
                >
                    <span wire:loading.remove wire:target="import">Import NAPs</span>
                    <span wire:loading wire:target="import">Importing…</span>
                </x-filament::button>
            </div>
        </form>
    </x-filament::modal>
</div>
