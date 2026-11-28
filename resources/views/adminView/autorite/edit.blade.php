@extends('layouts.admin')
@section('title', 'Modifier l\'autorité')
@section('content')
    <div class="page-title"><h1>Modifier l'autorité</h1></div>
    @include('adminView.autorite._form', ['autorite' => $autorite])
@endsection
