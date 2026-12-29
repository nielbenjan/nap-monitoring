<style>
    .capacity-port-layout {
        --capacity-surface: #fff;
        --capacity-subtle: #f8fafc;
        --capacity-header: #f1f5f9;
        --capacity-border: #e2e8f0;
        --capacity-text: #0f172a;
        --capacity-muted: #64748b;
        --capacity-primary: #0284c7;
        --capacity-available-bg: #ecfdf5;
        --capacity-available-border: #a7f3d0;
        --capacity-available-text: #047857;
        --capacity-used-bg: #fff1f2;
        --capacity-used-border: #fecdd3;
        --capacity-used-text: #be123c;
        --capacity-warning-bg: #fffbeb;
        --capacity-warning-border: #fde68a;
        --capacity-warning-text: #92400e;
        --capacity-detached-bg: #fff7ed;
        --capacity-detached-border: #fdba74;
        --capacity-detached-text: #c2410c;
        display: grid;
        gap: 1rem;
        color: var(--capacity-text);
        font-size: .875rem;
    }

    .dark .capacity-port-layout {
        --capacity-surface: #18181b;
        --capacity-subtle: #202127;
        --capacity-header: #27272a;
        --capacity-border: #3f3f46;
        --capacity-text: #f4f4f5;
        --capacity-muted: #a1a1aa;
        --capacity-primary: #38bdf8;
        --capacity-available-bg: #052e16;
        --capacity-available-border: #166534;
        --capacity-available-text: #bbf7d0;
        --capacity-used-bg: #4c0519;
        --capacity-used-border: #9f1239;
        --capacity-used-text: #fecdd3;
        --capacity-warning-bg: #422006;
        --capacity-warning-border: #854d0e;
        --capacity-warning-text: #fde68a;
        --capacity-detached-bg: #431407;
        --capacity-detached-border: #c2410c;
        --capacity-detached-text: #fdba74;
    }

    .capacity-port-layout,
    .capacity-port-layout * {
        box-sizing: border-box;
    }

    .capacity-port-layout__summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .75rem;
    }

    .capacity-port-layout__summary-card,
    .capacity-port-layout__legend,
    .capacity-port-layout__ports {
        border: 1px solid var(--capacity-border);
        border-radius: .8rem;
        background: var(--capacity-surface);
    }

    .capacity-port-layout__summary-card {
        min-width: 0;
        padding: .85rem 1rem;
    }

    .capacity-port-layout__label {
        margin: 0;
        color: var(--capacity-muted);
        font-size: .75rem;
        font-weight: 600;
    }

    .capacity-port-layout__value {
        margin: .25rem 0 0;
        color: var(--capacity-text);
        font-size: 1rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .capacity-port-layout__meter {
        height: .35rem;
        margin-top: .65rem;
        overflow: hidden;
        border-radius: 999px;
        background: var(--capacity-header);
    }

    .capacity-port-layout__meter-fill {
        height: 100%;
        border-radius: inherit;
        background: var(--capacity-primary);
    }

    .capacity-port-layout__legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .65rem 1.25rem;
        background: var(--capacity-subtle);
        padding: .75rem 1rem;
        color: var(--capacity-muted);
        font-size: .8125rem;
    }

    .capacity-port-layout__legend-item {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: var(--capacity-text);
        font-weight: 600;
    }

    .capacity-port-layout__swatch {
        width: .85rem;
        height: .85rem;
        border: 1px solid;
        border-radius: .25rem;
    }

    .capacity-port-layout__swatch--active {
        border-color: var(--capacity-available-border);
        background: var(--capacity-available-bg);
    }

    .capacity-port-layout__swatch--inactive {
        border-color: var(--capacity-used-border);
        background: var(--capacity-used-bg);
    }

    .capacity-port-layout__swatch--detached {
        border-color: var(--capacity-detached-border);
        background: var(--capacity-detached-bg);
    }

    .capacity-port-layout__section {
        display: grid;
        gap: .75rem;
        min-width: 0;
    }

    .capacity-port-layout__section-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: .5rem 1rem;
    }

    .capacity-port-layout__section-heading h3 {
        margin: 0;
        color: var(--capacity-text);
        font-size: 1rem;
        font-weight: 700;
    }

    .capacity-port-layout__section-heading p {
        margin: 0;
        color: var(--capacity-muted);
        font-size: .8125rem;
    }

    .capacity-port-layout__ports {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr));
        gap: .6rem;
        padding: .75rem;
    }

    .capacity-port-layout__port {
        min-width: 0;
        min-height: 6.5rem;
        border: 1px solid;
        border-radius: .7rem;
        padding: .65rem .75rem;
    }

    .capacity-port-layout__port--available {
        border-color: var(--capacity-available-border);
        background: var(--capacity-available-bg);
        color: var(--capacity-available-text);
    }

    .capacity-port-layout__port--used {
        border-color: var(--capacity-used-border);
        background: var(--capacity-used-bg);
        color: var(--capacity-used-text);
    }

    .capacity-port-layout__port--detached {
        border-color: var(--capacity-detached-border);
        background: var(--capacity-detached-bg);
        color: var(--capacity-detached-text);
    }

    .capacity-port-layout__port--active {
        border-color: var(--capacity-available-border);
        background: var(--capacity-available-bg);
        color: var(--capacity-available-text);
    }

    .capacity-port-layout__port--inactive,
    .capacity-port-layout__port--suspended {
        border-color: var(--capacity-warning-border);
        background: var(--capacity-warning-bg);
        color: var(--capacity-warning-text);
    }

    .capacity-port-layout__port--inactive {
        border-color: var(--capacity-used-border);
        background: var(--capacity-used-bg);
        color: var(--capacity-used-text);
    }

    .capacity-port-layout__port-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
    }

    .capacity-port-layout__port-number {
        font-size: .8rem;
        font-weight: 700;
    }

    .capacity-port-layout__status {
        border: 1px solid currentColor;
        border-radius: 999px;
        padding: .12rem .45rem;
        font-size: .65rem;
        font-weight: 700;
        line-height: 1.4;
    }

    .capacity-port-layout__port-name {
        display: -webkit-box;
        overflow: hidden;
        margin: .55rem 0 0;
        color: var(--capacity-text);
        font-weight: 600;
        overflow-wrap: anywhere;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .capacity-port-layout__port-detail {
        margin: .25rem 0 0;
        color: var(--capacity-muted);
        font-size: .7rem;
        overflow-wrap: anywhere;
    }

    .capacity-port-layout__alert {
        border: 1px solid var(--capacity-warning-border);
        border-radius: .75rem;
        background: var(--capacity-warning-bg);
        padding: .75rem 1rem;
        color: var(--capacity-warning-text);
        font-size: .8125rem;
    }

    @media (max-width: 640px) {
        .capacity-port-layout__summary {
            grid-template-columns: 1fr;
        }

        .capacity-port-layout__ports {
            grid-template-columns: repeat(auto-fit, minmax(8rem, 1fr));
        }
    }
</style>
