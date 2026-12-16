@php
    $networks=['vatsim_id'=>'VATSIM ID','ivao_id'=>'IVAO ID'];
    $custom=$userFields->toBase()->unique('slug')->keyBy('slug');
    $extra=$custom->except(array_keys($networks));
    $home=old('home_airport_id',$user->home_airport_id);
@endphp
@if($errors->any())
    <div role="alert" class="alert alert-danger"><ul class="mb-0">
        @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul></div>
@endif
<section class="hz-panel">
    <h2>Personal details</h2>
    <div class="hz-inputs">
        @foreach(['name'=>__('common.name'),'email'=>__('common.email')] as $key=>$label)
            <div>
                <label for="{{ $key }}">{{ $label }}</label>
                <input class="form-control" id="{{ $key }}" name="{{ $key }}" type="{{ $key==='email'?'email':'text' }}" value="{{ old($key,$user->$key) }}" autocomplete="{{ $key }}" required>
            </div>
        @endforeach
        <div>
            <label for="airline_id">@lang('common.airline')</label>
            <select class="form-select" id="airline_id" name="airline_id" required>
                @foreach($airlines as $id=>$label)
                    <option value="{{ $id }}" @selected(old('airline_id',$user->airline_id)==$id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="home_airport_id">@lang('airports.home')</label>
            <select id="home_airport_id" name="home_airport_id" class="form-select airport_search {{ $hubs_only?'hubs_only':'' }}" placeholder="Search airports">
                @if($home)<option selected value="{{ $home }}">{{ $airports[$home]??$home }}</option>@endif
            </select>
        </div>
        <div>
            <label for="country">@lang('common.country')</label>
            <select class="form-select" id="country" name="country">
                <option value="">Select a country</option>
                @foreach($countries as $id=>$label)
                    <option value="{{ $id }}" @selected(old('country',$user->country)===$id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="timezone">@lang('common.timezone')</label>
            <select class="form-select" id="timezone" name="timezone">
                @foreach($timezones as $group=>$zones)
                    <optgroup label="{{ $group }}">
                        @foreach($zones as $id=>$label)
                            <option value="{{ $id }}" @selected(old('timezone',$user->timezone)===$id)>{{ html_entity_decode($label) }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>
    <label class="mt-3" for="avatar">@lang('profile.avatar')</label>
    <input class="form-control" type="file" name="avatar" id="avatar" accept="image/png,image/jpeg" aria-describedby="hz-avatar-size">
    <small class="hz-sub" id="hz-avatar-size">{{ __('profile.avatarresize',['width'=>config('phpvms.avatar.width'),'height'=>config('phpvms.avatar.height')]) }}</small>
    <div class="form-check mt-3">
        <input type="hidden" name="opt_in" value="0">
        <input type="checkbox" class="form-check-input" id="opt_in" name="opt_in" value="1" @checked(old('opt_in',$user->opt_in))>
        <label for="opt_in">@lang('profile.opt-in-descrip')</label>
    </div>
</section>
<section class="hz-panel">
    <h2>Flying networks</h2>
    <div class="hz-inputs">
        @foreach($networks as $key=>$label)
            @php
                $alias=$custom->get($key);
                $aliasKey='field_'.$key;
                $saved=old($aliasKey,$alias?->value);
                $value=old($key,$user->$key ?: $saved);
                $required=$alias?->required && $alias->show_on_registration;
            @endphp
            <div>
                <label for="{{ $key }}">{{ $label }}</label>
                <input class="form-control" type="text" name="{{ $key }}" id="{{ $key }}" value="{{ $value }}" @required($required)>
                @if($alias)
                    <input type="hidden" name="{{ $aliasKey }}" value="{{ $saved }}" data-network="{{ $key }}">
                    @if(!$alias->private)
                        <label class="hz-share">
                            <input type="checkbox" id="share_{{ $key }}" @checked($required || filled($saved)) @disabled($required)>
                            {{ $required?'Shown on public profile (required)':'Show on public profile' }}
                        </label>
                    @endif
                    @if(filled($saved) && (string)$saved!==(string)$value)
                        <small class="hz-sub d-block">Separate profile value {{ $saved }}. Editing this ID updates both records.</small>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</section>
@if($extra->isNotEmpty())
    <section class="hz-panel">
        <h2>Airline information</h2>
        <div class="hz-inputs">
            @foreach($extra as $field)
                @php
                    $key='field_'.$field->slug;
                    $value=old($key,$field->value);
                    $required=$field->required && $field->show_on_registration;
                @endphp
                <div>
                    <label for="{{ $key }}">{{ $field->name }}{{ $required?' *':'' }} @if($field->private)<small class="hz-sub"> · Private</small>@endif</label>
                    @if($field->type==='select')
                        <select id="{{ $key }}" name="{{ $key }}" class="form-select" @required($required)>
                            @foreach($field->options as $id=>$option)
                                <option value="{{ $id }}" @selected((string)$value===(string)$id)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" class="form-control" name="{{ $key }}" id="{{ $key }}" value="{{ $value }}" @required($required)>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
<details class="hz-panel" @if($errors->has('password')) open @endif>
    <summary>@lang('profile.changepassword')</summary>
    <div class="hz-inputs mt-3">
        @foreach(['password'=>__('profile.newpassword'),'password_confirmation'=>__('passwords.confirm')] as $key=>$label)
            <div><label for="{{ $key }}">{{ $label }}</label><input class="form-control" type="password" id="{{ $key }}" name="{{ $key }}" autocomplete="new-password"></div>
        @endforeach
    </div>
</details>
<button class="btn btn-primary" type="submit">@lang('profile.updateprofile')</button>
<script>
document.querySelectorAll('[data-network]').forEach(alias=>{
    const original=alias.value;
    const input=document.getElementById(alias.dataset.network);
    const share=document.getElementById('share_'+input.id);
    const sync=()=>{
        if(share && !share.checked)alias.value='';
        else if(input.value!==input.defaultValue || share?.checked!==share?.defaultChecked)alias.value=input.value;
        else alias.value=original;
    };
    input.addEventListener('input',sync);
    share?.addEventListener('change',sync);
    input.form.addEventListener('submit',sync);
});
</script>
