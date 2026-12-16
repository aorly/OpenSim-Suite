<div class="os-shipments" style="margin-block:12px">
@if($load['items'])
<details @if($expanded ?? false) open @endif>
<summary style="cursor:pointer;font-weight:650">{{ $load['scenario'] }} · {{ count($load['items']) }} {{ count($load['items'])===1?'shipment':'shipments' }}</summary>
@foreach($load['items'] as $item)
<div style="display:flex;justify-content:space-between;align-items:baseline;gap:14px;padding:12px 0;border-bottom:1px solid var(--wire,#8899aa42)">
<div>{{ $item['commodity'] }}<small style="display:block;color:var(--quiet,inherit)">{{ $item['handling'] }} · {{ $item['handling_desc'] }}</small></div>
<strong style="white-space:nowrap">{{ number_format($item['kg']) }} kg</strong>
</div>
@endforeach
</details>
@endif
@if($load['estimate'])<small>Estimated freight capacity · No hold limit configured.</small>
@elseif(!$load['limit'] && $load['mode']!=='Empty sector')<small>No freight capacity available.</small>@endif
</div>