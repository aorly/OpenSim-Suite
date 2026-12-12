@foreach($rows as $id=>$row)
    @php
        $custom=!empty($row['custom']);
        $field='links['.$loop->index.']';
    @endphp
    <div class="hn-row">
        <input type="hidden" name="{{ $field }}[key]" value="{{ $id }}">
        <div class="hn-move">
            <button type="button" class="btn" data-move="up" aria-label="Move {{ $row['title'] }} up">↑</button>
            <button type="button" class="btn" data-move="down" aria-label="Move {{ $row['title'] }} down">↓</button>
        </div>
        <label>{{ $custom?'Shortcut':$row['title'] }}
            <input name="{{ $field }}[label]" maxlength="48" placeholder="{{ $row['title'] }}" value="{{ $row['label']??'' }}">
        </label>
        @if($custom)
            <label>Destination<input name="{{ $field }}[url]" value="{{ $row['url'] }}" required></label>
            <label>Audience<select name="{{ $field }}[audience]">
                @foreach(['pilot'=>'Pilots','guest'=>'Guests','all'=>'Everyone'] as $value=>$label)
                    <option value="{{ $value }}" @selected($row['audience']===$value)>{{ $label }}</option>
                @endforeach
            </select></label>
        @else
            <span class="hn-target">{{ $row['url'] }}</span>
            <span>{{ ['pilot'=>'Pilots','guest'=>'Guests','all'=>'Everyone','page'=>'Page permissions'][$row['audience']] }}</span>
        @endif
        <label><input type="checkbox" name="{{ $field }}[hide]" value="1" @checked($row['hide']??false)> Hide</label>
        @if($custom)<button type="button" class="btn os-remove" data-remove>Remove</button>@endif
    </div>
@endforeach
