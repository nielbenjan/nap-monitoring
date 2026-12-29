@extends('subscriber.layout')
@section('title', 'Billing and invoices')
@section('content')
<main>
    <div class="heading"><div><span class="eyebrow">Account billing</span><h1>Billing &amp; invoices</h1><p>Review invoice amounts, billing periods, due dates, and service status history.</p></div></div>

    @if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    @php($payableInvoice = $invoices->first(fn ($invoice) => (float) $invoice->balance_due > 0 && $invoice->status !== 'cancelled'))
    @if ($payableInvoice)
        <section class="payment-overview">
            <div class="payment-main"><div class="payment-intro"><span class="payment-icon">▣</span><div><h2>Choose a payment method</h2><p>Select a channel and submit your payment reference for staff verification.</p></div></div>
                <div class="payment-group"><h3>E-wallets</h3><div class="payment-options">
                    @foreach (['gcash' => 'GCash', 'maya' => 'Maya', 'shopeepay' => 'ShopeePay', 'coins_ph' => 'Coins.ph'] as $key => $label)<label class="payment-option"><input type="radio" name="payment_channel_choice" value="{{ $key }}" form="report-payment-form" @checked($loop->first)><strong>{{ $label }}</strong>{{ $label }}</label>@endforeach
                </div></div>
                <div class="payment-group"><h3>Banking payments</h3><div class="payment-options payment-options-six">
                    @foreach (['bdo' => 'BDO', 'bpi' => 'BPI', 'metrobank' => 'Metrobank', 'pnb' => 'PNB', 'landbank' => 'LandBank', 'unionbank' => 'UnionBank'] as $key => $label)<label class="payment-option"><input type="radio" name="payment_channel_choice" value="{{ $key }}" form="report-payment-form"><strong>{{ $label }}</strong>{{ $label }}</label>@endforeach
                </div></div>
                <div class="payment-group"><h3>Other payment channels</h3><div class="payment-options payment-options-three">
                    @foreach (['qrph' => 'QR Ph', 'over_the_counter' => 'Over-the-counter', 'bank_transfer' => 'Bank transfer'] as $key => $label)<label class="payment-option"><input type="radio" name="payment_channel_choice" value="{{ $key }}" form="report-payment-form"><strong>{{ $label }}</strong>{{ $label }}</label>@endforeach
                </div></div>
            </div>
            <aside class="payment-summary"><h2>Payment summary</h2><div class="payment-summary-body"><p>Subscriber name<strong>{{ auth()->user()->display_name }}</strong></p><p>Invoice number<strong>{{ $payableInvoice->invoice_number }}</strong></p>
                @if ($payableInvoice->items->isNotEmpty())
                    <div class="payment-summary-items" aria-label="Invoice package charges">
                        @foreach ($payableInvoice->items as $item)
                            <div><span>{{ $item->description }}@if ($item->quantity > 1) · {{ $item->quantity }} billing months @endif</span><strong>₱{{ number_format((float) $item->total, 2) }}</strong></div>
                        @endforeach
                    </div>
                @elseif ($payableInvoice->package_name)
                    <p>Package<strong>{{ $payableInvoice->package_name }}{{ $payableInvoice->package_speed ? ' · '.$payableInvoice->package_speed : '' }}</strong></p>
                @endif
                <p class="payment-amount-label">Amount due</p><strong class="payment-amount">₱{{ number_format((float) $payableInvoice->balance_due, 2) }}</strong><p class="payment-note">Your payment will be reflected after staff verifies the payment reference.</p>
                <form id="report-payment-form" method="POST" action="{{ route('subscriber.billing.payment.report', $payableInvoice) }}">@csrf
                    <input type="hidden" name="payment_channel" id="selected-payment-channel" value="gcash">
                    <label class="payment-reference-label" for="payment-reference">Payment reference</label><input id="payment-reference" name="reference_number" maxlength="255" required placeholder="Enter the reference number">
                    <button class="button primary" type="submit">Submit payment for verification</button>
                </form>
            </div></aside>
        </section>
    @endif

    <section class="card" aria-labelledby="invoice-history-heading">
        <div class="card-head"><h2 id="invoice-history-heading">Invoice history</h2></div>
        <div class="card-body" style="overflow-x:auto">
            @if ($invoices->isEmpty())
                <p>No invoices are available yet. Your invoices will appear here when they are issued.</p>
            @else
                <table style="width:100%;border-collapse:collapse;min-width:760px">
                    <thead><tr><th style="text-align:left;padding:.75rem">Invoice</th><th style="text-align:left;padding:.75rem">Billing period</th><th style="text-align:left;padding:.75rem">Issued</th><th style="text-align:left;padding:.75rem">Pay by</th><th style="text-align:right;padding:.75rem">Amount</th><th style="text-align:left;padding:.75rem">Status</th></tr></thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            @php($isOverdue = ! in_array($invoice->status, ['paid', 'cancelled']) && $invoice->due_date?->lt(today()))
                            <tr style="border-top:1px solid var(--line)">
                                <td style="padding:.75rem"><strong>{{ $invoice->invoice_number }}</strong><br><small>{{ $invoice->package_name }} · {{ $invoice->package_speed }}</small>@if ($invoice->items->isNotEmpty())<br><small>{{ $invoice->items->pluck('description')->join(', ') }}</small>@endif</td>
                                <td style="padding:.75rem">{{ $invoice->billing_period_start?->format('M j, Y') ?? '—' }} – {{ $invoice->billing_period_end?->format('M j, Y') ?? '—' }}</td>
                                <td style="padding:.75rem">{{ $invoice->invoice_date?->format('M j, Y') ?? '—' }}</td>
                                <td style="padding:.75rem;{{ $isOverdue ? 'color:#bd394d;font-weight:700' : '' }}">{{ $invoice->due_date?->format('M j, Y') ?? '—' }}{{ $isOverdue ? ' · Overdue' : '' }}</td>
                                <td style="padding:.75rem;text-align:right">₱{{ number_format((float) $invoice->balance_due, 2) }}</td>
                                <td style="padding:.75rem">{{ $invoice->status === 'paid' ? 'Paid' : ($invoice->status === 'cancelled' ? 'Cancelled' : ($isOverdue ? 'Overdue' : ucfirst($invoice->status))) }}
                                    @foreach ($invoice->payments->where('status', 'completed') as $payment)
                                        <br><small>Paid ₱{{ number_format((float) $payment->amount, 2) }} on {{ $payment->payment_date->format('M j, Y') }}@if ($payment->created_at) · recorded {{ $payment->created_at->copy()->timezone('Asia/Manila')->format('g:i A T') }}@endif</small>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>

    <section class="card" style="margin-top:1rem" aria-labelledby="connection-history-heading">
        <div class="card-head"><h2 id="connection-history-heading">Connection status history</h2></div>
        <div class="card-body">
            @if ($statusHistories->isEmpty())
                <p>No connection status changes have been recorded.</p>
            @else
                <div style="display:grid;gap:.75rem">
                    @foreach ($statusHistories as $history)
                        <div style="display:flex;justify-content:space-between;gap:1rem;border-bottom:1px solid var(--line);padding:.5rem 0">
                            <span>{{ $history->from_status ? ucfirst(strtolower($history->from_status)).' → ' : '' }}<strong>{{ ucfirst(strtolower($history->to_status)) }}</strong></span>
                            <time datetime="{{ $history->changed_at->copy()->timezone('Asia/Manila')->toIso8601String() }}">{{ $history->changed_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A T') }}</time>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</main>
<script>
    document.querySelectorAll('input[name="payment_channel_choice"]').forEach((input) => input.addEventListener('change', () => {
        document.getElementById('selected-payment-channel').value = input.value;
    }));
</script>
<style>
    .payment-overview{display:grid;grid-template-columns:minmax(0,1fr) 22rem;gap:1rem;margin:0 0 1rem;color:#10265f}.payment-main,.payment-summary{overflow:hidden;border:1px solid #cbd7f1;border-radius:1rem;background:#fff}.payment-main{padding:1rem 1.2rem}.payment-intro{display:flex;align-items:center;gap:1rem;margin-bottom:1rem}.payment-intro h2,.payment-summary h2{margin:0;font-size:1.3rem}.payment-intro p{margin:.25rem 0;color:#34466e}.payment-icon{display:grid;width:3.3rem;height:3.3rem;place-items:center;border-radius:50%;background:#10265f;color:#fff;font-size:1.5rem}.payment-group{margin-top:.9rem}.payment-group h3{margin:0 0 .55rem;padding:.55rem .8rem;border-radius:.6rem;background:#dbe7ff;font-size:1rem}.payment-options{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem}.payment-options-six{grid-template-columns:repeat(6,minmax(0,1fr))}.payment-options-three{grid-template-columns:repeat(3,minmax(0,1fr))}.payment-option{position:relative;display:flex;min-height:6rem;align-items:center;justify-content:center;flex-direction:column;gap:.25rem;padding:.5rem;border:1px solid #cbd7f1;border-radius:.7rem;text-align:center;font-size:.75rem;cursor:pointer}.payment-option:has(input:checked){border:2px solid #2563eb;background:#f1f6ff}.payment-option input{position:absolute;top:.45rem;left:.45rem;accent-color:#2563eb}.payment-option strong{color:#1555be;font-size:1rem}.payment-summary h2{padding:1rem 1.2rem;background:#10265f;color:#fff}.payment-summary-body{padding:1rem 1.2rem}.payment-summary-body>p{margin:0 0 1rem;color:#34466e}.payment-summary-body>p strong{display:block;margin-top:.2rem;color:#10265f}.payment-summary-items{display:grid;gap:.4rem;margin:-.35rem 0 1rem;padding:.65rem;border:1px solid #dbe4f5;border-radius:.65rem;background:#f7f9fd}.payment-summary-items>div{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;color:#34466e;font-size:.72rem;line-height:1.45}.payment-summary-items>div strong{flex:0 0 auto;color:#10265f;font-size:.72rem;white-space:nowrap}.payment-amount-label{text-align:center;color:#718198!important}.payment-summary-body .payment-amount{display:block;margin:-.5rem 0 1rem;text-align:center;color:#123b98;font-size:2rem}.payment-note{padding:.8rem;border-radius:.7rem;background:#e5efff;font-size:.85rem;line-height:1.5}.payment-reference-label{display:block;margin:1rem 0 .35rem;font-size:.75rem;font-weight:700}.payment-summary input[name="reference_number"]{width:100%;min-height:2.5rem;padding:.6rem;border:1px solid #cbd7f1;border-radius:.5rem}.payment-summary form button{width:100%;margin-top:.75rem}@media(max-width:900px){.payment-overview{grid-template-columns:1fr}.payment-options-six{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:520px){.payment-main{padding:.75rem}.payment-options,.payment-options-six{grid-template-columns:repeat(2,minmax(0,1fr))}.payment-options-three{grid-template-columns:1fr}.payment-intro h2{font-size:1.1rem}}
</style>
@endsection
