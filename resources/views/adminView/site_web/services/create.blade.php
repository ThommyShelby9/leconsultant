@extends('layouts.admin')
@section('title', 'Nouveau service')
@section('content')
    <div class="page-title"><h1>Nouveau service</h1></div>
    @include('adminView.site_web.services._form', ['service' => null])
@endsection
