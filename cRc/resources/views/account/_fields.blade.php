{{-- Own profile fields. Expects $user and $pending (an agent's waiting request, or null): the boxes show the waiting
     values, so sending again does not lose them. --}}
{{-- Only this form's errors: "Delete my account" on the same page also has a "password" field. --}}
@php($errors = old('_modal') ? $errors : new \Illuminate\Support\ViewErrorBag)
@php($waiting = $pending?->proposed() ?? [])
@if($user->isAgent())
    <p class="muted" style="margin:0 0 .6rem;font-size:.85rem">An admin has to approve changes to these details. A new password works straight away.</p>
@endif
<label for="profile-photo">Photo (PNG, JPG or WebP, at most 2 MB)</label>
<input id="profile-photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp">
@error('photo')<div class="error">{{ $message }}</div>@enderror
@if($user->photo_path)
    <label style="display:flex;gap:.4rem;align-items:center;margin-bottom:.6rem"><input type="checkbox" name="remove_photo" value="1" style="width:auto;margin:0"> Remove my photo</label>
@endif
@foreach([
    ['full_name', 'Full name', 'text', true, 120],
    ['email', 'Email (you sign in with this)', 'email', true, 190],
    ['phone', 'Phone', 'text', false, 30],
    ['date_of_birth', 'Date of birth', 'date', false, 10],
    ['whatsapp_no', 'WhatsApp number', 'text', false, 30],
    ['designation', 'Designation', 'text', false, 100],
    ['department', 'Department', 'text', false, 100],
] as [$name, $label, $type, $required, $max])
    <label for="profile-{{ $name }}">{{ $label }}</label>
    <input id="profile-{{ $name }}" name="{{ $name }}" type="{{ $type }}" maxlength="{{ $max }}" @if($required) required @endif value="{{ old($name, array_key_exists($name, $waiting) ? $waiting[$name] : $user->{$name}) }}">
    @error($name)<div class="error">{{ $message }}</div>@enderror
@endforeach

<h4 style="margin:.6rem 0 .3rem">Change password</h4>
<p class="muted" style="margin:0 0 .5rem;font-size:.85rem">Leave empty to keep your password. At least 8 characters.</p>
<label for="profile-password">New password</label>
<input id="profile-password" name="password" type="password" minlength="8" autocomplete="new-password">
@error('password')<div class="error">{{ $message }}</div>@enderror
<label for="profile-password-confirm">New password again</label>
<input id="profile-password-confirm" name="password_confirmation" type="password" autocomplete="new-password">

<label for="profile-current">Current password (only to change email or password)</label>
<input id="profile-current" name="current_password" type="password" autocomplete="current-password">
@error('current_password')<div class="error">{{ $message }}</div>@enderror
