@foreach($rows as $id=>$row)
    @php
        $custom=!empty($row['custom']);
        $group=!empty($row['group']);
        $field='links['.$loop->index.']';
    @endphp
    <article class="hn-row" data-kind="{{ $group?'group':($custom?'shortcut':'link') }}" data-audience="{{ $row['audience']??'all' }}">
        <input type="hidden" name="{{ $field }}[key]" value="{{ $id }}" data-key>
        <div class="hn-line">
            <div class="hn-move">
                <button type="button" class="btn" data-move="up" aria-label="Move up">↑</button>
                <button type="button" class="btn" data-move="down" aria-label="Move down">↓</button>
            </div>
            <label>{{ $group?'Dropdown':($custom?'Shortcut':$row['title']) }}
                <input data-label name="{{ $field }}[label]" maxlength="48" placeholder="{{ $row['title'] }}" value="{{ $row['label']??'' }}" @required($group || $custom)>
            </label>
            @if($group)
                <span class="hn-count"></span>
            @else
                <label>Location<select data-parent data-initial="{{ $row['parent']??'' }}" name="{{ $field }}[parent]">
                    <option value="">Main menu</option>
                </select></label>
            @endif
            <label>Visibility<select data-hide name="{{ $field }}[hide]">
                <option value="0">Visible</option><option value="1" @selected($row['hide']??false)>Hidden</option>
            </select></label>
            @if($custom || $group)<button type="button" class="btn os-remove" data-remove>Remove</button>@endif
        </div>
        @if($group)
            <div class="hn-children"></div>
            <button type="button" class="btn btn-sm" data-child>+ Shortcut here</button>
        @elseif($custom)
            <div class="hn-dest">
                <label>Destination<input name="{{ $field }}[url]" maxlength="500" placeholder="/flights or https://" value="{{ $row['url'] }}" required></label>
                <label>Audience<select data-access name="{{ $field }}[audience]">
                    @foreach(['pilot'=>'Pilots','guest'=>'Guests','all'=>'Everyone'] as $value=>$label)
                        <option value="{{ $value }}" @selected($row['audience']===$value)>{{ $label }}</option>
                    @endforeach
                </select></label>
            </div>
        @else
            <small class="hn-target">{{ ['pilot'=>'Pilots','guest'=>'Guests','all'=>'Everyone','page'=>'Page permissions'][$row['audience']] }} · {{ $row['url'] }}</small>
        @endif
    </article>
@endforeach
