<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk &mdash; Katalog Kantor</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/katalog.css') }}">
</head>
<body>
<div class="auth-wrap">
    <main class="auth-card">
        <div class="auth-brand">Katalog Kantor</div>
        <p class="auth-sub">Masuk untuk melihat data peralatan kantor.</p>

        <div class="alert alert-danger mb-3" role="alert" data-login-error hidden></div>

        <form data-login-form>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="nama@kantor.com"
                    required
                    autofocus
                >
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Kata sandi</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </form>

        <p class="form-text mt-4 mb-0">
            Akun demo: <code>admin@kantor.com</code> atau <code>viewer@kantor.com</code>, kata sandi <code>password</code>.
        </p>
    </main>
</div>

<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
