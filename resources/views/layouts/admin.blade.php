<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }} — @yield('titulo', 'Admin')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-100">
<div x-data="{ sidebarAberto: false }" class="min-h-screen">
    {{-- Overlay mobile --}}
    <div x-show="sidebarAberto" x-cloak @click="sidebarAberto = false"
         class="fixed inset-0 z-20 bg-black/50 lg:hidden"></div>

    {{-- Sidebar FIXO (não desloca com a página) --}}
    <aside class="fixed inset-y-0 left-0 z-30 w-64 bg-deep-900 text-white transition-transform lg:translate-x-0 {{ request()->is('admin/login') ? 'hidden' : '' }}"
           :class="sidebarAberto ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex items-center gap-3 px-4 h-16 border-b border-deep-700 bg-deep-900">
            <img src="{{ asset('images/konda-logo.png') }}" alt="KONDA" class="h-10 w-auto rounded-lg object-contain">
            <div>
                <div class="font-bold text-lg leading-tight text-white">KONDA</div>
                <div class="text-[10px] uppercase tracking-widest text-slate-400">Gestão pública</div>
            </div>
        </div>

        <nav class="px-3 py-4 space-y-1 overflow-y-auto h-[calc(100vh-4rem)]">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10"/></svg> Dashboard
            </a>
            <a href="{{ route('admin.mapa') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.mapa*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg> Mapa
            </a>
            <a href="{{ route('admin.ocorrencias.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.ocorrencias*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg> Ocorrências
            </a>
            @can('gerir-entidades')
            <a href="{{ route('admin.entidades.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.entidades*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg> Entidades
            </a>
            @endcan
            @can('gerir-usuarios')
            <a href="{{ route('admin.usuarios.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.usuarios*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg> Usuários
            </a>
            @endcan
            @can('gerir-categorias')
            <a href="{{ route('admin.categorias.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.categorias*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg> Categorias
            </a>
            @endcan
            @can('visualizar-relatorios')
            <a href="{{ route('admin.relatorios.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.relatorios*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg> Relatórios
            </a>
            @endcan
            <a href="{{ route('admin.notificacoes.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.notificacoes*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg> Notificações
                @if(auth()->user()->notificacoesNaoLidas()->count() > 0)
                    <span class="ml-auto bg-red-500 text-white text-[10px] rounded-full px-1.5 py-0.5">{{ auth()->user()->notificacoesNaoLidas()->count() }}</span>
                @endif
            </a>
            @can('visualizar-auditoria')
            <a href="{{ route('admin.auditoria.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.auditoria*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg> Auditoria
            </a>
            @endcan
            @can('gerir-configuracoes')
            <a href="{{ route('admin.configuracoes.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors {{ request()->routeIs('admin.configuracoes*') ? 'bg-konda-600 text-white' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg> Configurações
            </a>
            @endcan

            <div class="pt-4 mt-4 border-t border-deep-700">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-3 w-full px-3 py-2.5 rounded-lg text-sm text-slate-300 hover:bg-deep-700 hover:text-white transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg> Sair
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    {{-- Conteúdo (com margem esquerda equivalente à largura do sidebar fixo) --}}
    <div class="lg:pl-64 flex flex-col min-h-screen">
        {{-- Topbar --}}
        <header class="h-16 bg-white border-b border-slate-200 flex items-center px-4 gap-4 sticky top-0 z-10">
            <button @click="sidebarAberto = !sidebarAberto" class="lg:hidden text-slate-500 p-2 rounded-lg hover:bg-slate-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="flex-1">
                <h1 class="text-lg font-semibold text-slate-800 hidden sm:block">@yield('titulo', 'Dashboard')</h1>
            </div>

            {{-- Notificações --}}
            <a href="{{ route('admin.notificacoes.index') }}" class="relative p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @if(auth()->user()->notificacoesNaoLidas()->count() > 0)
                    <span class="absolute top-0 right-0 inline-block w-2.5 h-2.5 rounded-full bg-red-500"></span>
                @endif
            </a>

            {{-- Perfil --}}
            <div class="flex items-center gap-3 pl-3 border-l border-slate-200">
                <div class="w-9 h-9 rounded-full bg-konda-600 text-white flex items-center justify-center font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="hidden sm:block">
                    <div class="text-sm font-medium text-slate-700">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-400">{{ auth()->user()->papel?->nome ?? 'Sem papel' }}{{ auth()->user()->entidade ? ' — ' . auth()->user()->entidade->nome : '' }}</div>
                </div>
            </div>
        </header>

        {{-- Conteúdo --}}
        <main class="flex-1 p-4 sm:p-6 overflow-x-hidden">
            @if(session('success'))
                <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
