@props([
    'currentPageOptionProperty' => 'tableRecordsPerPage',
    'extremeLinks' => false,
    'paginator',
    'pageOptions' => [],
    'loadingTargets' => [],
])

@php
    use Filament\Support\Icons\Heroicon;
    use Filament\Support\View\SupportIconAlias;
    use Illuminate\Contracts\Pagination\CursorPaginator;
    use Illuminate\Pagination\LengthAwarePaginator;
    use Illuminate\Support\Number;

    $isRtl = __('filament-panels::layout.direction') === 'rtl';
    $isSimple = ! $paginator instanceof LengthAwarePaginator;
    $pageName = $paginator instanceof CursorPaginator ? $paginator->getCursorName() : $paginator->getPageName();
    $previousCursor = $paginator instanceof CursorPaginator ? $paginator->previousCursor() : null;
    $nextCursor = $paginator instanceof CursorPaginator ? $paginator->nextCursor() : null;
    $previousAction = $paginator instanceof CursorPaginator
        ? ($previousCursor ? "setPage('{$previousCursor->encode()}', '{$pageName}')" : null)
        : "previousPage('{$pageName}')";
    $nextAction = $paginator instanceof CursorPaginator
        ? ($nextCursor ? "setPage('{$nextCursor->encode()}', '{$pageName}')" : null)
        : "nextPage('{$pageName}')";
    $loadingTargets = array_unique([...$loadingTargets, 'previousPage', 'gotoPage', 'setPage', 'nextPage', 'paginators', $currentPageOptionProperty]);
@endphp

<nav aria-label="{{ __('filament::components/pagination.label') }}" {{ $attributes->class(['fi-pagination', 'fi-pagination-arrow-layout', 'fi-simple' => $isSimple]) }}>
    @if (! $isSimple)
        <span class="fi-pagination-overview">
            {{ trans_choice('filament::components/pagination.overview', $paginator->total(), [
                'first' => Number::format($paginator->firstItem() ?? 0),
                'last' => Number::format($paginator->lastItem() ?? 0),
                'total' => Number::format($paginator->total()),
            ]) }}
        </span>
    @endif

    @if (count($pageOptions) > 1)
        <div class="fi-pagination-records-per-page-select-ctn">
            <label class="fi-pagination-records-per-page-select fi-compact">
                <x-filament::input.wrapper>
                    <x-filament::input.select :wire:model.live="$currentPageOptionProperty">
                        @foreach ($pageOptions as $option)
                            <option value="{{ $option }}">{{ $option === 'all' ? __('filament::components/pagination.fields.records_per_page.options.all') : $option }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <span class="fi-sr-only">{{ __('filament::components/pagination.fields.records_per_page.label') }}</span>
            </label>
            <label class="fi-pagination-records-per-page-select">
                <x-filament::input.wrapper :prefix="__('filament::components/pagination.fields.records_per_page.label')">
                    <x-filament::input.select :wire:model.live="$currentPageOptionProperty">
                        @foreach ($pageOptions as $option)
                            <option value="{{ $option }}">{{ $option === 'all' ? __('filament::components/pagination.fields.records_per_page.options.all') : $option }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
        </div>
    @endif

    <ol class="fi-pagination-items">
        <x-filament::pagination.item
            :disabled="$paginator->onFirstPage()"
            :aria-label="__('filament::components/pagination.actions.previous.label')"
            :icon="$isRtl ? Heroicon::ChevronRight : Heroicon::ChevronLeft"
            :icon-alias="$isRtl ? [SupportIconAlias::PAGINATION_PREVIOUS_BUTTON_RTL, SupportIconAlias::PAGINATION_PREVIOUS_BUTTON] : SupportIconAlias::PAGINATION_PREVIOUS_BUTTON"
            :loading-targets="$loadingTargets"
            rel="prev"
            :wire:click="$previousAction"
            :wire:key="$this->getId() . '.pagination.previous'"
        />
        <x-filament::pagination.item
            :disabled="! $paginator->hasMorePages()"
            :aria-label="__('filament::components/pagination.actions.next.label')"
            :icon="$isRtl ? Heroicon::ChevronLeft : Heroicon::ChevronRight"
            :icon-alias="$isRtl ? [SupportIconAlias::PAGINATION_NEXT_BUTTON_RTL, SupportIconAlias::PAGINATION_NEXT_BUTTON] : SupportIconAlias::PAGINATION_NEXT_BUTTON"
            :loading-targets="$loadingTargets"
            rel="next"
            :wire:click="$nextAction"
            :wire:key="$this->getId() . '.pagination.next'"
        />
    </ol>
</nav>
<style>
    .fi-pagination.fi-pagination-arrow-layout{display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;width:100%}
    .fi-pagination.fi-pagination-arrow-layout .fi-pagination-overview{grid-column:1;justify-self:start}
    .fi-pagination.fi-pagination-arrow-layout .fi-pagination-items{grid-column:2;justify-self:center}
    .fi-pagination.fi-pagination-arrow-layout .fi-pagination-records-per-page-select-ctn{grid-column:3;justify-self:end}
    @media(max-width:640px){.fi-pagination.fi-pagination-arrow-layout{grid-template-columns:minmax(0,1fr) auto}.fi-pagination.fi-pagination-arrow-layout .fi-pagination-overview{grid-column:1}.fi-pagination.fi-pagination-arrow-layout .fi-pagination-items{grid-column:2}.fi-pagination.fi-pagination-arrow-layout .fi-pagination-records-per-page-select-ctn{grid-column:1/-1;justify-self:end}}
</style>
