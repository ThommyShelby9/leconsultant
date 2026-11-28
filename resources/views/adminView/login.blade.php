<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Administration — Le Consultant</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body style="background:#0b1f5c;min-height:100vh;display:grid;place-items:center;padding:20px">
    @include('includes.flash')
    <div class="card" style="width:100%;max-width:420px;padding:32px">
        <img src="{{ asset('assets/img/Logoconsultant%201.png') }}" alt="Le Consultant" style="height:40px;margin-bottom:18px">
        <h1 style="font-size:1.4rem">Administration</h1>
        @if ($errors->any())<div class="notice notice-error" style="margin:12px 0">{{ $errors->first() }}</div>@endif
        <form class="form-grid" method="POST" action="{{ route('admin.login.store') }}" style="margin-top:14px">
            @csrf
            <div class="field"><label for="email">Adresse e-mail</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
            <div class="field"><label for="password">Mot de passe</label><input class="input" id="password" name="password" type="password" required autocomplete="current-password"></div>
            <button class="btn btn-primary btn-block" type="submit">Se connecter</button>
        </form>
    </div>
</body>
</html>
