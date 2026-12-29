<div class="network-group-list">
    @forelse ($olts as $olt)
        <section class="network-group" x-data="{ open: false }">
            <button type="button" class="network-group-bar" @click="open = ! open" :aria-expanded="open.toString()">
                <span class="network-group-bar__details">
                    <span class="network-group-bar__name">{{ $olt->olt_name }}</span>
                    <span class="network-group-bar__location">{{ filled($olt->location) ? $olt->location : '—' }}</span>
                </span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="network-group-bar__chevron" x-bind:class="open ? 'is-open' : ''" />
            </button>
            <div x-show="open" x-cloak class="network-group-table-wrap">
                @livewire(\App\Livewire\LcpOltTable::class, ['oltId' => $olt->olt_id], key('olt-lcps-'.$olt->olt_id))
            </div>
        </section>
    @empty
        <div class="network-group-empty">No OLTs yet.</div>
    @endforelse
</div>
