<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->invoice_number }}</title>
</head>
<body style="margin:0;background:#edf1f3;color:#1b2c33;font-family:Arial,Helvetica,sans-serif;">
    @php($balanceDue = max(0, (float) $invoice->balance_due))
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;background:#edf1f3;padding:40px 16px;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:1152px;border-collapse:separate;border-spacing:0;overflow:hidden;border-radius:22px;background:#fff;">
                <tr>
                    <td colspan="2" style="padding:50px 6%;background:#0d3d4c;color:#fff;">
                        <p style="margin:0 0 42px;font-size:36px;font-weight:700;line-height:1.15;">NAP Monitoring</p>
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;color:#fff;">
                            <tr>
                                <td style="width:68%;vertical-align:bottom;">
                                    <span style="display:block;margin-bottom:10px;color:#b9d0d8;font-size:19px;">Amount due</span>
                                    <strong style="display:block;font-size:clamp(38px,7vw,68px);line-height:1.05;overflow-wrap:anywhere;">₱{{ number_format($balanceDue, 2) }}</strong>
                                </td>
                                <td align="right" style="width:32%;vertical-align:bottom;">
                                    <span style="display:block;margin-bottom:8px;color:#b9d0d8;font-size:18px;">Due date</span>
                                    <strong style="font-size:clamp(19px,3vw,30px);line-height:1.2;">{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</strong>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr><td colspan="2" style="padding:48px 6% 54px;">
                    <p style="margin:0 0 8px;font-size:24px;line-height:1.5;">Hello {{ $invoice->subscriber->display_name }},</p>
                    <p style="margin:0 0 34px;font-size:24px;line-height:1.5;">Your internet invoice is ready.</p>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:0 0 34px;font-size:17px;line-height:1.6;">
                        <tr>
                            <td style="width:26%;padding:4px 18px 4px 0;color:#5d7078;">Invoice number</td>
                            <td style="padding:4px 0;overflow-wrap:anywhere;">{{ $invoice->invoice_number }}</td>
                        </tr>
                        <tr>
                            <td style="padding:4px 18px 4px 0;color:#5d7078;">Billing period</td>
                            <td style="padding:4px 0;">{{ $invoice->billing_period_start?->format('M j, Y') ?? 'Not specified' }} to {{ $invoice->billing_period_end?->format('M j, Y') ?? 'Not specified' }}</td>
                        </tr>
                    </table>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border-top:2px solid #25363c;font-size:17px;">
                        <tbody>
                            @forelse ($invoice->items as $item)
                                <tr>
                                    <td style="padding:18px 0 4px;font-size:19px;font-weight:700;">{{ $item->description }}</td>
                                    <td align="right" style="padding:18px 0 4px;font-size:19px;white-space:nowrap;">₱{{ number_format((float) $item->total, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="padding:0 0 18px;border-bottom:1px solid #e3e9ec;color:#5d7078;">{{ $item->quantity }} × ₱{{ number_format((float) $item->unit_price, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td style="padding:18px 0 4px;font-size:19px;font-weight:700;">{{ trim(($invoice->package_name ?? 'Internet service').' '.($invoice->package_speed ?? '')) }}</td>
                                    <td align="right" style="padding:18px 0 4px;white-space:nowrap;">₱{{ number_format((float) $invoice->subtotal, 2) }}</td>
                                </tr>
                                <tr><td colspan="2" style="padding:0 0 18px;border-bottom:1px solid #e3e9ec;color:#5d7078;">1 × ₱{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if ((float) $invoice->discount > 0 || (float) $invoice->tax > 0)
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-top:16px;font-size:15px;">
                            @if ((float) $invoice->discount > 0)
                                <tr><td align="right" style="padding:5px 0;color:#5d7078;">Discount</td><td align="right" style="width:180px;padding:5px 0;">−₱{{ number_format((float) $invoice->discount, 2) }}</td></tr>
                            @endif
                            @if ((float) $invoice->tax > 0)
                                <tr><td align="right" style="padding:5px 0;color:#5d7078;">Tax</td><td align="right" style="padding:5px 0;">₱{{ number_format((float) $invoice->tax, 2) }}</td></tr>
                            @endif
                        </table>
                    @endif

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-top:22px;border-top:1px solid #dce5e9;font-size:22px;font-weight:700;">
                        <tr>
                            <td style="padding:22px 0 0;">Total</td>
                            <td align="right" style="padding:22px 0 0;white-space:nowrap;">₱{{ number_format((float) $invoice->total, 2) }}</td>
                        </tr>
                        @if ((float) $invoice->amount_paid > 0)
                            <tr>
                                <td style="padding:12px 0 0;color:#5d7078;font-size:16px;font-weight:400;">Paid</td>
                                <td align="right" style="padding:12px 0 0;color:#5d7078;font-size:16px;font-weight:400;">₱{{ number_format((float) $invoice->amount_paid, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td style="padding:10px 0 0;color:#0d3d4c;font-size:19px;">Balance due</td>
                            <td align="right" style="padding:10px 0 0;color:#0d3d4c;font-size:19px;white-space:nowrap;">₱{{ number_format($balanceDue, 2) }}</td>
                        </tr>
                    </table>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:separate;border-spacing:0;margin-top:38px;border-radius:14px;background:#edf6f8;">
                        <tr><td style="padding:20px 24px;font-size:17px;line-height:1.6;">
                            @if ($balanceDue > 0)
                                Please pay on or before <strong>{{ $invoice->due_date?->format('F j, Y') ?? 'the due date' }}</strong>. Contact the service team if you have questions about this invoice.
                            @else
                                This invoice has been paid in full. Thank you for your payment.
                            @endif
                        </td></tr>
                    </table>
                </td></tr>
            </table>
            <p style="margin:18px 0 0;color:#5d7078;font-size:14px;line-height:1.5;">© {{ now()->year }} NAP Monitoring. All rights reserved.</p>
        </td></tr>
    </table>
</body>
</html>
