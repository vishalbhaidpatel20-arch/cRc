{{-- Pipeline summary: open deals per stage (count, amount, weighted), won/lost and the win rate. Expects $pipeline. --}}
<div class="crm-stats" data-region="pipeline">
    @foreach($pipeline['stages'] as $stage => $p)
        <div class="crm-stat"><span>{{ \App\Models\CrmDeal::stageLabel($stage) }} · {{ $p['count'] }}</span><b>{{ number_format($p['amount'], 0) }}</b><span>weighted {{ number_format($p['weighted'], 0) }}</span></div>
    @endforeach
    <div class="crm-stat"><span>Won / lost</span><b>{{ $pipeline['won'] }} / {{ $pipeline['lost'] }}</b><span>win rate {{ $pipeline['win_rate'] === null ? '—' : $pipeline['win_rate'].'%' }}</span></div>
</div>
