@extends('emails.layout')

@section('title', 'License activity')

@section('content')
    <p>License activity was detected for <strong>{{ $license->customer_email }}</strong>.</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;font-size:14px;">
        <tr>
            <td style="padding:6px 0;color:#64748b;">Event</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $event }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">License</td>
            <td style="padding:6px 0;font-family:monospace;font-weight:bold;">{{ $license->license_key }}</td>
        </tr>
        <tr>
            <td style="padding:6px 0;color:#64748b;">Plan</td>
            <td style="padding:6px 0;font-weight:bold;">{{ $plan?->name ?? '—' }}</td>
        </tr>
        @foreach ($details as $key => $value)
            @if (is_scalar($value))
                <tr>
                    <td style="padding:6px 0;color:#64748b;">{{ ucfirst(str_replace('_', ' ', (string) $key)) }}</td>
                    <td style="padding:6px 0;font-weight:bold;">{{ $value }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    <p><a href="{{ $adminUrl }}" style="color:#068fff;">Open the license in Admin</a></p>
@endsection
