@extends('subscriber.layout')
@section('title', 'Overview')
@section('content')
<main>
    @if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
    <div class="heading"><div><span class="eyebrow">Subscriber account</span><h1>Welcome, {{ $subscriber->display_name }}</h1><p>View your service request, package, and connection details.</p></div><a class="button primary" href="{{ route('subscriber.packages') }}">Browse packages</a></div>
    @if($application?->status === 'APPROVED')<div class="notice" role="status">Your subscription application was approved. The network team will connect your service after installation is confirmed.</div>
    @elseif(in_array($application?->status, ['PENDING', 'UNDER_REVIEW'], true))<div class="notice" role="status">Your subscription application is {{ $application->status === 'UNDER_REVIEW' ? 'under review' : 'awaiting review' }}. We will update this page when it has been reviewed.</div>
    @elseif($subscriber->status === 'INACTIVE')<div class="notice" role="status">Your service is awaiting activation. It will be connected after the network team confirms your installation.</div>@endif
    <section class="stats-grid" aria-label="Account summary">
        <article class="card stat"><span>Service status</span><strong>{{ ucfirst(strtolower($subscriber->status)) }}</strong><small>{{ $subscriber->status === 'ACTIVE' ? 'Your connection is active.' : ($application?->status === 'APPROVED' ? 'Application approved; service activation is pending.' : 'Status set by the network team.') }}</small></article>
        <article class="card stat"><span>{{ $subscriber->package ? 'Current package' : ($application?->status === 'APPROVED' ? 'Approved package' : 'Current package') }}</span><strong>{{ $subscriber->package?->name ?? ($application?->status === 'APPROVED' ? $application->plan : 'Not selected') }}</strong><small>{{ $subscriber->package?->speed ?? ($application?->status === 'APPROVED' ? 'Approved and awaiting service activation' : 'Choose an available package') }}</small></article>
        <article class="card stat"><span>Account number</span><strong>{{ $subscriber->account_no ?? 'Pending' }}</strong><small>Assigned during service activation</small></article>
    </section>
</main>
@endsection
