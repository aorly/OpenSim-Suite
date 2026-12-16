<div class="oc-tags">
    <span class="oc-tag oc-tag-{{ $item->mission_type }} oc-label-{{ \Illuminate\Support\Str::slug($item->mission_label) }}">{{ $item->mission_label }}</span>
    @if($item->priority==='urgent')<span class="oc-tag oc-tag-urgent">Urgent</span>@endif
    @if($item->priority==='low')<span class="oc-tag">Low priority</span>@endif
</div>
