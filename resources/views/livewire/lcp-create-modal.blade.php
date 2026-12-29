<div class="lcp-create-modal-host">
    <x-filament::modal id="lcp-create-modal" width="5xl" sticky-header sticky-footer>
        <x-slot name="heading">Add LCP</x-slot>
        <x-slot name="description">Select the parent OLT, assign a frame, slot, and port, then enter the LCP details.</x-slot>

        <form wire:submit="save" class="lcp-create-form">
            {{ $this->form }}

            <div class="nap-import-form__actions">
                <x-filament::button
                    type="button"
                    color="gray"
                    x-on:click="$dispatch('close-modal', { id: 'lcp-create-modal' })"
                >
                    Cancel
                </x-filament::button>
                <x-filament::button
                    type="submit"
                    icon="heroicon-o-plus"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">Add LCP</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </x-filament::button>
            </div>
        </form>
    </x-filament::modal>
</div>
