@extends('layouts.app')
@section('title', 'Log in')

@push('assets')
<style>
    main:has(.login-shell){max-width:none;margin:0;padding:0}
    .app-body > main:has(.login-shell){display:flex;flex-direction:column;align-self:stretch}
    .login-shell{display:grid;grid-template-columns:minmax(0,1.08fr) minmax(0,.92fr);flex:1;min-height:min(690px,calc(100svh - 90px));background:#fff}
    .login-brand{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;padding:clamp(2rem,5vw,4.5rem);color:#16143a;background-color:#fffbf3;background-image:radial-gradient(#4b3fc724 1.5px,transparent 1.5px);background-size:22px 22px;background-position:0 0}
    @media(prefers-reduced-motion:no-preference){.login-brand{animation:login-dots-drift 18s linear infinite}}
    @keyframes login-dots-drift{to{background-position:22px 22px}}
    @media(prefers-reduced-motion:reduce){.login-brand{background-position:0 0}}
    .login-logo{display:flex;align-items:center;gap:.8rem}.login-logo-tile{width:48px;height:48px;border-radius:14px;background:#fff;display:grid;place-items:center}.login-logo-tile svg{width:38px;height:38px}
    .login-logo-text{font-weight:650;font-size:1rem;line-height:1.25}.login-logo-text small{display:block;font-size:.78rem;font-weight:400;color:#5e687b;margin-top:.15rem}
    .login-pitch{max-width:34rem}.login-pitch h1{font-family:Georgia,serif;font-weight:500;font-size:clamp(2.5rem,4.4vw,4.3rem);line-height:1.05;letter-spacing:-.04em;margin:0 0 1rem;color:#16143a}.login-pitch h1 span{color:#315a46}.login-pitch p{font-size:1.05rem;line-height:1.65;color:#50506a;max-width:29rem;margin:0}
    .login-brand-foot{font-size:.8rem;color:#718077}
    .login-form-side{display:flex;align-items:center;justify-content:center;padding:3rem clamp(1.5rem,5vw,5rem);background:#fff}.login-form-wrap{width:100%;max-width:390px;padding:2rem 0}.login-mobile-brand{display:none;align-items:center;gap:.7rem;margin-bottom:2rem}.login-mobile-brand .login-logo-tile{background:#edf2ee}
    .login-form-wrap h2{margin:0;font-size:2.15rem;letter-spacing:-.04em;color:#16143a}.login-form-wrap .lead{margin:.45rem 0 2.15rem;color:#5e687b}
    .lg-label{display:block;font-size:.85rem;font-weight:600;color:#3e4c44;margin:0 0 .4rem}.lg-field{position:relative;margin-bottom:1.1rem}.lg-field .lead-ico{position:absolute;left:.9rem;top:50%;transform:translateY(-50%);color:#98a39b;pointer-events:none;display:flex}.lg-field input{width:100%;height:52px;padding:0 2.8rem 0 2.7rem;font:inherit;font-size:.95rem;border:1px solid #d9dfda;border-radius:9px;background:#fff;color:#27352e;transition:border-color .15s,box-shadow .15s}.lg-field input::placeholder{color:#a3aca5}.lg-field input:focus{outline:0;border-color:#668575;box-shadow:0 0 0 4px #66857520}.lg-field.invalid input{border-color:#d92d20;box-shadow:0 0 0 4px #d92d2014}.lg-field .toggle{position:absolute;right:.35rem;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;background:none;border-radius:8px;color:#7b8794;cursor:pointer;display:flex;align-items:center;justify-content:center}.lg-field .toggle:hover{background:#eff3ef;color:#426451}
    .lg-error{display:flex;align-items:flex-start;gap:.5rem;background:#fef3f2;border:1px solid #fecdca;color:#b42318;border-radius:9px;padding:.65rem .85rem;font-size:.88rem;margin:-.3rem 0 1.1rem}.lg-submit{width:100%;height:52px;margin-top:.65rem;border:0;border-radius:10px;cursor:pointer;font:inherit;font-weight:650;font-size:.98rem;color:#fff;background:#315a46;box-shadow:0 5px 14px #315a4629;transition:background .15s,transform .15s,box-shadow .15s}.lg-submit:hover{background:#264a38;transform:translateY(-1px);box-shadow:0 8px 18px #315a4633}.lg-submit:active{transform:translateY(0)}.lg-submit:focus-visible{outline:3px solid #66857566;outline-offset:2px}
    .lg-note{display:flex;align-items:flex-start;gap:.55rem;margin-top:1.5rem;font-size:.82rem;line-height:1.5;color:#7b8794}.lg-note svg{flex:0 0 auto;margin-top:2px}
    @media(min-width:901px){.login-shell{grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr)}.login-brand{min-width:0}.login-pitch h1{max-width:11ch}.login-form-side{min-width:0}}
    @media(max-width:900px){.login-shell{grid-template-columns:minmax(0,1fr);min-height:0}.login-brand{display:none}.login-form-side{min-height:calc(100svh - 90px);padding:2rem 1.25rem}.login-mobile-brand{display:flex!important}}
</style>
@endpush

@section('content')
<div class="login-shell">
    <aside class="login-brand" aria-label="About cRc">
        <div class="login-logo"><span class="login-logo-tile">@include('partials.logo', ['class' => 'login-badge', 'decorative' => true])</span><span class="login-logo-text">cRc<small>Customer Relationship Console.</small></span></div>
        <div class="login-pitch"><h1>Good work starts with <span>knowing</span> the story.</h1><p>Keep client conversations, follow-ups and next steps together.</p></div>
        <div class="login-brand-foot">For the people who look after our clients.</div>
    </aside>
    <section class="login-form-side"><div class="login-form-wrap">
        <div class="login-mobile-brand"><span class="login-logo-tile">@include('partials.logo', ['class' => 'login-badge', 'decorative' => true])</span><span class="login-logo-text" style="color:#263b35">cRc<small>Client support, made clearer</small></span></div>
        <h2>Welcome back</h2><p class="lead">Sign in to continue to cRc.</p>
        <form method="POST" action="{{ url('/login') }}" data-no-ajax>
            @csrf
            <label class="lg-label" for="email">Email</label><div class="lg-field @error('email') invalid @enderror"><span class="lead-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="username" required autofocus></div>
            @error('email')<div class="lg-error"><span>{{ $message }}</span></div>@enderror
            <label class="lg-label" for="password">Password</label><div class="lg-field @error('password') invalid @enderror"><span class="lead-ico"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span><input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required><button type="button" class="toggle" data-toggle-password aria-label="Show password" title="Show password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
            @error('password')<div class="lg-error"><span>{{ $message }}</span></div>@enderror
            <button type="submit" class="lg-submit">Log in to cRc</button>
        </form>
        <div class="lg-note">Use your cRc team account to sign in.</div>
    </div></section>
</div>
<script>
(function () { var btn = document.querySelector('[data-toggle-password]'); var input = document.getElementById('password'); if (!btn || !input) { return; } btn.addEventListener('click', function () { var show = input.type === 'password'; input.type = show ? 'text' : 'password'; btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password'); btn.title = show ? 'Hide password' : 'Show password'; input.focus(); }); })();
</script>
@endsection
