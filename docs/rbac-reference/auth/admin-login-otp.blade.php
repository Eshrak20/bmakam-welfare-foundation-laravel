@extends('emails.layouts.auth', [
    'subject' => $subject,
    'brandName' => 'VELTRIX',
    'brandUrl' => 'https://veltrix.veringroup.com/',
    'brandTagline' => 'Secure administrator access',
    'footerText' => 'If you did not attempt to sign in to VELTRIX, you can safely ignore this email.',
])

@section('content')
    <div style="font-size: 12px; color: #6b7280; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase;">Admin security</div>
    <h1 style="margin: 10px 0 12px; font-size: 26px; line-height: 1.25; color: #111827;">Verify your sign in</h1>
    <p style="margin: 0 0 24px; font-size: 15px; line-height: 1.7; color: #4b5563;">Use the verification code below to complete your VELTRIX admin panel login.</p>

    <div style="margin: 0 0 24px; padding: 22px 24px; background: #f9fafb; border: 1px solid #111827; text-align: center;">
        <div style="font-size: 11px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px;">Verification code</div>
        <div style="margin-top: 10px; font-size: 36px; line-height: 1; font-weight: 800; color: #111827; letter-spacing: 8px;">{{ $otp }}</div>
    </div>

    <p style="margin: 0 0 8px; font-size: 14px; line-height: 1.7; color: #4b5563;">This code expires in <strong>{{ $expiresInMinutes }} minutes</strong>.</p>
    <p style="margin: 0; font-size: 14px; line-height: 1.7; color: #6b7280;">If you did not attempt to sign in, you can ignore this email.</p>

    <p style="margin: 28px 0 0; font-size: 14px; line-height: 1.7; color: #4b5563;">Regards,<br><strong>VELTRIX Security</strong></p>
@endsection
