@extends('layouts.admin')

@section('titulo', 'Notificações')

@section('content')
<div class="card max-w-3xl">
    <div class="card-header"><h2 class="font-semibold text-slate-800">Notificações</h2></div>
    <div class="card-body">
        @forelse($notificacoes as $n)
            <a href="{{ $n->link ?? route('admin.notificacoes.ler', $n) }}" class="block border border-slate-200 rounded-lg p-4 mb-3 hover:bg-slate-50 transition-colors {{ $n->lida_em ? 'opacity-70' : 'border-konda-300 bg-konda-50' }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="font-medium {{ $n->lida_em ? 'text-slate-500' : 'text-slate-800' }}">{{ $n->titulo }}</div>
                        <p class="text-sm text-slate-500 mt-1">{{ $n->mensagem }}</p>
                        @if($n->ocorrencia)
                            <span class="inline-flex items-center gap-1 mt-1 text-xs text-konda-600 font-medium">→ {{ $n->ocorrencia->protocolo }}</span>
                        @endif
                        @if($n->link)
                            <span class="inline-flex items-center gap-1 mt-1 ml-2 px-2 py-0.5 rounded bg-konda-600 text-white text-xs font-semibold">VER OCORRÊNCIA</span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <p class="text-center text-slate-400 py-10">Sem notificações.</p>
        @endforelse

        <div class="pt-2">{{ $notificacoes->links() }}</div>
    </div>
</div>
@endsection