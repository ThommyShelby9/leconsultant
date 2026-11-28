@extends('layouts.admin')
@section('title', 'Modifier')
@section('content')
    <div class="page-title"><h1>Modifier l'élément</h1></div>
    @include('adminView.type._form', ['type' => $type])
@endsection
