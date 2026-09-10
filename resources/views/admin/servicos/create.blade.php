@extends("layouts.admin")

@section("titulo", "Novo Serviço")

@section("content")
    @include("admin.servicos.form", ["servico" => new \App\Models\Servico()])
@endsection
