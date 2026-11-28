@extends('layouts.admin')
@section('title', 'Nouvel élément')
@section('content')
    <div class="page-title"><h1>Nouvel élément de référentiel</h1></div>
    @include('adminView.type._form', ['type' => null])
@endsection
