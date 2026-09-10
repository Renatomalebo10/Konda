@extends("layouts.admin")

@section("titulo", "Novo Usuário")

@section("content")
    @include("admin.usuarios.form", ["usuario" => $usuario])
@endsection
