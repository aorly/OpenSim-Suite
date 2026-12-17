@extends('app')
@section('title', __('common.dashboard'))
@section('content')
    @if($user->state === \App\Models\Enums\UserState::ON_LEAVE)
        <p class="alert alert-warning">You are on leave. File a flight report to return to active status.</p>
    @endif
    @php
        $desk=app()->bound('horizon.desk') ? app('horizon.desk') : null;
        $preview=request()->boolean('dashboard_preview') && auth()->user()->hasRole('admin');
        $canvas=request()->boolean('dashboard_canvas') && auth()->user()->hasRole('admin');
        $sources=['stats'=>'pilot.points','assignments'=>'pilot.assignments','tours'=>'pilot.challenges',
            'crew'=>'crew.pairing','charters'=>'charter.missions','last'=>'flight.telemetry'];
        if(class_exists(\Modules\OpenSimThemes\Services\Dashboard::class)){
            $dashboard=app(\Modules\OpenSimThemes\Services\Dashboard::class);
            $state=$dashboard->state();
            $catalog=$dashboard::CATALOG;
            $layout=$preview?($state['draft']??$state['published']):$state['published'];
        }else{
            $catalog=['hero'=>['Welcome'],'stats'=>['Pilot totals'],'last'=>['Last flight'],'weather'=>['Station weather']];
            $layout=['items'=>[]];
            foreach(['hero'=>'top','stats'=>'top','last'=>'main','weather'=>'side'] as $name=>$zone)
                $layout['items'][$name]=['area'=>$zone,'title'=>''];
        }
        $visible=array_filter($layout['items'],fn($row)=>$row['area']!=='off');
        if ($canvas && isset($dashboard)) {
            $visible=$dashboard->defaults()['items'];
            foreach($visible as &$entry) if($entry['count']) $entry['count']=10;
            unset($entry);
        }
        // Imported reports may not have populated phpVMS's last_pirep_id.
        if (isset($visible['last'])) {
            $last_pirep=\App\Models\Pirep::query()->with('aircraft')->where('user_id',$user->id)
                ->whereIn('state',[\App\Models\Enums\PirepState::ACCEPTED,\App\Models\Enums\PirepState::PENDING])
                ->orderByDesc('submitted_at')->orderByDesc('created_at')->first();
        }
        $activity=$desk?->summary($user,$current_airport,$last_pirep,array_intersect_key($sources,$visible)) ?? [];
        $nextLeg=array_intersect_key($visible,array_flip(['hero','intro','departures','services']))?$desk?->current($user):null;
        $points=$activity['pilot.points']??null;
    @endphp
    @if($preview && app('router')->has('opensimthemes.admin.dashboard'))
        <p class="alert alert-info">Administrator preview · {{ isset($state['draft'])?'Draft':'Published layout' }} · <a href="{{ route('opensimthemes.admin.dashboard') }}">Edit dashboard</a></p>
    @endif
    <style>
    .hz-board,.hz-board .hz-column{display:grid;gap:var(--gap);grid-template-columns:minmax(0,1fr);align-content:start}
    .hz-board .hz-columns{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1fr);gap:var(--gap)}
    .hz-board .hz-columns:not(:has(>.hz-column:nth-child(2))){grid-template-columns:minmax(0,1fr)}
    .hz-board :is(.hz-column,.hz-columns):not(:has([data-widget]>:is(section,dl))){display:none}
    .hz-board .hz-columns:has(>.hz-column:not(:has(>[data-widget]>:is(section,dl)))){grid-template-columns:minmax(0,1fr)}
    .hz-board .hz-column>*{min-width:0;margin-bottom:0!important;overflow-wrap:anywhere}
    .hz-board .hz-notice{border-inline-start:5px solid var(--sun)}
    .hz-board .hz-bulletins .card{box-shadow:none;margin:0}
    .hz-board .hz-bulletins .card-header{display:none}
    .hz-board .hz-bulletins .card-body{padding:0}
    .hz-board .hz-bulletins img{max-width:100%;height:auto}
    .hz-board .hz-tool-grid{grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))}
    .hz-board .hz-departures .hz-tool-grid{grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr))}
    .hz-board:has(.hz-column>[data-widget]>:is(section,dl)) .hz-empty-board{display:none}
    @media(max-width:600px){
        .hz-board .hz-departures .hz-tool-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .hz-board .hz-stats.hz-five div:last-child{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;border:0}
        .hz-board .hz-stats.hz-five div:last-child dd{margin:0}
    }
    @media(min-width:761px){.hz-board .hz-hero{padding-block:28px}.hz-board .hz-hero h1{font-size:clamp(34px,3vw,48px)}}
    @media(max-width:991px){
        .hz-board .hz-columns{display:flex;flex-direction:column}
        .hz-board .hz-columns>.hz-column{display:contents}
        .hz-board .hz-columns>.hz-column:last-child>[data-widget=weather]:first-child{order:-1}
    }
    </style>
    @include('dashboard.card-style')
    <div class="hz-board" @if($canvas) data-canvas inert @endif>
        @foreach(['top','main','side','bottom'] as $area)
            @if($area==='main')<div class="hz-columns">@endif
            <div class="hz-column" data-zone="{{ $area }}">
                @foreach($visible as $key=>$item)
                    @if($item['area']===$area)
                        <div data-widget="{{ $key }}" data-height="{{ $item['height']??'auto' }}" data-size="{{ $item['width']??'full' }}" data-skin="{{ $item['style']??'plain' }}"
                             data-spacing="{{ $item['spacing']??'normal' }}" data-corners="{{ $item['corners']??'theme' }}"
                             style="--card-accent:{{ preg_match('/^#[a-fA-F0-9]{6}$/D',$item['accent']??'')?$item['accent']:'#1756C5' }}">
                            @if(str_starts_with($key,'custom-'))
                                @include('dashboard.custom')
                            @else
                                @include('dashboard.widget')
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            @if($area==='side')</div>@endif
        @endforeach
        <section class="hz-panel hz-empty-board">
            <h2>No activity to show right now</h2>
            <a href="{{ route('frontend.flights.index') }}">Find a flight ↗</a>
        </section>
    </div>
    @if($canvas)
        <template id="hz-custom-template"><div data-widget="">@include('dashboard.custom',['item'=>[]])</div></template>
    @endif
@endsection
