@extends('layouts.app')
@section('title', 'Pipeline board')
@include('crm._styles')

@section('content')
<div class="card">
    <div class="crm-head">
        <h2>Pipeline board</h2>
        <div class="crm-actions"><a class="btn outline" href="{{ route('crm.deals.index') }}">Deal list</a></div>
    </div>
    @include('partials.flash')
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    @include('crm.deals._pipeline')

    <div class="board" data-region="board">
        @foreach($columns as $stage => $deals)
            <section class="board-col" aria-label="{{ \App\Models\CrmDeal::stageLabel($stage) }}">
                <h3><span>{{ \App\Models\CrmDeal::stageLabel($stage) }}</span><span class="muted">{{ $deals->count() }}</span></h3>
                @forelse($deals as $d)
                    <div class="board-card" id="board-deal-{{ $d->crm_deal_id }}">
                        <a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a>
                        <div class="muted">{{ $d->account?->name }} · {{ number_format((float) $d->amount, 0) }} · {{ $d->chance }}%</div>
                        <div class="muted">{{ $d->expected_close ? 'Close '.$d->expected_close->format('d M Y') : 'No close date' }}@if(auth()->user()->isAdmin()) · {{ $d->owner?->full_name }}@endif</div>
                        <div class="crm-actions">@include('crm.deals._move', ['deal' => $d])</div>
                    </div>
                @empty
                    <p class="muted">No deals.</p>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
@endsection
