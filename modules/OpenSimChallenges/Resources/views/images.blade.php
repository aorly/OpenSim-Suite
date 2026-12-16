<p>JPEG, PNG or WebP up to 2 MB each. Uploads replace the URL. Clear the URL to remove an image.</p>
<div class="tc-grid">
@foreach(['banner'=>'Banner','badge_image'=>'Badge'] as $name=>$label)
@php($key=$name.'_url')
<div>
@if(!empty($item->$key))<img src="{{ $item->$key }}" style="max-width:100%;height:64px;object-fit:contain" alt="{{ $label }}" referrerpolicy="no-referrer">@endif
<label>{{ $label }} upload<input type="file" style="max-width:100%" name="{{ $name }}_file" accept="image/jpeg,image/png,image/webp"></label>
<label>{{ $label }} image URL<input type="url" name="{{ $key }}" placeholder="https://" maxlength="255" value="{{ old($key,$item->$key??'') }}"></label>
</div>
@endforeach
</div>