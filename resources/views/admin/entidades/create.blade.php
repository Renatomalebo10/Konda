@extends("layouts.admin")

@section("titulo", "Nova Entidade")

@section("content")
    @include("admin.entidades.form", ["entidade" => new \App\Models\Entidade()])
@endsection
