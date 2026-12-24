@php
    $centralDomain = config('tenancy.central_domain', 'localhost');
    $subdomainValue = old('subdomain', '');
    $domainSuffix = '.'.$centralDomain;
    if ($subdomainValue !== '' && str_ends_with(strtolower($subdomainValue), strtolower($domainSuffix))) {
        $subdomainValue = substr($subdomainValue, 0, -strlen($domainSuffix));
    }
@endphp

<div class="form-row">
    <label>
        Tenant name *
        <input name="name" value="{{ old('name') }}" maxlength="100" required>
        @error('name') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Primary admin name *
        <input name="owner_name" value="{{ old('owner_name') }}" maxlength="120" required>
        @error('owner_name') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Primary admin email / login username *
        <input name="owner_email" type="email" value="{{ old('owner_email') }}" maxlength="190" autocomplete="email" required>
        <small>This email address is the tenant admin's login username.</small>
        @error('owner_email') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Primary admin password *
        <input name="password" type="password" minlength="8" autocomplete="new-password" required>
        <small>Use at least 8 characters. The password will be stored as a hash.</small>
        @error('password') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Confirm password *
        <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
        @error('password_confirmation') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Subdomain *
        <input name="subdomain" value="{{ $subdomainValue }}" maxlength="100" placeholder="acme" required>
        <small>Enter a subdomain such as <strong>acme</strong>; tenant address: <strong>acme.{{ $centralDomain }}</strong>.</small>
        @error('subdomain') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>

<div class="form-row">
    <label>
        Plan *
        <select name="plan" required>
            <option value="support" @selected(old('plan', 'complete') === 'support')>Support Desk</option>
            <option value="crm" @selected(old('plan', 'complete') === 'crm')>CRM Desk</option>
            <option value="complete" @selected(old('plan', 'complete') === 'complete')>Support + CRM</option>
        </select>
        @error('plan') <span class="field-error">{{ $message }}</span> @enderror
    </label>
</div>
