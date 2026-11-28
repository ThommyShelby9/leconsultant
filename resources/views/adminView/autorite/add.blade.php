@extends('layouts.admin')
@section('title', 'Nouvelle autorité')
@section('content')
    <div class="page-title"><h1>Nouvelle autorité contractante</h1></div>
    @include('adminView.autorite._form', ['autorite' => null])
@endsection
