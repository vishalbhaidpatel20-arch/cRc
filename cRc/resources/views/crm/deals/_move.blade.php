{{-- Buttons to move a deal forward one stage, to Won, or to Lost (with a reason). Expects $deal. --}}
@can('update', $deal)
    @foreach($deal->nextStages() as $next)
        @if($next === 'lost')
            <form method="POST" action="{{ route('crm.deals.stage', $deal) }}" class="f" style="display:inline-flex;gap:.3rem;align-items:center;flex-wrap:wrap">
                @csrf
                <input type="hidden" name="stage" value="lost">
                <input name="lost_reason" placeholder="Why lost?" required maxlength="255" style="max-width:10rem;margin:0" aria-label="Lost reason">
                <button class="btn light" type="submit">Lost</button>
            </form>
        @else
            <form method="POST" action="{{ route('crm.deals.stage', $deal) }}">
                @csrf
                <input type="hidden" name="stage" value="{{ $next }}">
                <button class="btn {{ $next === 'won' ? '' : 'outline' }}" type="submit">{{ $next === 'won' ? 'Won' : '→ '.\App\Models\CrmDeal::stageLabel($next) }}</button>
            </form>
        @endif
    @endforeach
@endcan
