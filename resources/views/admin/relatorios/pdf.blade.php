<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Relatório KONDA</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #1e293b; }
        h1 { font-size: 20px; margin: 0; }
        .header { text-align: center; border-bottom: 2px solid #0e7490; padding-bottom: 12px; margin-bottom: 16px; }
        .sub { color: #64748b; font-size: 11px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #164e63; color: #fff; text-align: left; padding: 6px 8px; font-size: 11px; }
        td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; font-size: 11px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; color: #94a3b8; font-size: 10px; border-top: 1px solid #e2e8f0; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>KONDA — Relatório de Ocorrências</h1>
        <div class="sub">Gerado em {{ now()->setTimezone('Africa/Luanda')->format('d/m/Y H:i') }} — {{ $ocorrencias->count() }} ocorrências</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Protocolo</th>
                <th>Categoria</th>
                <th>Prioridade</th>
                <th>Estado</th>
                <th>Local</th>
                <th>Descrição</th>
                <th>Data</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ocorrencias as $o)
                <tr>
                    <td>{{ $o->protocolo }}</td>
                    <td>{{ $o->categoria?->nome }}</td>
                    <td>{{ $o->prioridade_label }}</td>
                    <td>{{ $o->status_label }}</td>
                    <td>{{ optional($o->bairro)->nome }}{{ $o->bairro?->municipio ? ' (' . $o->bairro->municipio->nome . ')' : '' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit(strip_tags($o->descricao), 80) }}</td>
                    <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">{{ config('app.name') }} © {{ now()->year }}</div>
</body>
</html>