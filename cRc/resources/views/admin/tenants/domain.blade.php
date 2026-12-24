@extends('layouts.app')
@section('title', 'Tenant domain')
@php
    $centralDomain = config('tenancy.central_domain', 'localhost');
    $currentSubdomain = $domain?->domain ?? '';
    $suffix = '.'.$centralDomain;
    if ($currentSubdomain !== '' && str_ends_with(strtolower($currentSubdomain), strtolower($suffix))) {
        $currentSubdomain = substr($currentSubdomain, 0, -strlen($suffix));
    }
@endphp

@section('content')
<div class="card" style="max-width:640px">
    <h2>Configure domain for {{ $tenant->name }}</h2>
    @include('partials.flash')
    <p class="muted">The domain is stored in the central <code>domains</code> table and selects this tenant's database for application requests.</p>
    <form method="POST" action="{{ route('admin.tenants.domain.update', $tenant) }}" class="f">
        @csrf
        @method('PUT')
        <div class="form-row">
            <label>
                Tenant subdomain *
                <input name="subdomain" value="{{ old('subdomain', $currentSubdomain) }}" maxlength="100" placeholder="acme" required>
                <small>Tenant address: <strong>{{ old('subdomain', $currentSubdomain) ?: 'acme' }}.{{ $centralDomain }}</strong></small>
                @error('subdomain') <span class="field-error">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="modal-foot">
            <a class="btn outline" href="{{ route('admin.tenants.index') }}">Cancel</a>
            <button type="submit" class="btn">Save domain</button>
        </div>
    </form>
</div>
@endsection
