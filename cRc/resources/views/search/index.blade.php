@extends('layouts.app')
@section('title', 'Search')

@section('content')
<div class="card search-page" data-region="results">
    <h2 style="margin:0 0 .2rem">Search {{ $moduleName }}</h2>
    @if(mb_strlen($q) >= 2)<p class="muted" style="margin:0 0 .6rem">Results for “{{ $q }}”@if($module === 'crm') (sample data)@endif</p>@endif
    @include('search._results')
</div>
@endsection
