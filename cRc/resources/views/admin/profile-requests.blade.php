@extends('layouts.app')
@section('title', 'Profile requests')

@push('assets')
<style>
    .pr{border:1px solid #e8eaf0;border-radius:12px;padding:.8rem 1rem;margin-top:.8rem}
    .pr-head{display:flex;justify-content:space-between;gap:.6rem;flex-wrap:wrap;align-items:baseline}
    .pr-row{display:grid;grid-template-columns:110px minmax(0,1fr);gap:.2rem .8rem;padding:.4rem 0;border-bottom:1px solid #eef0f6;overflow-wrap:anywhere}
    .pr-row b{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:#7b8794}
    .pr-old{text-decoration:line-through;color:#7b8794}
    .pr-new{font-weight:700;color:#1c7a50}
    .pr-photos{display:flex;align-items:center;gap:.6rem}
    .pr-actions{display:flex;gap:.5rem;margin-top:.7rem;flex-wrap:wrap}
</style>
@endpush

@section('content')
<div class="card" style="max-width:44rem">
    <h2 style="margin:0">Profile requests</h2>
    <p class="muted" style="margin:.3rem 0 0">Agents' profiles change only when you approve.</p>
    @include('partials.flash')

    <div data-region="requests">
        @forelse($requests as $r)
            <div class="pr" id="request-{{ $r->request_id }}">
                <div class="pr-head">
                    <a href="{{ route('admin.users.show', $r->user) }}"><b>{{ $r->user->full_name }}</b></a>
                    <span class="muted" style="font-size:.82rem">{{ $r->created_at?->diffForHumans() }}</span>
                </div>
                @foreach($r->proposed() as $field => $value)
                    <div class="pr-row">
                        <b>{{ \App\Models\ProfileChangeRequest::FIELDS[$field] }}</b>
                        @if($field === 'photo_path')
                            <span class="pr-photos">
                                @include('partials.user-avatar', ['class' => 'avatar', 'user' => $r->user]) &rarr;
                                @if($value)<span class="avatar has-photo"><img src="{{ route('admin.profile-requests.photo', $r) }}" alt="Requested photo"></span>@else<span class="pr-new">remove the photo</span>@endif
                            </span>
                        @else
                            <span><span class="pr-old">{{ $r->user->{$field} ?: '(empty)' }}</span> &rarr; <span class="pr-new">{{ $value ?: '(empty)' }}</span></span>
                        @endif
                    </div>
                @endforeach
                <div class="pr-actions">
                    <form method="POST" action="{{ route('admin.profile-requests.approve', $r) }}">
                        @csrf
                        <button class="btn" type="submit">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admin.profile-requests.reject', $r) }}">
                        @csrf
                        <button class="btn outline" type="submit">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="muted" style="margin-top:1rem">No requests are waiting.</p>
        @endforelse
    </div>
</div>
@endsection
