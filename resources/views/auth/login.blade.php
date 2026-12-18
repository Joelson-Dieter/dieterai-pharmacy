<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign In | Dieterai Pharmacy</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            background: #F3F6FA;
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-box {
            width: 100%;
            max-width: 410px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 8px 30px rgba(30, 50, 90, 0.06);
        }

        .login-brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo {
            width: 52px;
            height: 52px;
            margin: 0 auto 13px;
            border-radius: 12px;
            background: #1034A6;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            font-weight: 800;
        }

        .login-title {
            color: #263449;
            font-size: 21px;
            font-weight: 750;
        }

        .login-subtitle {
            color: #718096;
            font-size: 13px;
            margin-top: 5px;
        }

        .login-field {
            margin-bottom: 18px;
        }

        .login-label {
            display: block;
            color: #34445A;
            font-size: 13px;
            font-weight: 650;
            margin-bottom: 7px;
        }

        .login-input {
            width: 100%;
            height: 44px;
            border: 1px solid #D8E0EA;
            border-radius: 7px;
            padding: 10px 12px;
            color: #263449;
            font-size: 13px;
            outline: none;
            background: white;
        }

        .login-input:focus {
            border-color: #1034A6;
            box-shadow: 0 0 0 3px rgba(16, 52, 166, 0.08);
        }

        .login-button {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 7px;
            background: #1034A6;
            color: white;
            font-size: 14px;
            font-weight: 700;
            transition: background 0.2s ease;
        }

        .login-button:hover {
            background: #0B277E;
        }

        .login-error {
            color: #B91C1C;
            font-size: 12px;
            margin-top: 5px;
        }

        .login-alert {
            padding: 11px 13px;
            margin-bottom: 18px;
            border-radius: 7px;
            background: #FEE2E2;
            color: #991B1B;
            font-size: 13px;
        }

        .login-success {
            padding: 11px 13px;
            margin-bottom: 18px;
            border-radius: 7px;
            background: #DCFCE7;
            color: #166534;
            font-size: 13px;
        }

        .login-footer {
            margin-top: 25px;
            padding-top: 18px;
            border-top: 1px solid #E2E8F0;
            text-align: center;
            color: #94A3B8;
            font-size: 11px;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #526174;
            margin-bottom: 20px;
        }

        .remember-row input {
            accent-color: #1034A6;
        }

        @media (max-width: 480px) {
            .login-wrapper {
                padding: 15px;
            }

            .login-box {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-box">

        <div class="login-brand">
            <div class="login-logo">D</div>

            <div class="login-title">
                Dieterai Pharmacy
            </div>

            <div class="login-subtitle">
                Pharmacy Management System
            </div>
        </div>

        @if (session('success'))
            <div class="login-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="login-alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="login-field">
                <label for="email" class="login-label">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="login-input"
                    placeholder="Enter your email address"
                    autocomplete="username"
                    required
                    autofocus
                >

                @error('email')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="login-field">
                <label for="password" class="login-label">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="login-input"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

                @error('password')
                    <div class="login-error">{{ $message }}</div>
                @enderror
            </div>

            <label class="remember-row">
                <input type="checkbox" name="remember" value="1">
                Remember me
            </label>

            <button type="submit" class="login-button">
                Sign In
            </button>
        </form>

        <div class="login-footer">
            &copy; {{ date('Y') }} Dieterai Pharmacy Management System
        </div>

    </div>

</div>

</body>
</html>
