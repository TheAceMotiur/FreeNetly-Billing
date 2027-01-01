@extends('emails.layout')

@section('title', match ($type) {
    'expiry_7', 'expiry_3', 'expiry_1' => 'Your license ends soon',
    'expired' => 'Your license has expired',
    'payment_failed' => 'Payment failed',
    default => 'License notice',
})

@section('content')
    <p>Hello {{ $license->order?->customer_name ?: 'there' }},</p>

    @if (in_array($type, ['expiry_7', 'expiry_3', 'expiry_1'], true))
        <p>Your OneNetly license for <strong>{{ $plan?->name ?? 'your plan' }}</strong> ends on <strong>{{ $license->expires_at?->format('Y-m-d') }}</strong>.</p>
        <p>Renew now so the panel does not lock after the end date.</p>
    @elseif ($type === 'expired')
        <p>Your OneNetly license ended on <strong>{{ $license->expires_at?->format('Y-m-d') }}</strong>. The panel locks after the grace period until you renew.</p>
    @elseif ($type === 'payment_failed')
        <p>Polar could not complete the renewal payment for your OneNetly license. The subscription status is <strong>{{ $extra['status'] ?? 'past due' }}</strong>.</p>
        <p>Update your payment method in the customer portal to keep the license active.</p>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;font-size:14px;">
        <tr>
            <td style="padding:6px 0;color:#64748b;">Plan</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $plan?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">License key</td>
            <td style="padding:6px 0;font-family:monospace;font-weight:bold;">{{ $license->license_key }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">Ends</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
        </tr>
    </table>

    <p>
        <a href="{{ $type === 'payment_failed' ? $billingUrl : $pricingUrl }}" style="color:#068fff;">{{ $type === 'payment_failed' ? 'Open billing' : 'Renew license' }}</a>
        &nbsp;·&nbsp;
        <a href="{{ $billingUrl }}" style="color:#068fff;">Open your account</a>
    </p>
@endsection
