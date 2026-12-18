@extends('layouts.app')
@php
    $editing = $record->exists;
    $heading = ($editing ? 'Edit ' : 'New ').$singular;
@endphp
@section('title', ucfirst($heading))

@section('content')
<div class="card f" style="max-width:560px">
    <h2 style="margin-top:0">{{ ucfirst($heading) }}</h2>
    <form method="POST" action="{{ $editing ? route('crm.'.$slug.'.update', $record) : route('crm.'.$slug.'.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        @include('crm.'.$slug.'._fields')

        <button class="btn" type="submit">{{ $editing ? 'Save changes' : 'Create '.$singular }}</button>
        <a href="{{ $editing ? route('crm.'.$slug.'.show', $record) : route('crm.'.$slug.'.index') }}" style="margin-left:1rem">Cancel</a>
    </form>
</div>
@endsection
