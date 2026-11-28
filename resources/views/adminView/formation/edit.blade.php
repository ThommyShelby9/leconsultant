@extends('layouts.admin')
@section('title', 'Modifier la formation')
@section('content')
    <div class="page-title"><h1>Modifier la formation</h1><a class="btn btn-outline" href="{{ route('formation.item', [$formation->id, \Illuminate\Support\Str::slug($formation->titre)]) }}" target="_blank">Voir sur le site ↗</a></div>
    @include('adminView.formation._form', ['formation' => $formation])
@endsection
