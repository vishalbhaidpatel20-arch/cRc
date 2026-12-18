{{--
  Status cards above a list or detail page (CRM leads / tasks / meetings / calls and the support desk's tickets): one per
  status with its count, each a link to the list filtered by it. Carries its own styles, so it needs no other include.
  Expects $cards: list of ['label' => text, 'count' => int, 'tone' => all|new|blue|violet|green|red|grey|amber,
  'url' => link, 'on' => bool (the filter in use)].
--}}
@once
@push('assets')
<style>
    .crm-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.7rem;margin-bottom:1rem}
    .crm-card{--t:#5B4BDB;display:block;background:#fff;border:1px solid #e6e8ee;border-left:4px solid var(--t);border-radius:12px;padding:.65rem .85rem;color:inherit;text-decoration:none;min-width:0;transition:box-shadow .15s,transform .15s}
    .crm-card:hover{box-shadow:0 4px 14px rgba(20,20,60,.08);transform:translateY(-1px)}
    .crm-card.on{box-shadow:0 0 0 2px var(--t)}
    .crm-card span{display:block;font-size:.8rem;color:#52606d;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .crm-card b{display:block;font-size:1.45rem;line-height:1.3;color:var(--t)}
    .t-all{--t:#3e4c59}.t-new{--t:#d9480f}.t-blue{--t:#1d6fc4}.t-violet{--t:#7048e8}.t-green{--t:#0b7a4b}.t-red{--t:#c92a2a}.t-grey{--t:#7b8794}.t-amber{--t:#b26b00}
</style>
@endpush
@endonce
<nav class="crm-cards" aria-label="By status" data-region="status-cards">
    @foreach($cards as $c)
        <a href="{{ $c['url'] }}" @class(['crm-card', 't-'.$c['tone'], 'on' => $c['on'] ?? false]) @if($c['on'] ?? false) aria-current="page" @endif>
            <span>{{ $c['label'] }}</span>
            <b>{{ str_pad((string) $c['count'], 2, '0', STR_PAD_LEFT) }}</b>
        </a>
    @endforeach
</nav>
