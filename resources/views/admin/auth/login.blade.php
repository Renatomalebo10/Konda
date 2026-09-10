<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-deep-900 via-deep-800 to-konda-950 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <img src="{{ asset('images/konda-logo.png') }}" alt="KONDA" class="h-20 w-auto mx-auto rounded-xl shadow-lg object-contain mb-4">
            <h1 class="text-3xl font-bold text-white">KONDA</h1>
            <p class="text-slate-400 mt-1">Plataforma de Gestão de Ocorrências Públicas</p>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <h2 class="text-xl font-semibold text-slate-800 mb-6 text-center">Acesso Administrativo</h2>

            @if($errors->any())
                <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
                    @foreach($errors->all() as $erro)
                        <div>{{ $erro }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">E-mail</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="input" placeholder="admin@konda.ao">
                </div>
                <div>
                    <label for="password" class="label">Senha</label>
                    <input id="password" type="password" name="password" required
                           class="input" placeholder="••••••••">
                </div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-konda-600 focus:ring-konda-500">
                        Lembrar-me
                    </label>
                </div>
                <button type="submit" class="btn-primary w-full py-3">Entrar no sistema</button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-400">
                <p>Credenciais de demonstração:</p>
                <p class="mt-1"><strong>admin@konda.ao</strong> / <strong>admin123</strong></p>
            </div>
        </div>

        <div class="mt-8 text-center text-slate-500 text-xs">
            © {{ date('Y') }} KONDA — Gestão Inteligente de Ocorrências Públicas
        </div>
    </div>
</body>
</html>
