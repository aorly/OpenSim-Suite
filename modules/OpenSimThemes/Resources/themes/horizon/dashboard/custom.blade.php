<section class="hz-panel hz-custom">
    <h2><i aria-hidden="true" class="bi bi-{{ $item['icon']??'megaphone' }}" @if(($item['icon']??'')==='none') hidden @endif></i>
        <span>{{ $item['title']??'' }}</span></h2>
    <div style="white-space:pre-wrap">{{ $item['body']??'' }}</div>
    <a class="btn btn-primary mt-3" @if(!empty($item['url'])) href="{{ $item['url'] }}" @else hidden @endif>{{ $item['button']??'' }}</a>
</section>
