@php
    // Build the available links on every request. Saved labels never grant access.
    $catalog = [
        'dashboard'=>['frontend.dashboard.index','grid',__('common.dashboard'),'pilot'],
        'flights'=>['frontend.flights.index','airplane','Find flights','pilot'],
        'bids'=>['frontend.flights.bids','ticket-perforated',trans_choice('flights.mybid',2),'pilot'],
        'reports'=>['frontend.pireps.index','journal-text','Logbook','pilot'],
        'downloads'=>['frontend.downloads.index','download',trans_choice('common.download',2),'pilot'],
        'map'=>['frontend.livemap.index','globe-americas',__('common.livemap'),'all'],
        'pilots'=>['frontend.pilots.index','people','Pilots','all'],
    ];
    $links=[];
    foreach ($catalog as $key=>[$routeName,$icon,$label,$audience]) {
        $links[$key]=['url'=>route($routeName),'icon'=>'bi bi-'.$icon,'title'=>$label,'audience'=>$audience];
    }
    $links['join']=['url'=>url('/register'),'icon'=>'bi bi-person-plus','title'=>__('common.register'),'audience'=>'guest'];
    foreach (($editing || auth()->check()) ? [false,true] : [false] as $private) {
        foreach ($moduleSvc->getFrontendLinks($private) as $link) {
            $key='module-'.hash('sha256',(int)$private.'|'.$link['url']);
            $links[$key]=['url'=>url($link['url']),'icon'=>$link['icon'] ?: 'bi bi-box','title'=>$link['title'],'audience'=>$private?'pilot':'all'];
        }
    }
    foreach ($page_links as $page) {
        $links['page-'.$page->id]=['url'=>$page->url,'icon'=>'bi bi-file-text','title'=>$page->name,'new'=>$page->new_window,'audience'=>'page'];
    }
    $ordered=[];
    foreach ($hzNav['items'] as $key=>$entry) {
        if (str_starts_with($key,'custom-')) {
            $links[$key]=['url'=>$entry['url'],'title'=>$entry['label'],'audience'=>$entry['audience'],'icon'=>'bi bi-link-45deg','custom'=>true];
        }
        if (isset($links[$key])) $ordered[$key]=$entry+$links[$key];
    }
    $ordered+=$links;
@endphp
@if($editing)
    @include('opensimthemes::rows',['rows'=>$ordered])
@else
    @foreach($ordered as $item)
        @continue(!empty($item['hide']) || ($item['audience']==='pilot' && auth()->guest()) || ($item['audience']==='guest' && auth()->check()))
        <a href="{{ $item['url'] }}" @if(!empty($item['new'])) target="_blank" rel="noopener" @endif
           @if(url()->current()===url($item['url'])) aria-current="page" @endif>
            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>{{ ($item['label']??'')!=='' ? $item['label'] : $item['title'] }}
        </a>
    @endforeach
@endif
