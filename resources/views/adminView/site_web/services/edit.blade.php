@extends('layouts.admin')
@section('title', 'Modifier le service')
@section('content')
    <div class="page-title"><h1>Modifier le service</h1></div>
    @include('adminView.site_web.services._form', ['service' => $service])
@endsection
