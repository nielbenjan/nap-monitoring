@extends('subscriber.layout')
@section('title', 'Packages')
@section('content')
<main>
    @if (session('success'))<div class="notice">{{ session('success') }}</div>@endif
    @if (session('info'))<div class="notice">{{ session('info') }}</div>@endif
    @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif

    <div class="heading">
        <div>
            <span class="eyebrow">Internet service</span>
            <h1>Available packages</h1>
            <p>Browse all available packages, including newly added plans, and request a change. It takes effect after an administrator or authorized staff member approves it.</p>
        </div>
    </div>

    @if ($pendingPackageRequest)
        <div class="notice" role="status">Your request for {{ $pendingPackageRequest->package?->name }} is waiting for admin or staff verification.</div>
    @elseif ($latestPackageRequest?->status === 'rejected')
        <div class="notice error" role="status">
            <strong>Your request for {{ $latestPackageRequest->package?->name }} needs updates.</strong>
            <ul style="margin:.45rem 0 0;padding-left:1.2rem">
                @foreach (($latestPackageRequest->rejection_reasons ?? []) as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
            @if ($latestPackageRequest->rejection_notes)
                <p style="margin:.45rem 0 0">Reviewer note: {{ $latestPackageRequest->rejection_notes }}</p>
            @endif
            <p style="margin:.45rem 0 0">Submitted {{ $latestPackageRequest->created_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A T') }}@if ($latestPackageRequest->reviewed_at) · reviewed {{ $latestPackageRequest->reviewed_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A T') }}@endif</p>
            <p style="margin:.45rem 0 0">Correct the listed items, replace unclear documents if needed, and submit the request again for review.</p>
            @if ($latestPackageRequest->package && $packages->contains('package_id', $latestPackageRequest->package_id))
                <button class="button primary" style="margin-top:.7rem" type="button" data-package-choice="{{ $latestPackageRequest->package_id }}">Update and resubmit request</button>
            @endif
        </div>
    @endif

    @if ($packages->isEmpty())
        <section class="card card-body">
            <h2>No packages available</h2>
            <p class="muted">There are no other active packages available right now. Please check back later or contact the network team.</p>
        </section>
    @else
        <section class="package-grid">
            @foreach ($packages as $package)
                <article class="card package">
                    <h3>{{ $package->name }}</h3>
                    <div class="speed">{{ $package->speed }}</div>
                    <div class="price">₱{{ number_format((float) $package->price, 2) }} <span class="muted" style="font-size:10px;font-weight:500">/ month</span></div>
                    <p>{{ $package->description ?: 'Reliable internet service for your connected home or business.' }}</p>
                    <button class="button {{ $pendingPackageRequest ? '' : 'primary' }}" type="button" data-package-choice="{{ $package->package_id }}" @disabled($pendingPackageRequest)>
                        {{ $pendingPackageRequest ? 'Request pending' : ($subscriber->package_id ? 'Request this package' : 'Choose this package') }}
                    </button>
                </article>
            @endforeach
        </section>

        @if (! $pendingPackageRequest)
            <dialog class="package-application-dialog" id="package-application-dialog" @if ($errors->any()) data-show-on-load @endif>
            <section class="card package-application-card">
                <div class="card-head"><h2>Package application</h2><button class="package-application-close" type="button" aria-label="Close application">&times;</button></div>
                <form class="card-body" method="POST" action="{{ route('subscriber.package.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    <p class="muted">Complete your details and upload clear images of both sides of your ID. Add a recent electricity bill, water bill, or both. Your documents are kept private and reviewed by authorized staff.</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="package_id">Requested package *</label>
                            <select id="package_id" name="package_id" required>
                                <option value="">Select a package</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->package_id }}" @selected(old('package_id', $latestPackageRequest?->status === 'rejected' ? $latestPackageRequest->package_id : '') === $package->package_id)>{{ $package->name }} · {{ $package->speed }} · ₱{{ number_format((float) $package->price, 2) }}/month</option>
                                @endforeach
                            </select>
                            @error('package_id')<small class="muted">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="birthdate">Birthdate *</label>
                            <input id="birthdate" name="birthdate" type="date" max="{{ now()->subDay()->toDateString() }}" value="{{ old('birthdate', data_get($savedApplicationDetails, 'birthdate')) }}" required>
                            @error('birthdate')<small class="muted">{{ $message }}</small>@enderror
                        </div>
                        <div class="field"><label for="first_name">First name *</label><input id="first_name" name="first_name" maxlength="32" value="{{ old('first_name', data_get($savedApplicationDetails, 'first_name', $subscriber->first_name)) }}" required>@error('first_name')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="middle_name">Middle name</label><input id="middle_name" name="middle_name" maxlength="32" value="{{ old('middle_name', data_get($savedApplicationDetails, 'middle_name', $subscriber->middle_name)) }}"></div>
                        <div class="field"><label for="last_name">Last name *</label><input id="last_name" name="last_name" maxlength="32" value="{{ old('last_name', data_get($savedApplicationDetails, 'last_name', $subscriber->last_name)) }}" required>@error('last_name')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="phone">Phone number *</label><input id="phone" name="phone" type="text" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" data-numeric-only value="{{ old('phone', data_get($savedApplicationDetails, 'phone', $subscriber->subscriber_phone)) }}" required><small class="muted">Enter exactly 11 digits.</small>@error('phone')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="email">Email address *</label><input id="email" name="email" type="email" maxlength="100" autocomplete="email" value="{{ old('email', data_get($savedApplicationDetails, 'email', $subscriber->subscriber_email ?: auth()->user()->email)) }}" required>@error('email')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="current_address">Current address *</label><textarea id="current_address" name="current_address" maxlength="255" required>{{ old('current_address', data_get($savedApplicationDetails, 'current_address', $subscriber->subscriber_address)) }}</textarea>@error('current_address')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="permanent_address">Permanent address <span class="muted">(optional if same as current)</span></label><textarea id="permanent_address" name="permanent_address" maxlength="255">{{ old('permanent_address', data_get($savedApplicationDetails, 'permanent_address')) }}</textarea>@error('permanent_address')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="id_type">Government-issued ID *</label><select id="id_type" name="id_type" required><option value="">Select ID type</option>@foreach ($idTypes as $key => $label)<option value="{{ $key }}" @selected(old('id_type', data_get($savedApplicationDetails, 'id_type')) === $key)>{{ $label }}</option>@endforeach</select>@error('id_type')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="id_front">ID front image (JPG, PNG, WebP; max 5 MB)</label>@if (!empty($savedRequirementPaths['id_front']))<p class="muted">Saved document: <a href="{{ route('subscriber.requirements.preview', 'id_front') }}" target="_blank" rel="noopener">View current ID front</a>. Upload a new file to replace it.</p>@endif<input id="id_front" name="id_front" type="file" accept="image/jpeg,image/png,image/webp">@error('id_front')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="id_back">ID back image (JPG, PNG, WebP; max 5 MB)</label>@if (!empty($savedRequirementPaths['id_back']))<p class="muted">Saved document: <a href="{{ route('subscriber.requirements.preview', 'id_back') }}" target="_blank" rel="noopener">View current ID back</a>. Upload a new file to replace it.</p>@endif<input id="id_back" name="id_back" type="file" accept="image/jpeg,image/png,image/webp">@error('id_back')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="electricity_bill">Electricity bill (image or PDF; max 8 MB)</label>@if (!empty($savedRequirementPaths['electricity_bill']))<p class="muted">Saved document: <a href="{{ route('subscriber.requirements.preview', 'electricity_bill') }}" target="_blank" rel="noopener">View electricity bill</a>. Upload a new file to replace it.</p>@endif<input id="electricity_bill" name="electricity_bill" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">@error('electricity_bill')<small class="muted">{{ $message }}</small>@enderror</div>
                        <div class="field"><label for="water_bill">Water bill (image or PDF; max 8 MB)</label>@if (!empty($savedRequirementPaths['water_bill']))<p class="muted">Saved document: <a href="{{ route('subscriber.requirements.preview', 'water_bill') }}" target="_blank" rel="noopener">View water bill</a>. Upload a new file to replace it.</p>@endif<input id="water_bill" name="water_bill" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">@error('water_bill')<small class="muted">{{ $message }}</small>@enderror</div>
                        @if (!empty($savedRequirementPaths['proof_of_billing']) && empty($savedRequirementPaths['electricity_bill']) && empty($savedRequirementPaths['water_bill']))<div class="field"><span class="muted">Previously saved bill:</span> <a href="{{ route('subscriber.requirements.preview', 'proof_of_billing') }}" target="_blank" rel="noopener">View current proof of billing</a></div>@endif
                        @error('billing_documents')<div class="notice error">{{ $message }}</div>@enderror
                    </div>
                    @error('rejection_reasons')<div class="notice error">{{ $message }}</div>@enderror
                    <div class="actions"><button class="button primary" type="submit">Submit application for review</button></div>
                </form>
            </section>
            </dialog>
        @endif
    @endif
</main>
<script>
    document.querySelectorAll('[data-numeric-only]').forEach((input) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 11);
        });
    });

    const applicationDialog = document.getElementById('package-application-dialog');
    if (applicationDialog?.hasAttribute('data-show-on-load')) applicationDialog.showModal();

    document.querySelectorAll('[data-package-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const packageSelect = document.getElementById('package_id');
            if (!packageSelect) return;
            packageSelect.value = button.dataset.packageChoice;
            const dialog = applicationDialog;
            if (dialog && !dialog.open) dialog.showModal();
            packageSelect.focus({ preventScroll: true });
        });
    });

    document.querySelector('.package-application-dialog')?.addEventListener('click', (event) => {
        if (event.target === event.currentTarget) event.currentTarget.close();
    });
    document.querySelector('.package-application-close')?.addEventListener('click', () => applicationDialog?.close());
</script>
<style>
    .package-application-dialog {
        position: fixed;
        inset: 0;
        margin: auto;
        width: min(96vw, 1200px);
        max-width: none;
        max-height: 94vh;
        padding: 0;
        border: 1px solid #d8e2f0;
        border-radius: 12px;
        color: inherit;
        background: #fff;
        box-shadow: 0 24px 70px rgb(15 23 42 / 28%);
        overflow: auto;
    }
    .package-application-dialog::backdrop { background: rgb(15 23 42 / 55%); }
    .package-application-card { margin: 0; }
    .package-application-dialog .card-head { position: sticky; top: 0; z-index: 1; background: var(--white, #fff); }
    .package-application-close { display: grid; width: 2rem; height: 2rem; place-items: center; border: 1px solid var(--line, #d8e2f0); border-radius: 50%; background: transparent; color: inherit; font-size: 1.35rem; line-height: 1; cursor: pointer; }
    @media (max-width: 640px) {
        .package-application-dialog { width: calc(100vw - 16px); max-height: 96vh; border-radius: 9px; }
        .package-application-dialog .form-grid { grid-template-columns: 1fr; }
    }
</style>
@endsection
