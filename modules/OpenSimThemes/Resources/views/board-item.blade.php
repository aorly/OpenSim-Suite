<article data-id="{{ $id }}" data-default="{{ $default }}" data-order="{{ array_search($id,array_keys($catalog)) }}" draggable="true">
<input type="hidden" name="widgets[{{ $id }}][key]" value="{{ $id }}">
<div class="board-title"><span aria-hidden="true">{{ $icon }}</span><b>{{ $name }}</b></div>
<div class="board-controls board-line">
<button class="btn" type="button" data-act="up" aria-label="Move {{ $name }} up">↑</button>
<button class="btn" type="button" data-act="down" aria-label="Move {{ $name }} down">↓</button>
<button class="btn" type="button" data-act="settings" aria-controls="options-{{ $id }}" aria-expanded="false">Settings</button>
<button class="btn" type="button" data-act="toggle">{{ $area==='off'?'Add':'Remove' }}</button>
</div>
<div id="options-{{ $id }}" class="board-options" hidden>
<label>Placement<select data-placement name="widgets[{{ $id }}][area]">
@foreach($areas as $zone=>$title)
@continue(in_array($id,['stats','hero']) && in_array($zone,['main','side']))
<option value="{{ $zone }}" @selected($zone===$area)>{{ $title }}</option>
@endforeach
</select></label>
@if($id!=='stats')
<label>{{ $id==='hero'?'Greeting':'Heading' }}<input data-title maxlength="60" name="widgets[{{ $id }}][title]" placeholder="{{ $id==='hero'?'Welcome back,':$name }}" value="{{ $row['title']??'' }}"></label>
@endif
@if(isset($catalog[$id][3]))
<label>Entries<input type="number" min="1" max="10" name="widgets[{{ $id }}][count]" value="{{ $row['count']??$catalog[$id][3] }}" data-limit="{{ $catalog[$id][3] }}"></label>
@endif
@if($custom)
<label>Icon<select name="widgets[{{ $id }}][icon]">
@foreach(\Modules\OpenSimThemes\Services\Dashboard::ICONS as $symbol=>$text)
<option value="{{ $symbol }}" @selected(($row['icon']??'megaphone')===$symbol)>{{ $text }}</option>
@endforeach
</select></label>
<label>Message<textarea rows="3" maxlength="1200" name="widgets[{{ $id }}][body]">{{ $row['body']??'' }}</textarea></label>
<label>Button label<input maxlength="36" placeholder="Open schedule" name="widgets[{{ $id }}][button]" value="{{ $row['button']??'' }}"></label>
<label>Button link<input maxlength="500" placeholder="/flights or https://" name="widgets[{{ $id }}][url]" value="{{ $row['url']??'' }}"></label>
@endif
@foreach([
    'width'=>['Width',['full'=>'Full','half'=>'½ · Half','third'=>'⅓ · Third','two-thirds'=>'⅔ · Two thirds']],
    'height'=>['Minimum height',['auto'=>'Fit content','200'=>'200 px','300'=>'300 px','400'=>'400 px']],
    'spacing'=>['Padding',['normal'=>'Standard','compact'=>'Compact','roomy'=>'Spacious']],
    'style'=>['Finish',['plain'=>'Theme','stripe'=>'Accent bar','tinted'=>'Tint','outline'=>'Outline']],
    'corners'=>['Corners',['theme'=>'Theme','square'=>'Subtle','round'=>'Rounded']]
] as $prop=>[$caption,$choices])
<label>{{ $caption }}<select name="widgets[{{ $id }}][{{ $prop }}]">
@foreach($choices as $val=>$text)
<option value="{{ $val }}" @selected((string)($row[$prop]??'')===(string)$val)>{{ $text }}</option>
@endforeach
</select></label>
@endforeach
<label>Accent<input type="color" name="widgets[{{ $id }}][accent]" value="{{ $row['accent']??'#1756C5' }}"></label>
<small class="board-help">Set consecutive cards to matching fractions to share a row. Narrow columns stack automatically.</small>
@if($custom)<button class="btn btn-danger" type="button" data-act="delete">Delete custom card</button>@endif
@if($id==='notice')<label>Message<textarea rows="4" name="message" maxlength="800" placeholder="Write an announcement for your pilots">{{ old('message',$layout['message']) }}</textarea></label>@endif
</div>
</article>
