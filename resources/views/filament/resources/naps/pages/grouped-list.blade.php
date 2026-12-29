<div class="network-group-list">
    @forelse ($lcps as $lcp)
        <section class="network-group" x-data="{ open: false }">
            <button type="button" class="network-group-bar" @click="open = ! open" :aria-expanded="open.toString()">
                <span class="network-group-bar__details">
                    <span class="network-group-bar__name">{{ $lcp->lcp_name }}</span>
                    <span class="network-group-bar__location">{{ filled($lcp->address) ? $lcp->address : '—' }}{{ $lcp->olt?->olt_name ? ' · '.$lcp->olt->olt_name : '' }}</span>
                </span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="network-group-bar__chevron" x-bind:class="open ? 'is-open' : ''" />
            </button>
            <div x-show="open" x-cloak class="network-group-table-wrap">
                @livewire(\App\Livewire\NapLcpTable::class, ['lcpId' => $lcp->lcp_id], key('lcp-naps-'.$lcp->lcp_id))
            </div>
        </section>
    @empty
        <div class="network-group-empty">No LCPs yet.</div>
    @endforelse
</div>
