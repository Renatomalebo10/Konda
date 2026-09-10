@extends("layouts.admin")

@section("titulo", "Nova Categoria")

@section("content")
    @include("admin.categorias.form", ["categoria" => new \App\Models\Categoria()])
@endsection
