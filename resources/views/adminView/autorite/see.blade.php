@extends('layouts.admin')
@section('title', 'Directions de l\'autorité')
@section('content')
    @php($a = is_iterable($info) ? collect($info)->first() : $info)
    <div class="page-title"><h1>{{ $a->name ?? 'Autorité' }}</h1><a class="btn btn-outline" href="{{ route('admin.ac.list') }}">‹ Autorités</a></div>
    @include('adminView.direction._liste', ['directions' => $directions, 'autoriteId' => $a->id ?? null])
@endsection
