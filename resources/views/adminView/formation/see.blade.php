@extends('layouts.admin')
@section('content')<script>location.replace(@json(route('admin.formation.edit', $formation->id)));</script>@endsection
