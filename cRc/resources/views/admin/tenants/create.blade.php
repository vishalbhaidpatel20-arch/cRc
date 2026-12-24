@extends('layouts.app')
@section('title', 'New tenant')

@section('content')
<div class="card" style="max-width:640px">
    <h2>New tenant</h2>
    @include('partials.flash')
    <form method="POST" action="{{ route('admin.tenants.store') }}" class="f">
        @csrf
        @include('admin.tenants._fields')
        <div class="modal-foot">
            <a class="btn outline" href="{{ route('admin.tenants.index') }}">Cancel</a>
            <button type="submit" class="btn">Create tenant</button>
        </div>
    </form>
</div>
@endsection
