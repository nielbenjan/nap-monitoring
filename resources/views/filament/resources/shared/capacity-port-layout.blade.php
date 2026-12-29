@include('filament.resources.shared.capacity-port-layout-styles')

<div class="capacity-port-layout">
    <div class="capacity-port-layout__summary">
        <section class="capacity-port-layout__summary-card" aria-label="{{ $entityType }} details">
            <p class="capacity-port-layout__label">{{ $entityType }}</p>
            <p class="capacity-port-layout__value">{{ $entityName }}</p>
        </section>
        <section class="capacity-port-layout__summary-card" aria-label="Connection details">
            <p class="capacity-port-layout__label">Connected to</p>
            <p class="capacity-port-layout__value">{{ $connectionLabel }}</p>
        </section>
        <section class="capacity-port-layout__summary-card" aria-label="Port capacity">
            <p class="capacity-port-layout__label">{{ $capacityLabel }}</p>
            <p class="capacity-port-layout__value">{{ $usedCount }} of {{ $capacityCount }} {{ $entityType === 'NAP' ? 'assigned' : 'used' }}</p>
            @php
                $usagePercent = $capacityCount > 0
                    ? min(100, (int) round(($usedCount / $capacityCount) * 100))
                    : 0;
            @endphp
            <div class="capacity-port-layout__meter" role="progressbar" aria-label="Port usage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $usagePercent }}">
                <div class="capacity-port-layout__meter-fill" style="width: {{ $usagePercent }}%"></div>
            </div>
        </section>
    </div>

    <div class="capacity-port-layout__legend" aria-label="Port status legend">
        <span class="capacity-port-layout__legend-item"><span class="capacity-port-layout__swatch {{ $entityType === 'NAP' ? 'capacity-port-layout__swatch--active' : 'capacity-port-layout__swatch--available' }}" aria-hidden="true"></span>{{ $entityType === 'NAP' ? 'Active' : 'Available' }}</span>
        <span class="capacity-port-layout__legend-item"><span class="capacity-port-layout__swatch {{ $entityType === 'NAP' ? 'capacity-port-layout__swatch--inactive' : 'capacity-port-layout__swatch--used' }}" aria-hidden="true"></span>{{ $entityType === 'NAP' ? 'Inactive' : 'Used' }}</span>
        @if ($entityType === 'NAP')
            <span class="capacity-port-layout__legend-item"><span class="capacity-port-layout__swatch capacity-port-layout__swatch--detached" aria-hidden="true"></span>Detached</span>
        @endif
        <span>{{ $entityType === 'NAP' ? 'PLC ports are numbered 1 through 16.' : 'Port numbering starts at 0.' }}</span>
    </div>

    @if ($capacityCount === 0)
        <div class="capacity-port-layout__alert" role="status">No capacity is configured for this {{ strtolower($entityType) }}.</div>
    @else
        <section class="capacity-port-layout__section" aria-labelledby="capacity-port-layout-heading">
            <div class="capacity-port-layout__section-heading">
                <h3 id="capacity-port-layout-heading">{{ $layoutTitle }}</h3>
            <p>{{ $capacityCount }} ports (numbered {{ $entityType === 'NAP' ? '1 to 16' : '0 to '.($capacityCount - 1) }})</p>
            </div>
            <div class="capacity-port-layout__ports">
                @for ($port = ($entityType === 'NAP' ? 1 : 0); $port <= ($entityType === 'NAP' ? 16 : $capacityCount - 1); $port++)
                    @php
                        $assignment = $ports[$port] ?? null;
                        $isUsed = $assignment !== null;
                    @endphp
                        @php
                            $statusLabel = match ($assignment['status'] ?? null) {
                                'ACTIVE' => 'Active',
                                'INACTIVE' => 'Inactive',
                                'DETACHED' => 'Detached',
                                'SUSPENDED' => 'Suspended',
                                default => 'Available',
                            };
                            $statusClass = match ($assignment['status'] ?? null) {
                                'ACTIVE' => 'capacity-port-layout__port--active',
                                'INACTIVE' => 'capacity-port-layout__port--inactive',
                                'DETACHED' => 'capacity-port-layout__port--detached',
                                'SUSPENDED' => 'capacity-port-layout__port--suspended',
                                default => '',
                            };
                        @endphp
                        @php
                            $portClass = $entityType === 'NAP'
                                ? ($isUsed ? 'capacity-port-layout__port--used '.$statusClass : 'capacity-port-layout__port--inactive')
                                : ($isUsed ? 'capacity-port-layout__port--used' : 'capacity-port-layout__port--available');
                            $displayStatus = $entityType === 'NAP' ? ($isUsed ? $statusLabel : 'Inactive') : ($isUsed ? 'Used' : 'Available');
                        @endphp
                        <article class="capacity-port-layout__port {{ $portClass }}" aria-label="{{ $portLabel }} {{ $port }}: {{ $displayStatus }}">
                        <div class="capacity-port-layout__port-heading">
                            <span class="capacity-port-layout__port-number">{{ $portLabel }} {{ $port }}</span>
                            <span class="capacity-port-layout__status">{{ $displayStatus }}</span>
                        </div>
                        <p class="capacity-port-layout__port-name">{{ $assignment['label'] ?? ($entityType === 'NAP' ? 'Inactive' : 'Available') }}</p>
                        @if ($isUsed && filled($assignment['detail'] ?? null))
                            <p class="capacity-port-layout__port-detail">{{ $assignment['detail'] }}</p>
                        @endif
                    </article>
                @endfor
            </div>
        </section>
    @endif

    @if ($outsideCapacityCount > 0)
        <div class="capacity-port-layout__alert" role="status">
            {{ $outsideCapacityCount }} assignment(s) exceed this {{ strtolower($entityType) }}'s configured port capacity and are not shown.
        </div>
    @endif
</div>
