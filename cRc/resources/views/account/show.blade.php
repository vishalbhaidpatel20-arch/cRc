@extends('layouts.app')
@section('title', 'My profile')

@section('content')
@include('partials.flash')
<div class="me">
    <div data-region="profile">
        <div class="card">
            <div class="prof-hero">
                <div class="prof-banner"></div>
                @include('partials.user-avatar', ['class' => 'avatar xl'])
                <div class="prof-name">{{ $user->full_name }}</div>
                <div class="muted">{{ $user->designation ?: ($user->isAdmin() ? 'Administrator' : 'Support agent') }}</div>
                <div class="muted" data-region="company">{{ $user->companyName() }}</div>
                <div class="hist-tags" style="justify-content:center"><span class="pill query">{{ ucfirst($user->role) }}</span></div>
            </div>
            <div class="prof-body">
                @if($pending)
                    <div class="waiting">
                        <b>Waiting for admin approval</b>
                        @foreach($pending->proposed() as $field => $value)
                            <div>{{ \App\Models\ProfileChangeRequest::FIELDS[$field] }}: <strong>{{ $field === 'photo_path' ? ($value ? 'new picture' : 'remove it') : ($value ?: '(empty)') }}</strong></div>
                        @endforeach
                        <form method="POST" action="{{ route('account.request.cancel') }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn outline" type="submit">Cancel request</button>
                        </form>
                    </div>
                @endif
                {{-- View and edit in one: no separate edit step (the user's wish). The header pop-up shows this same block. --}}
                <form method="POST" action="{{ route('account.update') }}" class="f" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="profile-edit">
                    @include('account._fields')
                    <button class="btn block" type="submit">{{ $user->isAgent() ? 'Send for approval' : 'Save changes' }}</button>
                </form>
            </div>
        </div>
    </div>

    @if($user->isAgent())
        <div class="card danger">
            <h3 style="margin:0 0 .4rem;color:#b42318">Delete my account</h3>
            <p style="margin:0 0 .6rem">
                This signs you out and you can no longer sign in; only an admin can restore your account.
                Your past conversations and ticket history stay in the log under your name,
                and the tickets you still hold go back to the unassigned queue for an admin to hand out.
            </p>

            {{-- A normal form post (data-no-ajax): the session ends here, so the page must really reload. --}}
            <form method="POST" action="{{ route('account.destroy') }}" data-no-ajax
                  onsubmit="return confirm('Delete your account? You will be signed out and only an admin can restore it.')">
                @csrf
                @method('DELETE')
                <label for="account-password">Type your password to confirm</label>
                <input id="account-password" type="password" name="password" required autocomplete="current-password" style="display:block;margin:.3rem 0 .4rem;max-width:18rem">
                @if(! old('_modal'))@error('password')<div class="error" style="color:#b42318;margin-bottom:.4rem">{{ $message }}</div>@enderror @endif
                <button class="btn" type="submit" style="background:#b42318">Delete my account</button>
            </form>
        </div>
    @endif
</div>

@endsection
