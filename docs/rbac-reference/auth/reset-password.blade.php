@extends('emails.layouts.auth', ['subject' => $subject])

@section('content')
    <h1 style="margin: 0 0 12px; font-size: 24px; line-height: 1.25; color: #111827;">{{ $subject }}</h1>
    <p style="margin: 0 0 14px; font-size: 15px; line-height: 1.7; color: #4b5563;">We received a request to reset your password.</p>
    <p style="margin: 0 0 24px; font-size: 15px; line-height: 1.7; color: #4b5563;">Use this OTP to reset your password:</p>

    <div style="margin: 0 0 24px; padding: 20px 24px; background: #f9fafb; border: 1px solid #d1d5db; text-align: center;">
        <div style="font-size: 11px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px;">Password reset code</div>
        <div style="margin-top: 8px; font-size: 34px; line-height: 1; font-weight: 800; color: #111827; letter-spacing: 8px;">{{ $otp }}</div>
    </div>

    <p style="margin: 0; font-size: 14px; line-height: 1.7; color: #6b7280;">This OTP will expire in {{ $expiresInMinutes }} minutes.</p>
@endsection
