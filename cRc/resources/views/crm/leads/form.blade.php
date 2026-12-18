@extends('layouts.app')
@php($editing = $lead->exists)
@section('title', $editing ? 'Edit lead' : 'New lead')

@section('content')
<div class="card f" style="max-width:560px">
    <h2 style="margin-top:0">{{ $editing ? 'Edit lead' : 'New lead' }}</h2>
    <form method="POST" action="{{ $editing ? route('crm.leads.update', $lead) : route('crm.leads.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        @include('crm.leads._fields')

        <button class="btn" type="submit">{{ $editing ? 'Save changes' : 'Create lead' }}</button>
        <a href="{{ route('crm.leads.index') }}" style="margin-left:1rem">Cancel</a>
    </form>
</div>
@endsection
