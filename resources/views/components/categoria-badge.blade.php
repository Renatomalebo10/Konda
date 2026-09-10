@props(['categoria' => null, 'somenteSigla' => false])

@php
    $nome = $categoria?->nome ?: (string) ($categoria ?? 'Outros');
    $sigla = strtoupper(substr($nome, 0, 1));
    $cores = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-green-500', 'bg-blue-500', 'bg-purple-500', 'bg-slate-500'];
    $cor = $cores[strlen($nome) % count($cores)];
@endphp
<span class="inline-flex items-center {{ $somenteSigla ? '' : 'gap-2' }}">
    <span class="inline-flex items-center justify-center w-6 h-6 rounded-md {{ $cor }} text-white text-xs font-bold">{{ $sigla }}</span>
    @unless($somenteSigla)
        <span>{{ $nome }}</span>
    @endunless
</span>