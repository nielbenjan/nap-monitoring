<style>
    .fi-main-ctn,.fi-main,.fi-page,.fi-page-content,.fi-section,.fi-section-content-ctn,.fi-section-content,.fi-sc-component-ctn,.fi-fo-component-ctn,.fi-wi,.fi-ta-ctn,.fi-ta-content-ctn { box-sizing:border-box; min-width:0; max-width:100%; }
    .fi-page-content { width:100%; }
    .fi-ta-content-ctn {
        width: 100%;
        max-height: none;
        overflow-x: auto !important;
        overflow-y: visible !important;
        scrollbar-gutter: auto;
        overscroll-behavior: auto;
    }
    .fi-modal-window.modem-inventory-import-modal {
        width: min(42rem, calc(100vw - 2rem)) !important;
        max-width: min(42rem, calc(100vw - 2rem)) !important;
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    .fi-modal-window.subscriber-register-modal {
        width: min(48rem, calc(100vw - 2rem)) !important;
        max-width: min(48rem, calc(100vw - 2rem)) !important;
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    .fi-modal-window.subscriber-edit-modal {
        width: min(60rem, calc(100vw - 2rem)) !important;
        max-width: min(60rem, calc(100vw - 2rem)) !important;
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    .fi-modal-window.user-create-modal {
        width: min(48rem, calc(100vw - 2rem)) !important;
        max-width: min(48rem, calc(100vw - 2rem)) !important;
        max-height: calc(100dvh - 2rem);
        overflow-y: auto;
    }
    .fi-modal-window.structured-form-modal {
        max-height: calc(100dvh - 2rem);
        overflow: hidden;
    }
    .fi-modal-window.structured-form-modal .fi-modal-content {
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    .package-preview .package-preview-card {
        display: grid;
        gap: 1rem;
        padding: 1rem 1.125rem;
        border: 1px solid rgb(59 130 246 / 35%);
        border-radius: .75rem;
        background: linear-gradient(135deg, rgb(37 99 235 / 10%), rgb(37 99 235 / 3%));
    }
    .package-preview-card-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
    .package-preview-card-heading > div { display: grid; min-width: 0; gap: .25rem; }
    .package-preview-eyebrow { color: rgb(37 99 235); font-size: .7rem; font-weight: 700; letter-spacing: .08em; }
    .package-preview-card-heading strong { overflow-wrap: anywhere; font-size: 1.125rem; line-height: 1.5rem; }
    .package-preview-status { flex: none; padding: .2rem .55rem; border: 1px solid; border-radius: 999px; font-size: .7rem; font-weight: 700; }
    .package-preview-status.is-active { color: rgb(22 163 74); border-color: rgb(34 197 94 / 35%); background: rgb(34 197 94 / 10%); }
    .package-preview-status.is-inactive { color: rgb(107 114 128); border-color: rgb(156 163 175 / 35%); background: rgb(156 163 175 / 10%); }
    .package-preview-details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
    .package-preview-detail { display: grid; gap: .2rem; padding: .7rem .8rem; border: 1px solid rgb(148 163 184 / 20%); border-radius: .6rem; background: rgb(255 255 255 / 4%); }
    .package-preview-detail span { color: rgb(107 114 128); font-size: .75rem; }
    .package-preview-detail strong { font-size: .95rem; }
    .package-preview-description { margin: 0; color: rgb(107 114 128); line-height: 1.5; white-space: pre-wrap; }
    .live-record-preview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: .65rem; }
    .live-record-preview-item { display: grid; gap: .2rem; min-width: 0; padding: .7rem .8rem; border: 1px solid rgb(148 163 184 / 20%); border-radius: .6rem; background: rgb(255 255 255 / 4%); }
    .live-record-preview-item span { color: rgb(107 114 128); font-size: .75rem; }
    .live-record-preview-item strong { overflow-wrap: anywhere; font-size: .9rem; }
    .assignment-warning-text { color: #dc2626 !important; font-weight: 700; }
    .package-preview-empty { display: grid; min-height: 7rem; place-content: center; justify-items: center; gap: .5rem; padding: 1.25rem; border: 1px dashed rgb(59 130 246 / 45%); border-radius: .75rem; background: rgb(37 99 235 / 5%); text-align: center; }
    .package-preview-empty-icon { color: rgb(37 99 235); font-size: 1.5rem; }
    .package-preview-empty p { margin: 0; color: rgb(107 114 128); }
    @media (max-width: 640px) { .package-preview-details { grid-template-columns: minmax(0, 1fr); } }
    .fi-page-content :is(img,iframe,video) { max-width:100%; }
    .settings-content-pane { container: settings-pane / inline-size; }
    .two-factor-modal-overlay { position: fixed !important; inset: 0 !important; z-index: 9999 !important; display: none !important; place-items: center !important; padding: 1rem !important; background: rgb(3 7 18 / 58%) !important; backdrop-filter: blur(3px); }
    .two-factor-modal-overlay.is-open { display: grid !important; }
    .two-factor-modal-card { position: relative !important; display: block !important; width: min(42rem, calc(100vw - 2rem)) !important; max-width: min(42rem, calc(100vw - 2rem)) !important; max-height: calc(100dvh - 2rem) !important; overflow: hidden !important; border: 1px solid rgb(148 163 184 / 28%) !important; border-radius: 1rem !important; background: #fff !important; color: #111827 !important; box-shadow: 0 24px 70px rgb(0 0 0 / 35%) !important; }
    .dark .two-factor-modal-card { border-color: rgb(255 255 255 / 12%) !important; background: #111827 !important; color: #f9fafb !important; }
    .two-factor-modal-close { position: absolute !important; top: .75rem !important; right: .75rem !important; z-index: 50 !important; display: grid !important; width: 2.5rem !important; height: 2.5rem !important; place-items: center !important; border: 0 !important; border-radius: .5rem !important; background: transparent !important; color: #6b7280 !important; cursor: pointer; pointer-events: auto !important; }
    .two-factor-modal-close:hover { background: rgb(107 114 128 / 12%) !important; }
    .two-factor-modal-content { max-height: calc(100dvh - 2rem) !important; overflow-y: auto !important; padding: 2rem !important; }
    @media (max-width: 640px) { .two-factor-modal-content { padding: 1.25rem !important; } }
    .settings-content-pane > * { min-width: 0; max-width: 100%; }
    .settings-account-card, .settings-account-card > *, .settings-account-actions { min-width: 0; }
    .settings-account-card { align-items: center; }
    .settings-account-card > div:first-child { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .settings-account-actions { justify-content: flex-end; }
    @container settings-pane (max-width: 54rem) {
        .settings-account-card { grid-template-columns: minmax(0, 1fr) !important; }
        .settings-account-card > div:first-child { grid-template-columns: minmax(0, 1fr) !important; }
        .settings-account-actions { justify-content: flex-start; }
        :is([class*="sm:grid-cols-"], [class*="md:grid-cols-"], [class*="lg:grid-cols-"]) { grid-template-columns: minmax(0, 1fr) !important; }
        :is([class*="sm:col-span-"], [class*="md:col-span-"], [class*="lg:col-span-"]) { grid-column: auto !important; }
    }
    @media (max-width: 768px) {
        .fi-page-content [class~="grid-cols-2"],
        .fi-page-content [class~="sm:grid-cols-2"],
        .fi-page-content [class~="sm:grid-cols-3"],
        .fi-page-content [class~="md:grid-cols-2"],
        .fi-page-content [class*="sm:grid-cols-["],
        .fi-page-content [class*="md:grid-cols-["] {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        .fi-page-content [class*="sm:col-span-2"],
        .fi-page-content [class*="md:col-span-2"] {
            grid-column: auto !important;
        }
    }

    .subscriber-applications-live-badge { min-width: 1.25rem; justify-content: center; border-radius: 9999px; background: #0ea5e9 !important; color: #fff !important; }
    .fi-user-menu .fi-dropdown-list:has(.fi-theme-switcher) { display: none; }
    .fi-theme-switcher { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fi-theme-switcher > .fi-theme-switcher-btn:nth-child(3) { display: none; }

    .fi-main, .fi-page, .fi-section, .fi-section-content-ctn, .fi-ta-ctn, .fi-ta-content-ctn, .fi-sc-component-ctn { max-width: 100%; min-width: 0; }
    .fi-ta-content-ctn { width: 100%; overflow-x: auto; }
    .fi-ta-table { width: 100% !important; max-width: 100% !important; min-width: 100% !important; table-layout: auto !important; }
    .fi-ta-table :is(.fi-ta-header-cell, .fi-ta-cell) { padding-inline: clamp(.65rem, 1vw, 1rem); padding-block: .7rem; }
    .network-group-list { display: grid; gap: 1rem; width: 100%; min-width: 0; }
    .nap-import-form { display: grid; gap: .55rem; }
    .nap-import-form__label { color: var(--fi-color-gray-950, #111827); font-size: .875rem; font-weight: 600; }
    .dark .nap-import-form__label { color: #f9fafb; }
    .nap-import-form__input { display: block; width: 100%; min-height: 2.75rem; padding: .55rem .7rem; border: 1px solid var(--fi-color-gray-300, #d1d5db); border-radius: .625rem; background: transparent; color: inherit; }
    .nap-import-form__input:focus { outline: 2px solid var(--fi-color-primary-500, #0ea5e9); outline-offset: 1px; }
    .nap-import-form__help { color: var(--fi-color-gray-500, #6b7280); font-size: .8rem; }
    .nap-import-form__error { color: var(--fi-color-danger-600, #dc2626); font-size: .85rem; }
    .nap-import-form__actions { display: flex; justify-content: flex-end; gap: .6rem; padding-top: .8rem; }
    .network-group { overflow: hidden; border: 1px solid rgb(255 255 255 / 10%); border-radius: .75rem; background: var(--fi-color-gray-950, #111827); }
    .network-group-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; width: 100%; padding: .875rem 1rem; border: 0; border-bottom: 1px solid rgb(255 255 255 / 10%); background: rgb(255 255 255 / 4%); color: #f8fafc !important; text-align: left; cursor: pointer; }
    .network-group-bar__details { display: grid; gap: .15rem; min-width: 0; }
    .network-group-bar__name { color: #f8fafc !important; font-weight: 600; }
    .network-group-bar__location { color: #cbd5e1 !important; overflow-wrap: anywhere; }
    .network-group-bar__chevron { flex: 0 0 auto; color: var(--fi-color-gray-400, #9ca3af); transition: transform .18s ease; }
    .network-group-bar__chevron.is-open { transform: rotate(180deg); }
    .network-group-table-wrap, .network-group-table, .network-group-table .fi-ta-ctn { min-width: 0; width: 100%; }
    .network-group-table .fi-ta-content-ctn { max-height: none; overflow-x: auto !important; overflow-y: visible !important; }
    .network-group-table .fi-ta-table { width: 100% !important; min-width: 900px !important; max-width: none !important; table-layout: fixed !important; }
    .network-group-table .fi-ta-table :is(.fi-ta-header-cell, .fi-ta-cell) { box-sizing: border-box; padding: 8px 12px !important; vertical-align: middle !important; }
    .network-group-table .fi-ta-table th:last-child, .network-group-table .fi-ta-table td:last-child { width: 9% !important; text-align: center !important; }
    .network-group-table .fi-ta-table td:last-child .fi-ta-actions { justify-content: center; }
    .network-group-table .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) { min-width: 0 !important; }
    .network-group-table .fi-ta-table tbody tr:nth-child(even) { background: rgb(255 255 255 / 3%); }
    .network-group-table .fi-ta-table tbody tr + tr { border-top: 1px solid rgb(255 255 255 / 8%); }
    .network-group-table .nap-port-usage-cell, .network-group-table .nap-port-usage-cell * { white-space: nowrap !important; }
    .network-group-empty { padding: 1.25rem; color: var(--fi-color-gray-400, #9ca3af); }
    .fi-ta-table > tbody { white-space: normal !important; }
    .fi-ta-table :is(.fi-ta-header-cell, .fi-ta-cell, .fi-ta-cell-content, .fi-ta-header-cell-sort-btn) { min-width: 0; white-space: normal !important; overflow-wrap: break-word; word-break: normal; hyphens: none; }
    .fi-ta-table .fi-ta-cell:has(.fi-ta-actions) .fi-ta-actions { flex-wrap: wrap; }
    .fi-ta-table .fi-ta-cell .fi-badge { max-width: 100%; white-space: normal; }
    .fi-ta-table .nap-port-usage-cell,
    .fi-ta-table .nap-port-usage-cell .fi-ta-cell-content,
    .fi-ta-table .nap-port-usage-cell .fi-ta-text-item,
    .fi-ta-table .nap-port-usage-cell .fi-badge,
    .fi-ta-table .nap-port-usage-cell .fi-badge-label-ctn,
    .fi-ta-table .nap-port-usage-cell .fi-badge-label {
        max-width: none !important;
        overflow: visible !important;
        text-overflow: clip !important;
        white-space: nowrap !important;
    }
    .fi-ta-table .nap-port-usage-cell .fi-badge {
        width: max-content;
        min-width: max-content;
        flex: 0 0 auto;
    }
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) {
        min-width: 7rem !important;
        width: 7rem;
        overflow: visible;
        white-space: nowrap !important;
    }
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) .fi-ta-cell-content,
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) .fi-ta-text-item {
        min-width: max-content;
        width: max-content;
        max-width: none;
        overflow: visible;
        white-space: nowrap !important;
    }
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) .fi-badge {
        width: max-content;
        min-width: max-content;
        max-width: none;
        flex: 0 0 auto;
        overflow: visible;
        padding-inline: .55rem;
        white-space: nowrap !important;
    }
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) .fi-badge-label-ctn,
    .fi-ta-table .fi-ta-cell:is(.fi-ta-cell-status, .fi-ta-cell-is-active) .fi-badge-label {
        width: max-content;
        min-width: max-content;
        max-width: none;
        overflow: visible;
        text-overflow: clip;
        white-space: nowrap !important;
    }
    .fi-ta-table :is(.fi-ta-header-cell, .fi-ta-cell) { padding-inline: clamp(.25rem, .7vw, .75rem); }
    .fi-ta-table :is(.fi-ta-actions, .fi-ta-cell:has(.fi-ta-actions) *) { min-width: 0; }
    @media (min-width: 64rem) {
        .fi-pagination { grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) !important; }
        .fi-pagination .fi-pagination-overview { grid-column: 1; justify-self: start; }
        .fi-pagination .fi-pagination-items { grid-column: 2; justify-self: center !important; }
        .fi-pagination .fi-pagination-records-per-page-select-ctn { grid-column: 3 !important; justify-self: end !important; }
    }
    .invoice-list-table .fi-ta-content-ctn { overflow-x: auto !important; }
    .invoice-list-table .fi-ta-table { width: 100% !important; min-width: 100% !important; table-layout: auto !important; }
    .invoice-list-table :is(.fi-ta-cell, .fi-ta-cell-content, .fi-ta-header-cell) { min-width: 0 !important; overflow-wrap: anywhere; }
    .invoice-list-table .fi-ta-cell { padding-block: .55rem !important; }
    .invoice-list-table .fi-ta-cell-content { line-height: 1.35; }
    .invoice-list-table .invoice-number-cell .fi-ta-cell-content { overflow: hidden; text-overflow: ellipsis; white-space: nowrap !important; }
    .payment-list-table .fi-ta-content-ctn { overflow-x: auto !important; }
    .payment-list-table .fi-ta-table { width: 100% !important; min-width: 100% !important; table-layout: auto !important; }
    .payment-list-table :is(.fi-ta-cell, .fi-ta-cell-content, .fi-ta-header-cell) { min-width: 0 !important; overflow-wrap: anywhere; }
    .payment-list-table .fi-ta-cell { padding-block: .55rem !important; }
    .payment-list-table .fi-ta-cell-content { line-height: 1.35; }
    .payment-list-table .payment-number-cell .fi-ta-cell-content { overflow: hidden; text-overflow: ellipsis; white-space: nowrap !important; }

    html.fi-theme-transition *,
    html.fi-theme-transition *::before,
    html.fi-theme-transition *::after {
        transition-property: color, fill, stroke !important;
        transition-duration: 80ms !important;
        transition-timing-function: cubic-bezier(.2, .8, .2, 1) !important;
    }

    html.fi-theme-transition :is(
        .fi-body, .fi-topbar, .fi-sidebar, .fi-main, .fi-section,
        .fi-ta-ctn, .fi-ta-header-ctn, .fi-ta-row, .fi-input-wrp,
        .fi-dropdown-panel, .fi-modal-window, .fi-sidebar-item-btn,
        .nap-dashboard__inventory-card, .nap-dashboard__status-card,
        .nap-dashboard__package-card, .nap-dashboard__action-card,
        .nap-dashboard__metric-card, .nap-dashboard__overview-row,
        .network-map-stat, .network-map-toolbar, .network-map-frame,
        .network-map-button, .network-map-filter
    ),
    html.fi-theme-transition .fi-topbar-ctn::before {
        transition-property: color, fill, stroke, background-color, border-color, box-shadow !important;
        transition-duration: 80ms !important;
        transition-timing-function: cubic-bezier(.2, .8, .2, 1) !important;
    }

    .fi-logo .nap-brand-lockup {
        display: inline-flex;
        height: 100%;
        align-items: center;
        gap: .55rem;
        white-space: nowrap;
    }

    .fi-logo .nap-brand-lockup img {
        display: block;
        width: auto;
        height: 3.8rem;
        max-width: 20rem;
        object-fit: contain;
    }

    .fi-logo .nap-brand-lockup__name {
        font-size: .78rem;
        font-weight: 600;
        letter-spacing: 0;
        line-height: 1.1;
    }

    .nap-topbar-location {
        display: inline-flex;
        align-items: center;
        gap: .2rem;
        margin-right: .75rem;
        color: #64748b;
        font-size: .68rem;
        font-weight: 500;
        line-height: 1;
        white-space: nowrap;
    }

    .nap-topbar-location svg {
        width: .85rem;
        height: .85rem;
        flex: 0 0 .85rem;
        stroke: currentColor;
        stroke-width: 1.7;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .dark .nap-topbar-location {
        color: #a1a1aa;
    }

    .fi-topbar-ctn {
        position: sticky;
        width: 100%;
        overflow: visible !important;
        isolation: isolate;
    }

    .fi-topbar-ctn::before {
        position: absolute;
        z-index: -1;
        inset: 0;
        border: 1px solid transparent;
        border-radius: 0;
        background-color: transparent;
        box-shadow: none;
        content: '';
        opacity: 0;
        pointer-events: none;
        transform: translateY(-8px) scale(.985);
        transition:
            inset 480ms cubic-bezier(.22, 1, .36, 1),
            border-radius 480ms cubic-bezier(.22, 1, .36, 1),
            background-color 360ms ease,
            border-color 360ms ease,
            box-shadow 420ms ease,
            backdrop-filter 420ms ease,
            opacity 260ms ease,
            transform 480ms cubic-bezier(.22, 1, .36, 1);
    }

    .fi-topbar-ctn > .fi-topbar {
        position: relative;
        z-index: 1;
    }

    .fi-topbar {
        background-color: transparent !important;
        box-shadow: none !important;
        padding-inline: 1.5rem;
        min-height: 4rem;
        padding-block: 0;
    }

    html.fi-scrolled .fi-topbar-ctn::before {
        inset: 0;
        border-bottom: 1px solid rgb(15 23 42 / 10%);
        border-radius: 0;
        background-color: rgb(255 255 255 / 88%);
        box-shadow: 0 8px 24px rgb(15 23 42 / 10%);
        backdrop-filter: blur(18px) saturate(1.2);
        opacity: 1;
        transform: translateY(0);
    }

    .dark.fi-scrolled .fi-topbar-ctn::before {
        border-bottom-color: rgb(255 255 255 / 10%);
        background-color: rgb(18 18 21 / 90%);
        box-shadow: 0 8px 24px rgb(0 0 0 / 24%);
    }

    @media (max-width: 640px) {
        .fi-topbar { padding-inline: 1rem; }
    }

    .fi-sidebar-item-btn {
        transform-origin: left center;
        transition:
            background-color 240ms ease,
            transform 280ms cubic-bezier(.2, .9, .25, 1.25),
            box-shadow 240ms ease;
    }

    .fi-sidebar-item-btn:hover {
        background-color: rgb(14 165 233 / 9%);
        transform: scale(1.035);
        box-shadow: 0 5px 16px rgb(0 0 0 / 12%);
    }

    .dark .fi-sidebar-item-btn:hover {
        background-color: rgb(56 189 248 / 14%);
    }

    .fi-sidebar-item-icon {
        transition: transform 280ms cubic-bezier(.2, .9, .25, 1.25);
    }

    .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        transform: scale(1.08);
    }

    .fi-dropdown-panel[role="menu"] {
        transform-origin: top right;
        transition:
            opacity 220ms ease,
            transform 260ms cubic-bezier(.22, 1, .36, 1),
            box-shadow 220ms ease;
    }

    .fi-dropdown-panel[role="menu"].fi-opacity-0 {
        opacity: 0;
        transform: translateY(-6px) scale(.96);
    }

    .fi-page { position: relative; }

    body.modem-create-page-body .fi-main {
        width: 100% !important;
        max-width: none !important;
        min-height: calc(100dvh - 4rem) !important;
        padding: 0 !important;
    }

    body.modem-create-page-body .fi-page {
        display: flex;
        flex-direction: column;
        width: 100%;
        max-width: none;
        min-height: calc(100dvh - 4rem);
        padding: .5rem 1.25rem 1rem;
    }

    body.modem-create-page-body .fi-page > .fi-page-header-main-ctn {
        flex: 1;
        width: 100%;
        max-width: 100%;
        margin: 0;
        min-height: 0;
    }

    body.modem-create-page-body .fi-page-header-main-ctn {
        align-items: stretch;
        gap: 0;
        padding: 0 0 1rem !important;
        text-align: left;
    }

    body.modem-create-page-body .fi-page-main {
        display: flex;
        flex: 1;
        min-height: 0;
        flex-direction: column;
    }

    body.modem-create-page-body .fi-page-content {
        display: flex;
        flex: 1;
        width: 100%;
        max-width: 100%;
        min-height: 0;
        flex-direction: column;
        gap: 0;
    }

    body.modem-create-page-body .fi-page-content > * {
        width: 100% !important;
        max-width: 100% !important;
    }

    body.modem-create-page-body .fi-sc-form {
        flex: 1;
        width: 100% !important;
        max-width: none !important;
        min-height: 0;
        padding: clamp(1.25rem, 2vw, 2rem);
        border: 1px solid color-mix(in srgb, currentColor 18%, transparent);
        border-radius: .75rem;
        background: color-mix(in srgb, currentColor 2%, transparent);
    }

    body.modem-create-page-body .fi-sc-form .fi-fo-field-label-content {
        font-size: .75rem !important;
        line-height: 1.25rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-fo-field-helper-text {
        font-size: .625rem !important;
        line-height: 1rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-fo-field {
        row-gap: .25rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-input,
    body.modem-create-page-body .fi-sc-form .fi-select-input {
        font-size: .75rem !important;
        line-height: 1.25rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-input-wrp,
    body.modem-create-page-body .fi-sc-form .fi-select-input-ctn div[x-ref="select"] {
        min-height: 1.75rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-input {
        padding: .25rem .5rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-select-input {
        min-height: 1.75rem;
        padding: .25rem 2rem .25rem .5rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-select-input-btn,
    body.modem-create-page-body .fi-sc-form .fi-select-input-value-ctn {
        min-height: 1.75rem;
        padding-block: .25rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-fo-textarea textarea {
        height: 3rem;
        min-height: 3rem;
        padding: .35rem .5rem;
        line-height: 1.25rem;
    }

    body.modem-create-page-body .fi-sc-form .fi-btn {
        padding: .3rem .65rem;
        font-size: .75rem !important;
    }

    @media (max-width: 640px) {
        body.modem-create-page-body .fi-page { padding: .5rem .75rem .75rem; }
        body.modem-create-page-body .fi-page-header-main-ctn { padding-bottom: .5rem !important; }
        body.modem-create-page-body .fi-sc-form { padding: 1rem; }
    }

    .fi-page:has(.fi-modal.fi-modal-open),
    .fi-page:has(.fi-modal-window[class*="fi-transition-leave"]) {
        z-index: 60;
    }

    @media (prefers-reduced-motion: reduce) {
        .fi-topbar-ctn::before {
            transition-duration: 480ms !important;
        }

        .fi-sidebar-item-btn,
        .fi-sidebar-item-icon {
            transition-duration: 280ms !important;
        }

        .fi-dropdown-panel[role="menu"] {
            transition-duration: 260ms !important;
        }

    }

    .fi-body:has(.nap-staff-login),
    .fi-simple-layout:has(.nap-staff-login) {
        background: #f7f8fa !important;
    }

    .dark .fi-body:has(.nap-staff-login),
    .dark .fi-simple-layout:has(.nap-staff-login) {
        background: #08090b !important;
    }

    .fi-simple-main-ctn:has(.nap-staff-login) {
        width: 100%;
        max-width: none;
        padding: 0;
    }

    .fi-simple-main:has(.nap-staff-login) {
        width: 100%;
        max-width: none;
        margin: 0;
        padding: 0;
    }

    .nap-staff-login {
        --login-bg: #f7f8fa;
        --login-panel: #fff;
        --login-text: #111827;
        --login-muted: #64748b;
        --login-line: #dfe4eb;
        --login-accent: #168bd2;
        --login-subtle: #eef2f6;
        min-height: 100vh;
        background: var(--login-bg);
        color: var(--login-text);
        font-family: inherit;
    }

    .nap-staff-login * { font-family: inherit; }

    .dark .nap-staff-login {
        --login-bg: #08090b;
        --login-panel: #101114;
        --login-text: #f4f4f5;
        --login-muted: #a1a1aa;
        --login-line: #27282d;
        --login-accent: #38a9e5;
        --login-subtle: #15171a;
    }

    .nap-staff-login__header,
    .nap-staff-login__footer {
        display: flex;
        width: min(1320px, 100%);
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        margin: 0 auto;
        padding: 1.15rem 2rem;
    }

    .nap-staff-login__header { min-height: 5rem; border-bottom: 1px solid var(--login-line); }
    .nap-staff-login__brand { display: inline-flex; align-items: center; gap: .65rem; color: inherit; text-decoration: none; }
    .nap-staff-login__logo { display: block; width: auto; height: 3rem; max-width: 10rem; object-fit: contain; }
    .nap-staff-login__logo--dark { display: none; }
    .dark .nap-staff-login__logo--light { display: none; }
    .dark .nap-staff-login__logo--dark { display: block; }
    .nap-staff-login__divider { width: 1px; height: 1.7rem; background: var(--login-line); }
    .nap-staff-login__brand-name { font-size: .78rem; font-weight: 600; line-height: 1.15; }
    .nap-staff-login__brand-name small { display: block; margin-top: .2rem; color: var(--login-muted); font-size: .63rem; font-weight: 450; }
    .nap-staff-login__header-meta,
    .nap-staff-login__eyebrow,
    .nap-staff-login__panel-kicker,
    .nap-staff-login__footer { font-family: inherit; letter-spacing: 0; }
    .nap-staff-login__header-meta { display: flex; align-items: center; gap: .55rem; margin-left: auto; color: var(--login-muted); font-size: .67rem; }
    .nap-staff-login__header-meta span,
    .nap-staff-login__eyebrow span,
    .nap-staff-login__status-dot { width: .45rem; height: .45rem; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 3px rgb(16 185 129 / 12%); }
    .nap-staff-login__home-link { color: var(--login-muted); font-size: .78rem; text-decoration: none; transition: color 140ms ease; }
    .nap-staff-login__home-link:hover { color: var(--login-accent); }

    .nap-staff-login__main { display: grid; width: min(1320px, 100%); min-height: calc(100svh - 9.5rem); grid-template-columns: minmax(0, 1fr) minmax(390px, .72fr); align-items: center; gap: clamp(2.5rem, 6vw, 6rem); margin: 0 auto; padding: 2rem; }
    .nap-staff-login__intro { max-width: 760px; }
    .nap-staff-login__eyebrow { display: flex; align-items: center; gap: .6rem; color: var(--login-muted); font-size: .68rem; font-weight: 650; }
    .nap-staff-login__intro h1 { margin: 1.5rem 0 1.25rem; color: var(--login-text); font-size: clamp(3.35rem, 6.2vw, 6.1rem); font-weight: 720; letter-spacing: -.07em; line-height: .96; }
    .nap-staff-login__intro h1 span { color: var(--login-accent); }
    .nap-staff-login__intro > p { max-width: 610px; margin: 0; color: var(--login-muted); font-size: 1rem; line-height: 1.8; }
    .nap-staff-login__capabilities { display: flex; flex-wrap: wrap; gap: .7rem 1.35rem; margin-top: 2.5rem; padding-top: 1.2rem; border-top: 1px solid var(--login-line); }
    .nap-staff-login__capabilities span { display: flex; align-items: center; gap: .5rem; color: var(--login-muted); font-size: .72rem; }
    .nap-staff-login__capabilities i { color: var(--login-accent); font-size: .63rem; font-style: normal; }

    .nap-staff-login__panel { padding: 1.6rem; border: 1px solid var(--login-line); background: var(--login-panel); box-shadow: 0 18px 55px rgb(0 0 0 / 8%); }
    .dark .nap-staff-login__panel { background-image: linear-gradient(rgb(255 255 255 / 1.5%) 1px, transparent 1px); background-size: 100% 3.2rem; box-shadow: 0 18px 55px rgb(0 0 0 / 28%); }
    .nap-staff-login__panel-kicker { color: var(--login-accent); font-size: .62rem; font-weight: 700; }
    .nap-staff-login__panel-kicker span { padding: 0 .25rem; color: var(--login-muted); }
    .nap-staff-login__panel-heading h2 { margin: 1rem 0 .35rem; color: var(--login-text); font-size: 1.55rem; font-weight: 680; letter-spacing: -.035em; }
    .nap-staff-login__panel-heading p { margin: 0; color: var(--login-muted); font-size: .82rem; line-height: 1.6; }
    .nap-staff-login__form { margin-top: 1.35rem; }
    .nap-staff-login__form .fi-sc-form { gap: 1.1rem; }
    .nap-staff-login__form .nap-captcha-field { display: flex; align-items: center; gap: .75rem; margin-top: 1rem; }
    .nap-staff-login__form .nap-captcha-field > .fi-fo-field-label-col { flex: 0 0 auto; }
    .nap-staff-login__form .nap-captcha-field .fi-fo-field-label { color: var(--login-text); font-size: .76rem; font-weight: 600; white-space: nowrap; }
    .nap-staff-login__form .nap-captcha-field > .fi-fo-field-content-col { flex: 0 0 7.5rem; min-width: 0; }
    .nap-staff-login__form .nap-captcha-field .fi-fo-text-input { width: 7.5rem; max-width: 7.5rem; }
    .nap-staff-login__form .nap-captcha-field .fi-input-wrp { min-height: 2.75rem; border: 1px solid var(--login-line); border-radius: .35rem; background: var(--login-panel); box-shadow: none; }
    .nap-staff-login__form .nap-captcha-field .fi-input { min-height: 2.75rem; padding: .65rem .75rem; background: transparent; color: var(--login-text); font-size: .85rem; }
    .nap-staff-login__panel-footer { display: flex; align-items: center; gap: .6rem; margin-top: 1.15rem; padding-top: .8rem; border-top: 1px solid var(--login-line); color: var(--login-muted); font-size: .68rem; }
    .nap-staff-login__status-dot { width: .4rem; height: .4rem; }
    .nap-staff-login__footer { min-height: 4.5rem; border-top: 1px solid var(--login-line); color: var(--login-muted); font-size: .61rem; }
    .nap-staff-login__footer i { padding: 0 .25rem; font-style: normal; }

    @media (max-width: 900px) {
        .nap-staff-login__main { min-height: auto; grid-template-columns: 1fr; gap: 2.5rem; padding-top: 2.5rem; padding-bottom: 2.5rem; }
        .nap-staff-login__intro { max-width: 680px; }
        .nap-staff-login__panel { width: min(600px, 100%); }
    }

    @media (max-width: 600px) {
        .nap-staff-login__form .nap-captcha-field { flex-wrap: wrap; }
        .nap-staff-login__header, .nap-staff-login__footer { padding-right: 1rem; padding-left: 1rem; }
        .nap-staff-login__header { gap: .75rem; }
        .nap-staff-login__logo { height: 2.35rem; max-width: 7rem; }
        .nap-staff-login__brand-name { font-size: .67rem; }
        .nap-staff-login__brand-name small { font-size: .57rem; }
        .nap-staff-login__header-meta { display: none; }
        .nap-staff-login__home-link { margin-left: auto; font-size: .68rem; }
        .nap-staff-login__main { gap: 2rem; padding: 2rem 1rem; }
        .nap-staff-login__intro h1 { font-size: clamp(3rem, 13vw, 4.25rem); }
        .nap-staff-login__intro > p { font-size: .9rem; }
        .nap-staff-login__capabilities { gap: .65rem 1rem; margin-top: 1.75rem; }
        .nap-staff-login__capabilities span { font-size: .65rem; }
        .nap-staff-login__panel { padding: 1.3rem; }
        .nap-staff-login__footer { align-items: flex-start; flex-direction: column; justify-content: center; gap: .45rem; }
    }

</style>
