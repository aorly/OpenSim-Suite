<div class="os-load" style="padding-block:12px">
<small>Simulated load · {{ $load['mode'] }}</small>
<div style="display:flex;flex-wrap:wrap;gap:14px 36px;margin-block:10px">
@foreach(['Passengers'=> $load['tpaxfig'].($load['seats']?' / '.$load['seats']:''),'Freight'=>number_format($load['kg']).' kg','Total payload'=>number_format($load['payloadKg']).' kg'] as $label=>$value)
<div><small style="display:block">{{ $label }}</small><strong style="font-size:1.28em">{{ $value }}</strong></div>
@endforeach
</div>
@include('opensimloadsheet::manifest')
</div>