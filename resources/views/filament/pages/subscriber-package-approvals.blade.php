<x-filament-panels::page>
    <style>
        .package-approvals { display:grid; gap:1rem; }
        .package-approvals__intro { display:flex; align-items:center; justify-content:space-between; gap:1rem; }
        .package-approvals__intro p { margin:0; color:#64748b; font-size:.9rem; }
        .dark .package-approvals__intro p { color:#a1a1aa; }
        .package-approvals__count { display:inline-flex; align-items:center; gap:.4rem; flex:none; border:1px solid #fde68a; border-radius:999px; background:#fffbeb; padding:.4rem .75rem; color:#92400e; font-size:.75rem; font-weight:700; }
        .dark .package-approvals__count { border-color:#713f12; background:#422006; color:#fde68a; }
        .package-approvals__alert { border-radius:.75rem; padding:.75rem 1rem; font-size:.875rem; }
        .package-approvals__alert--success { border:1px solid #bbf7d0; background:#f0fdf4; color:#166534; }
        .package-approvals__alert--info { border:1px solid #bae6fd; background:#f0f9ff; color:#075985; }
        .package-approvals__alert--error { border:1px solid #fecdd3; background:#fff1f2; color:#9f1239; }
        .dark .package-approvals__alert--success { border-color:#14532d; background:#052e16; color:#bbf7d0; }
        .dark .package-approvals__alert--info { border-color:#075985; background:#082f49; color:#bae6fd; }
        .dark .package-approvals__alert--error { border-color:#881337; background:#4c0519; color:#fecdd3; }
        .package-approvals__list { display:grid; gap:1rem; }
        .package-approvals__card { overflow:hidden; border:1px solid #e4e4e7; border-radius:1rem; background:#fff; box-shadow:0 2px 8px rgb(15 23 42 / .04); }
        .dark .package-approvals__card { border-color:#3f3f46; background:#18181b; }
        .package-approvals__card-head { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; border-bottom:1px solid #e4e4e7; padding:1.15rem 1.25rem; }
        .dark .package-approvals__card-head { border-color:#3f3f46; }
        .package-approvals__identity { min-width:0; }
        .package-approvals__name { margin:0; color:#18181b; font-size:1.05rem; font-weight:700; line-height:1.35; }
        .dark .package-approvals__name { color:#fafafa; }
        .package-approvals__account { display:block; margin-top:.2rem; color:#71717a; font-size:.8rem; }
        .package-approvals__badges { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:.45rem; }
        .package-approvals__badge { display:inline-flex; align-items:center; border:1px solid #e4e4e7; border-radius:999px; background:#fafafa; padding:.3rem .65rem; color:#52525b; font-size:.72rem; font-weight:650; }
        .package-approvals__badge--pending { border-color:#fde68a; background:#fffbeb; color:#92400e; }
        .package-approvals__badge--approved { border-color:#bbf7d0; background:#f0fdf4; color:#166534; }
        .package-approvals__badge--rejected { border-color:#fecdd3; background:#fff1f2; color:#9f1239; }
        .dark .package-approvals__badge { border-color:#3f3f46; background:#27272a; color:#d4d4d8; }
        .dark .package-approvals__badge--pending { border-color:#713f12; background:#422006; color:#fde68a; }
        .dark .package-approvals__badge--approved { border-color:#14532d; background:#052e16; color:#bbf7d0; }
        .dark .package-approvals__badge--rejected { border-color:#881337; background:#4c0519; color:#fecdd3; }
        .package-approvals__body { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(19rem,.85fr); }
        .package-approvals__details-panel,.package-approvals__review-panel { min-width:0; padding:1.15rem 1.25rem; }
        .package-approvals__review-panel { border-left:1px solid #e4e4e7; background:#fafafa; }
        .dark .package-approvals__review-panel { border-color:#3f3f46; background:#1f1f23; }
        .package-approvals__section-title { margin:0 0 .8rem; color:#71717a; font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .package-approvals__package { margin:0 0 1rem; color:#18181b; font-size:.95rem; font-weight:650; }
        .dark .package-approvals__package { color:#f4f4f5; }
        .package-approvals__details { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem 1.25rem; margin:0; }
        .package-approvals__details div { min-width:0; }
        .package-approvals__details dt { margin:0 0 .15rem; color:#71717a; font-size:.72rem; font-weight:600; }
        .package-approvals__details dd { margin:0; color:#3f3f46; font-size:.82rem; line-height:1.45; overflow-wrap:anywhere; }
        .dark .package-approvals__details dd { color:#e4e4e7; }
        .package-approvals__documents { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; border-top:1px solid #e4e4e7; padding-top:.9rem; }
        .dark .package-approvals__documents { border-color:#3f3f46; }
        .package-approvals__document { display:inline-flex; align-items:center; gap:.35rem; border:1px solid #dbeafe; border-radius:.55rem; background:#eff6ff; padding:.42rem .65rem; color:#1d4ed8; font-size:.75rem; font-weight:600; }
        .package-approvals__document:hover { background:#dbeafe; }
        .dark .package-approvals__document { border-color:#1e3a8a; background:#172554; color:#bfdbfe; }
        .package-approvals__preview { width:min(94vw,70rem); max-width:none; max-height:92vh; overflow:hidden; border:0; border-radius:1rem; background:#fff; padding:0; color:#18181b; box-shadow:0 24px 70px rgb(0 0 0 / .35); }
        .package-approvals__preview::backdrop { background:rgb(15 23 42 / .72); backdrop-filter:blur(2px); }
        .package-approvals__preview-head,.package-approvals__preview-foot { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.8rem 1rem; }
        .package-approvals__preview-head { border-bottom:1px solid #e4e4e7; font-weight:650; }
        .package-approvals__preview-foot { justify-content:flex-end; border-top:1px solid #e4e4e7; }
        .package-approvals__preview-close { display:grid; width:2rem; height:2rem; place-items:center; border:0; border-radius:.5rem; background:#f4f4f5; color:#3f3f46; cursor:pointer; font-size:1.2rem; }
        .package-approvals__preview-frame { display:block; width:min(90vw,68rem); height:min(74vh,52rem); border:0; background:#f4f4f5; }
        .dark .package-approvals__preview { background:#18181b; color:#fafafa; }
        .dark .package-approvals__preview-head,.dark .package-approvals__preview-foot { border-color:#3f3f46; }
        .package-approvals__review-meta { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; margin-bottom:1rem; }
        .package-approvals__review-meta span { display:block; margin-top:.2rem; color:#3f3f46; font-size:.8rem; }
        .dark .package-approvals__review-meta span { color:#e4e4e7; }
        .package-approvals__actions { display:grid; gap:1rem; }
        .package-approvals__reject-form { display:grid; gap:.55rem; border-top:1px solid #e4e4e7; padding-top:1rem; }
        .dark .package-approvals__reject-form { border-color:#3f3f46; }
        .package-approvals__reject-title { margin:0; color:#3f3f46; font-size:.8rem; font-weight:650; }
        .dark .package-approvals__reject-title { color:#e4e4e7; }
        .package-approvals__reason-dropdown { position:relative; }
        .package-approvals__reason-dropdown summary { display:flex; min-height:2.5rem; align-items:center; justify-content:space-between; gap:.75rem; cursor:pointer; list-style:none; border:1px solid #d4d4d8; border-radius:.55rem; background:#fff; padding:.55rem .75rem; color:#3f3f46; font-size:.8rem; }
        .package-approvals__reason-dropdown summary::-webkit-details-marker { display:none; }
        .package-approvals__reason-dropdown summary::after { content:'▾'; color:#71717a; }
        .package-approvals__reason-dropdown[open] summary { border-color:#a1a1aa; border-bottom-left-radius:0; border-bottom-right-radius:0; }
        .package-approvals__reason-list { display:grid; max-height:15rem; gap:.55rem; overflow:auto; border:1px solid #d4d4d8; border-top:0; border-radius:0 0 .55rem .55rem; background:#fff; padding:.75rem; }
        .dark .package-approvals__reason-dropdown summary,.dark .package-approvals__reason-list { border-color:#52525b; background:#18181b; color:#f4f4f5; }
        .package-approvals__reason-list { display:grid; grid-template-columns:minmax(0,1fr); gap:.45rem .7rem; }
        .package-approvals__reject-reason { display:flex; align-items:flex-start; gap:.45rem; color:#52525b; font-size:.75rem; line-height:1.4; }
        .package-approvals__reject-reason input { flex:none; margin-top:.15rem; accent-color:#dc2626; }
        .dark .package-approvals__reject-reason { color:#d4d4d8; }
        .package-approvals__reject-form textarea { width:100%; min-height:4rem; resize:vertical; border:1px solid #d4d4d8; border-radius:.6rem; background:#fff; padding:.65rem .75rem; color:#18181b; font:inherit; font-size:.8rem; }
        .package-approvals__reject-form textarea:focus { border-color:#60a5fa; outline:2px solid #bfdbfe; }
        .dark .package-approvals__reject-form textarea { border-color:#52525b; background:#18181b; color:#f4f4f5; }
        .package-approvals__reviewed { margin:.8rem 0 0; color:#71717a; font-size:.75rem; }
        .package-approvals__empty { padding:3rem 1.25rem; color:#71717a; text-align:center; }
        .package-approvals__pagination { padding:0 1.25rem 1.1rem; }
        @media (max-width:900px) { .package-approvals__body { grid-template-columns:1fr; } .package-approvals__review-panel { border-top:1px solid #e4e4e7; border-left:0; } .dark .package-approvals__review-panel { border-color:#3f3f46; } }
        @media (max-width:640px) { .package-approvals__intro,.package-approvals__card-head { align-items:flex-start; flex-direction:column; } .package-approvals__badges { justify-content:flex-start; } .package-approvals__details,.package-approvals__reason-list,.package-approvals__review-meta { grid-template-columns:1fr; } .package-approvals__details-panel,.package-approvals__review-panel { padding:1rem; } }
    </style>

    <div class="package-approvals">
        <div class="package-approvals__intro">
            <p>Review subscriber package selections. A package is assigned only after approval.</p>
            <span class="package-approvals__count">{{ $pendingCount }} pending</span>
        </div>

        @if (session('success'))
            <div class="package-approvals__alert package-approvals__alert--success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('info'))
            <div class="package-approvals__alert package-approvals__alert--info" role="status">{{ session('info') }}</div>
        @endif
        @if ($errors->any())
            <div class="package-approvals__alert package-approvals__alert--error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if ($requests->isEmpty())
            <x-filament::section>
                <div class="package-approvals__empty">No package requests have been submitted.</div>
            </x-filament::section>
        @else
            <div class="package-approvals__list">
                @foreach ($requests as $packageRequest)
                    @php($applicant = $packageRequest->applicant_details ?? [])
                    @php($applicantName = collect([$applicant['first_name'] ?? null, $applicant['middle_name'] ?? null, $applicant['last_name'] ?? null])->filter()->implode(' '))
                    <article class="package-approvals__card">
                        <header class="package-approvals__card-head">
                            <div class="package-approvals__identity">
                                <h2 class="package-approvals__name">{{ $packageRequest->subscriber?->display_name ?? 'Subscriber unavailable' }}</h2>
                                <span class="package-approvals__account">Account {{ $packageRequest->subscriber?->account_no ?? '—' }}</span>
                            </div>
                            <div class="package-approvals__badges">
                                <span class="package-approvals__badge">{{ $packageRequest->package?->name ?? 'Package unavailable' }}</span>
                                <span @class([
                                    'package-approvals__badge',
                                    'package-approvals__badge--pending' => $packageRequest->status === 'pending',
                                    'package-approvals__badge--approved' => $packageRequest->status === 'approved',
                                    'package-approvals__badge--rejected' => $packageRequest->status === 'rejected',
                                ])>{{ ucfirst($packageRequest->status) }}</span>
                            </div>
                        </header>

                        <div class="package-approvals__body">
                            <section class="package-approvals__details-panel" aria-label="Subscriber request details">
                                <h3 class="package-approvals__section-title">Subscriber information</h3>
                                <p class="package-approvals__package">Requested {{ $packageRequest->created_at->format('M j, Y · g:i A') }}</p>
                                @if ($applicant)
                                    <dl class="package-approvals__details">
                                        <div><dt>Applicant</dt><dd>{{ $applicantName ?: '—' }}</dd></div>
                                        <div><dt>Phone</dt><dd>{{ $applicant['phone'] ?? '—' }}</dd></div>
                                        <div><dt>Email</dt><dd>{{ $applicant['email'] ?? '—' }}</dd></div>
                                        <div><dt>Birthdate</dt><dd>{{ $applicant['birthdate'] ?? '—' }}</dd></div>
                                        <div><dt>Current address</dt><dd>{{ $applicant['current_address'] ?? '—' }}</dd></div>
                                        <div><dt>Permanent address</dt><dd>{{ ($applicant['permanent_address'] ?? null) ?: 'Same as current / not provided' }}</dd></div>
                                        <div><dt>ID type</dt><dd>{{ $idTypes[$applicant['id_type'] ?? ''] ?? '—' }}</dd></div>
                                        <div><dt>Billing proof</dt><dd>{{ collect($applicant['proof_of_billing_types'] ?? [$applicant['proof_of_billing_type'] ?? null])->filter()->map(fn ($type) => ucfirst($type))->implode(', ') ?: '—' }}</dd></div>
                                    </dl>
                                    <div class="package-approvals__documents" aria-label="Submitted documents">
                                        @foreach (['id_front' => 'ID front', 'id_back' => 'ID back', 'electricity_bill' => 'Electricity bill', 'water_bill' => 'Water bill', 'proof_of_billing' => 'Proof of billing'] as $document => $label)
                                            @if (data_get($packageRequest->document_paths, $document))
                                                <button class="package-approvals__document" type="button" data-document-preview="{{ route('subscriber-package-requests.documents.preview', [$packageRequest, $document]) }}" data-document-download="{{ route('subscriber-package-requests.documents.download', [$packageRequest, $document]) }}" data-document-label="{{ $label }}">{{ $label }} <span aria-hidden="true">↗</span></button>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <p class="package-approvals__account">No additional applicant details were submitted.</p>
                                @endif
                            </section>

                            <aside class="package-approvals__review-panel" aria-label="Review actions">
                                <h3 class="package-approvals__section-title">Review</h3>
                                <div class="package-approvals__review-meta">
                                    <div><span class="package-approvals__section-title">Requested</span><span>{{ $packageRequest->created_at->format('M j, Y g:i A') }}</span></div>
                                    <div><span class="package-approvals__section-title">Reviewed by</span><span>{{ $packageRequest->reviewer?->display_name ?? 'Not reviewed' }}</span></div>
                                </div>
                                @if ($packageRequest->status === 'pending')
                                    <div class="package-approvals__actions">
                                        <form method="POST" action="{{ route('subscriber-package-requests.approve', $packageRequest) }}">
                                            @csrf
                                            <x-filament::button size="sm" color="success" type="submit">Approve and assign</x-filament::button>
                                        </form>
                                        <form class="package-approvals__reject-form" method="POST" action="{{ route('subscriber-package-requests.reject', $packageRequest) }}">
                                            @csrf
                                            <p class="package-approvals__reject-title">Select missing requirements to reject</p>
                                            <details class="package-approvals__reason-dropdown">
                                                <summary>Select one or more requirements</summary>
                                                <div class="package-approvals__reason-list">
                                                    @foreach ($rejectionReasons as $key => $label)
                                                        <label class="package-approvals__reject-reason"><input type="checkbox" name="rejection_reasons[]" value="{{ $key }}"> <span>{{ $label }}</span></label>
                                                    @endforeach
                                                </div>
                                            </details>
                                            <textarea name="rejection_notes" rows="2" maxlength="2000" placeholder="Additional details (required for Other)"></textarea>
                                            <x-filament::button size="sm" color="danger" type="submit">Reject application</x-filament::button>
                                        </form>
                                    </div>
                                @else
                                    <p class="package-approvals__reviewed">Reviewed {{ $packageRequest->reviewed_at?->format('M j, Y g:i A') ?? '—' }}</p>
                                    @if ($packageRequest->rejection_reasons)
                                        <p class="package-approvals__reviewed"><strong>Requirements to address:</strong> {{ implode('; ', $packageRequest->rejection_reasons) }}</p>
                                        @if ($packageRequest->rejection_notes)<p class="package-approvals__reviewed">{{ $packageRequest->rejection_notes }}</p>@endif
                                    @endif
                                @endif
                            </aside>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="package-approvals__pagination">{{ $requests->links() }}</div>
        @endif
    </div>
    <dialog class="package-approvals__preview" id="package-document-preview" aria-label="Document preview">
        <div class="package-approvals__preview-head"><span id="package-document-preview-title">Document preview</span><button class="package-approvals__preview-close" type="button" data-preview-close aria-label="Close preview">×</button></div>
        <iframe class="package-approvals__preview-frame" id="package-document-preview-frame" title="Uploaded document preview"></iframe>
        <div class="package-approvals__preview-foot"><a class="package-approvals__document" id="package-document-download" href="#" download>Download file</a></div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('package-document-preview');
            const frame = document.getElementById('package-document-preview-frame');
            const title = document.getElementById('package-document-preview-title');
            const download = document.getElementById('package-document-download');
            if (!dialog || dialog.dataset.bound) return;
            dialog.dataset.bound = 'true';

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-document-preview]');
                if (trigger) {
                    event.preventDefault();
                    title.textContent = trigger.dataset.documentLabel || 'Document preview';
                    frame.src = trigger.dataset.documentPreview;
                    download.href = trigger.dataset.documentDownload;
                    dialog.showModal();
                    return;
                }
                if (event.target.closest('[data-preview-close]')) dialog.close();
            });

            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('close', () => {
                frame.src = 'about:blank';
                download.href = '#';
            });
        })();
    </script>
</x-filament-panels::page>
