<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify admin sign in</title>
    <style>
        body { margin: 0; min-height: 100vh; padding: 24px; box-sizing: border-box; background: #f3f4f6; font-family: Arial, sans-serif; color: #111827; }
        main { width: min(100%, 420px); margin: 96px auto 0; padding: 32px; box-sizing: border-box; background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0, 0, 0, .12); }
        h1 { margin: 0; font-size: 22px; }
        p { color: #4b5563; line-height: 1.5; }
        label { display: block; margin: 24px 0 8px; font-weight: 600; }
        input { width: 100%; box-sizing: border-box; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 18px; letter-spacing: 4px; }
        button { width: 100%; margin-top: 20px; padding: 12px; border: 0; border-radius: 8px; background: #d97706; color: #fff; font-weight: 700; cursor: pointer; }
        .error { color: #dc2626; font-size: 14px; }
    </style>
</head>
<body>
    <main>
        <h1>Verify your admin sign in</h1>
        <p>Enter the 6-digit code sent to your Google account email.</p>
        <form method="POST" action="{{ route('admin.auth.google.verify.submit') }}">
            @csrf
            <label for="code">Verification code</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
            @error('code')<p class="error">{{ $message }}</p>@enderror
            <button type="submit">Continue</button>
        </form>
    </main>
</body>
</html>
