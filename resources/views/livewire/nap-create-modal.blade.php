<div class="nap-create-modal-host">
    <x-filament::modal id="nap-create-modal" width="5xl" sticky-header sticky-footer>
        <x-slot name="heading">Add NAP</x-slot>
        <x-slot name="description">Select an active LCP, assign an available port, and enter the NAP details.</x-slot>

        <form wire:submit="save" class="nap-create-form">
            {{ $this->form }}

            <div class="nap-import-form__actions">
                <x-filament::button
                    type="button"
                    color="gray"
                    x-on:click="$dispatch('close-modal', { id: 'nap-create-modal' })"
                >
                    Cancel
                </x-filament::button>
                <x-filament::button
                    type="submit"
                    icon="heroicon-o-plus"
                    wire:loading.attr="disabled"
                    wire:target="save"
                >
                    <span wire:loading.remove wire:target="save">Add NAP</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </x-filament::button>
            </div>
        </form>
    </x-filament::modal>
</div>
