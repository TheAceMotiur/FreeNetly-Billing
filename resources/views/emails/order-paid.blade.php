@extends('emails.layout')

@section('title', 'Your license is ready')

@section('content')
    <p>Hello {{ $order->customer_name }},</p>
    <p>Your payment for order <strong>{{ $order->order_number }}</strong> is complete. Your license is ready.</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;font-size:14px;">
        <tr>
            <td style="padding:6px 0;color:#64748b;">Plan</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $plan->name }} ({{ \App\Models\Plan::cycleLabel($order->billing_cycle) }})</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">License key</td>
            <td style="padding:6px 0;font-family:monospace;font-weight:bold;">{{ $license?->license_key ?? '—' }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">Expires</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $license?->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">Server IP limit</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $license?->max_ips ?? $plan->max_ips }}</td>
        </tr>
    </table>

    <p>
        <a href="{{ $orderUrl }}" style="color:#068fff;">Open your order</a>
        &nbsp;·&nbsp;
        <a href="{{ $accountUrl }}" style="color:#068fff;">Open your account</a>
    </p>
    <p style="font-size:13px;color:#64748b;">
        Need help? Read the install guide at <a href="{{ $installUrl }}" style="color:#068fff;">{{ $installUrl }}</a>
        or open a support ticket from your account.
    </p>
@endsection
