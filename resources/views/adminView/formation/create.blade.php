@extends('layouts.admin')
@section('title', 'Nouvelle formation')
@section('content')
    <div class="page-title"><h1>Nouvelle formation</h1></div>
    @include('adminView.formation._form', ['formation' => null])
@endsection
