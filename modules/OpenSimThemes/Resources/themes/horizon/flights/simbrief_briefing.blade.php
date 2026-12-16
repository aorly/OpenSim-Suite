@extends('app')
@section('title','SimBrief briefing')
@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endsection
@section('content')
@php
    $xml=$simbrief->xml;
    $dep=(string)$xml->origin->icao_code;
    $arr=(string)$xml->destination->icao_code;
    $route=trim((string)$xml->general->route);
    $generated=(int)$xml->params->time_generated;
    $unit=strtolower((string)$xml->params->units)==='kgs'?'kg':strtolower((string)$xml->params->units);
    $number=fn($v,$suffix='')=>is_numeric((string)$v)?number_format((float)$v).$suffix:'—';
    $duration=fn($t)=>is_numeric((string)$t)?sprintf('%dh %02dm',intdiv((int)$t,3600),intdiv((int)$t%3600,60)):'—';
    $utc=fn($t)=>(int)$t>0?gmdate('H:i',(int)$t):'—';
    $web=fn($v)=>preg_match('~^https?://~i',(string)$v) && filter_var((string)$v,FILTER_VALIDATE_URL);
    $pdf=(string)$xml->files->pdf->link;
    if($pdf && !$web($pdf)) $pdf=(string)$xml->files->directory.$pdf;
    $files=$simbrief->files->filter(fn($item)=>$web($item['url']))->unique('url')->values();
    $charts=$simbrief->images->filter(fn($item)=>$web($item['url']));
    $points=[];
    $point=function($node,$name,$role)use(&$points,$number,$duration){
        $lat=(string)$node->pos_lat;$lng=(string)$node->pos_long;
        $valid=is_numeric($lat)&&is_numeric($lng)&&abs((float)$lat)<=90&&abs((float)$lng)<=180;
        $points[]=['name'=>$name,'role'=>$role,'pos'=>$valid?[(float)$lat,(float)$lng]:null,
            'via'=>(string)$node->via_airway,'alt'=>$number($node->altitude_feet??$node->elevation,' ft'),
            'time'=>$duration($node->time_total??null),'speed'=>$number($node->groundspeed??null,' kt')];
    };
    $point($xml->origin,$dep,'Departure');
    foreach($xml->navlog->fix??[] as $fix)$point($fix,(string)$fix->ident,'Waypoint');
    if(count($points)>1 && end($points)['name']===$arr && end($points)['pos']){
        $points[count($points)-1]['role']='Arrival';
    }else $point($xml->destination,$arr,'Arrival');
    $static=(string)$xml->params->static_id;
@endphp
@include('flights.plan-style')
@include('flights.briefing-style')
<div class="hz-sb sb-brief">
    <header class="sb-sector">
        <div>
            <div class="sb-kicker">SimBrief · {{ $xml->general->icao_airline }}{{ $xml->general->flight_number }}</div>
            <h1>{{ $dep }} <i class="bi bi-airplane-fill" aria-hidden="true"></i> {{ $arr }}</h1>
        </div>
        <div class="sb-meta">
            <div>Aircraft<strong title="{{ $xml->aircraft->name }}">{{ $xml->aircraft->reg }} · {{ (string)$xml->aircraft->icao_code ?: $xml->aircraft->name }}</strong></div>
            <div>Out → In (UTC)<strong>{{ $utc($xml->times->est_out) }} → {{ $utc($xml->times->est_in) }}</strong></div>
            <div>Block time<strong>{{ $duration($xml->times->est_block) }}</strong></div>
        </div>
    </header>
    <div class="bf-tools">
        <span class="hz-sub">Saved briefing @if($generated)· {{ gmdate('d M Y · H:i',$generated) }} UTC @endif</span>
        <div>
            @if($flight)
                <a href="{{ route('frontend.simbrief.generate_new',[$simbrief->id]) }}" onclick="return confirm('Replace this briefing with a new plan?')">Replan</a>
            @endif
            @if(!$simbrief->pirep_id)<a class="btn btn-primary" href="{{ route('frontend.simbrief.prefile',[$simbrief->id]) }}">Prefile PIREP →</a>@endif
            @if($acars_plugin && ($bid || $flight))<a class="btn btn-primary" href="vmsacars:{{ $bid?'bid/'.$bid->id:'flight/'.$flight->id }}">Load in vmsACARS</a>@endif
        </div>
    </div>
    @foreach(['Dispatcher'=>$xml->general->dx_rmk,'System'=>$xml->general->sys_rmk] as $source=>$remark)
        @if(trim((string)$remark)!=='')<div class="sb-note"><strong>{{ $source }}</strong> {{ $remark }}</div>@endif
    @endforeach
    <div class="sb-columns">
        <section class="hz-panel bf-route">
            <div class="bf-tools"><h2>Route · {{ $number($xml->general->route_distance,' NM') }}</h2>
                <div><button class="bf-link" type="button" id="bf-fit">Fit route</button><button class="bf-link" type="button" id="bf-expand" aria-expanded="false">Expand</button></div>
            </div>
            <div id="bf-map" aria-label="Planned route map"></div>
            <div id="bf-status" role="status" class="hz-sub"></div>
            <div class="bf-tools bf-fix">
                <select id="bf-waypoint" class="form-select" aria-label="Inspect waypoint">
                    @foreach($points as $i=>$p)<option value="{{ $i }}">{{ $p['name'] }}</option>@endforeach
                </select>
                <output id="bf-readout"></output>
            </div>
            <div class="bf-tools"><b>ATC route</b>@if($route)<button class="bf-link" type="button" id="bf-copy">Copy route</button>@endif</div>
            <div id="bf-route-text" class="font-monospace">{{ $route ?: 'No route supplied' }}</div>
        </section>
        <aside class="hz-panel">
            <h2>Dispatch summary</h2>
            <dl>
                <div><dt>Runways</dt><dd>{{ (string)$xml->origin->plan_rwy ?: '—' }} → {{ (string)$xml->destination->plan_rwy ?: '—' }}</dd></div>
                <div><dt>Alternate</dt><dd>{{ (string)$xml->alternate->icao_code ?: '—' }}</dd></div>
                <div><dt>En route</dt><dd>{{ $duration($xml->times->est_time_enroute) }}</dd></div>
                <div><dt>Initial cruise</dt><dd>{{ $number($xml->general->initial_altitude,' ft') }}</dd></div>
                @foreach(['Block fuel'=>$xml->fuel->plan_ramp,'Trip fuel'=>$xml->fuel->enroute_burn,'Reserve'=>$xml->fuel->reserve,'Payload'=>$xml->weights->payload] as $k=>$v)
                    <div><dt>{{ $k }}</dt><dd>{{ $number($v,' '.$unit) }}</dd></div>
                @endforeach
            </dl>
            <a href="#bf-document" class="btn btn-primary w-100" id="bf-open">Read flight plan</a>
            @if($web($pdf))<a class="bf-pdf" href="{{ $pdf }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-file-earmark-pdf"></i> Open PDF ↗</a>@endif
        </aside>
    </div>
    @include('horizon-plan')
</div>
@endsection
@section('scripts')
@include('flights.briefing-script')
@endsection
