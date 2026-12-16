@extends('app')
@section('title','SimBrief flight plan')
@section('content')
@php
    $outputUrl=route('frontend.simbrief.briefing',['']);
    $block=(int)$flight->flight_time;
    $unit=setting('units.weight');
    $journey=app()->bound('horizon.desk') ? app('horizon.desk')->current(auth()->user()) : null;
    $sameFlight=($journey['leg']->id??null)===$flight->id;
@endphp
@include('flights.plan-style')
<form id="sbapiform" class="hz-sb" onsubmit="return false">
    <header class="sb-sector">
        <div>
            <div class="sb-kicker">SimBrief · {{ $flight->ident }}</div>
            <h1>{{ $flight->dpt_airport_id }} <i class="bi bi-airplane-fill" aria-hidden="true"></i> {{ $flight->arr_airport_id }}</h1>
        </div>
        <div class="sb-meta">
            <div>Aircraft<strong>{{ $aircraft->registration }} · {{ $aircraft->icao }}</strong></div>
            <div>Block time<strong>@minutestotime($block)</strong></div>
            @if($flight->dpt_time)<div>Scheduled<strong>{{ $flight->dpt_time }}</strong></div>@endif
        </div>
    </header>
    @if($sameFlight && !empty($journey['note']))
        <div class="sb-note"><i class="bi bi-info-circle"></i> {{ $journey['note'] }}
            @if($journey['url']!==request()->fullUrl())<a href="{{ $journey['url'] }}">{{ $journey['action'] }} →</a>@endif
        </div>
    @endif
    <div class="sb-columns">
        <section class="hz-panel">
            <h2>Flight plan</h2>
            <div class="sb-fields">
                <label>Departure (UTC)<input required type="datetime-local" class="form-control" id="sb-utc"></label>
                @if(setting('simbrief.callsign', true))
                    <label>ATC callsign<input readonly class="form-control" name="callsign" value="{{ $user->ident }}"></label>
                @else
            <label>ATC callsign
                <select name="callsign" class="form-select">
                @if(filled($flight->callsign))
                <option value="{{ optional($flight->airline)->icao.$flight->callsign }}" selected>{{ optional($flight->airline)->icao.$flight->callsign }}</option>
                @endif
                <option value="{{ optional($flight->airline)->icao.$flight->flight_number }}">{{ optional($flight->airline)->icao.$flight->flight_number }}</option>
                @if(filled($user->callsign))
                <option value="{{ optional($flight->airline)->icao.$user->callsign }}">{{ optional($flight->airline)->icao.$user->callsign }}</option>
                @endif
                <option value="{{ $user->ident }}">{{ $user->ident }}</option>
                </select>
            </label>
                @endif
                <label>Alternate ICAO<input name="altn" class="form-control" maxlength="4" value="{{ $flight->alt_airport_id ?: 'AUTO' }}"></label>
                <label>Cruise level (FL)<input id="fl" name="fl" class="form-control" maxlength="5" placeholder="Auto" value="{{ $flight->level ?: '' }}"></label>
                <label class="sb-route">ATC route<textarea name="route" rows="2" class="form-control font-monospace" placeholder="Auto">{{ $flight->route }}</textarea></label>
            </div>
            <details><summary>Fuel &amp; routing</summary><div class="sb-fields">
            <label>Contingency fuel
                <select name="contpct" class="form-select">
                <option value="0">None</option>
                <option value="auto">AUTO</option>
                <option value="easa">EASA</option>
                <option value="0.03/5">3% or 05 MIN</option>
                <option value="0.03/10">3% or 10 MIN</option>
                <option value="0.03/15">3% or 15 MIN</option>
                <option value="0.05/5" selected>5% or 05 MIN</option>
                <option value="0.05/10">5% or 10 MIN</option>
                <option value="0.05/15">5% or 15 MIN</option>
                <option value="0.03">3%</option>
                <option value="0.05">5%</option>
                <option value="0.1">10%</option>
                <option value="0.15">15%</option>
                <option value="3">03 MIN</option>
                <option value="5">05 MIN</option>
                <option value="10">10 MIN</option>
                <option value="15">15 MIN</option>
                </select>
            </label>
            <label>Reserve fuel
                <select name="resvrule" class="form-select">
                <option value="auto">AUTO</option>
                <option value="0">0 MIN</option>
                <option value="15">15 MIN</option>
                <option value="30" selected>30 MIN</option>
                <option value="45">45 MIN</option>
                <option value="60">60 MIN</option>
                <option value="75">75 MIN</option>
                <option value="90">90 MIN</option>
                </select>
            </label>
            <label>SID / STAR
                <select name="find_sidstar" class="form-select">
                <option value="C">Conventional</option>
                <option value="R" selected>RNAV</option>
                </select>
            </label>
            <label>Step climbs
                <select id="stepclimbs" name="stepclimbs" class="form-select">
                <option value="0" selected>Disabled</option>
                <option value="1">Enabled</option>
                </select>
            </label>
            <label>ETOPS
                <select name="etops" class="form-select">
                <option value="0" selected>Disabled</option>
                <option value="1">Enabled</option>
                </select>
            </label>
            </div></details>
            <details><summary>Briefing options</summary><div class="sb-fields">
            <label>Document format
                <select name="planformat" class="form-select">
                <option selected value="lido">LIDO</option>
                <option value="aal" >American Airlines</option>
                <option value="aca" >Air Canada</option>
                <option value="afr" >Air France (2012)</option>
                <option value="afr2017" >Air France (2017)</option>
                <option value="awe" >US Airways</option>
                <option value="baw" >British Airways</option>
                <option value="ber" >Air Berlin</option>
                <option value="dal" >Delta Air Lines</option>
                <option value="dlh" >Lufthansa</option>
                <option value="ein" >Aer Lingus</option>
                <option value="etd" >Etihad Airways</option>
                <option value="ezy" >easyJet</option>
                <option value="gwi" >Germanwings</option>
                <option value="jbu" >JetBlue Airways</option>
                <option value="jza" >Jazz Aviation</option>
                <option value="klm" >KLM Royal Dutch Airlines</option>
                <option value="qfa" >Qantas</option>
                <option value="ryr" >Ryanair</option>
                <option value="swa" >Southwest Airlines</option>
                <option value="thy" >Turkish Airlines</option>
                <option value="uae" >Emirates Airline</option>
                <option value="ual" >United Airlines (2012)</option>
                <option value="ual f:wz" >United Airlines (2018)</option>
                </select>
            </label>
            <label>Weight units
                <select id="kgslbs" name="units" class="form-select">
                @if(setting('units.weight') === 'kg')
                <option value="KGS" selected>KGS</option>
                <option value="LBS">LBS</option>
                @else
                <option value="KGS">KGS</option>
                <option value="LBS" selected>LBS</option>
                @endif
                </select>
            </label>
            <label>Detailed navlog
                <select name="navlog" class="form-select">
                <option value="0">Disabled</option>
                <option value="1" selected>Enabled</option>
                </select>
            </label>
            <label>Takeoff and landing report
                <select name="tlr" class="form-select">
                <option value="0">Disabled</option>
                <option value="1" selected>Enabled</option>
                </select>
            </label>
            <label>Airport NOTAMs
                <select name="notams" class="form-select">
                <option value="0">Disabled</</option>
                <option value="1" selected>Enabled</option>
                </select>
            </label>
            <label>Airspace NOTAMs
                <select name="firnot" class="form-select">
                <option value="0" selected>Disabled</option>
                <option value="1">Enabled</option>
                </select>
            </label>
            <label>Maps
                <select name="maps" class="form-select">
                <option value="detail" selected>Detailed</option>
                <option value="simple">Simple</option>
                <option value="none">None</option>
                </select>
            </label>
            </div></details>
        </section>
        <aside class="hz-panel">
            <h2>Dispatch summary</h2>
            @if(isset($osLoad))<small>Simulated load · {{ $osLoad['mode'] }}</small>@endif
            @if(!isset($osLoad) && empty($pax_load_sheet) && empty($cargo_load_sheet) && empty($tpayload) && empty($tpaxload))
                <p>No load configuration available.</p>
            @else
                <dl>
                    @if($tpaxfig || isset($osLoad))<div><dt>Passengers</dt><dd>{{ number_format($tpaxfig) }}</dd></div>@endif
                    @if($tcargoload || isset($osLoad))<div><dt>Cargo</dt><dd>{{ number_format($tcargoload) }} {{ $unit }} @if(isset($osLoad) && $unit !== 'kg') · {{ number_format($osLoad['kg']) }} kg @endif</dd></div>@endif
                    <div><dt>Payload</dt><dd>{{ number_format($tpayload) }} {{ $unit }}</dd></div>
                </dl>
                <details><summary>Load breakdown</summary><dl>
                    @foreach($pax_load_sheet as $fare)
                        <div><dt>{{ $fare['name'] }}</dt><dd>{{ $fare['count'] }} / {{ $fare['capacity'] }}</dd></div>
                    @endforeach
                    @foreach($cargo_load_sheet as $fare)
                        <div><dt>{{ $fare['name'] }}</dt><dd>{{ number_format($fare['count']) }} {{ $unit }}</dd></div>
                    @endforeach
                    @if($tpaxfig || isset($osLoad))
                        <div><dt>Passenger weight</dt><dd>{{ number_format($tpaxload) }} {{ $unit }}</dd></div>
                        <div><dt>Baggage</dt><dd>{{ number_format($tbagload) }} {{ $unit }}</dd></div>
                    @endif
                </dl></details>
            @endif
            @if(isset($osLoad))
                @includeIf('opensimloadsheet::manifest',['load'=>$osLoad])
            @endif
            <dl>
                <div><dt>Contingency</dt><dd data-field="contpct"></dd></div>
                <div><dt>Reserve</dt><dd data-field="resvrule"></dd></div>
                <div><dt>Briefing</dt><dd><span data-field="planformat"></span> · <span data-field="units"></span></dd></div>
            </dl>
            <button type="button" class="btn btn-primary w-100" id="sb-create">Generate briefing <i class="bi bi-arrow-up-right"></i></button>
            <small>SimBrief opens in a new window.</small>
            <p role="alert" hidden id="sb-failure">SimBrief could not start. Reload this page and try again.</p>
        </aside>
    </div>
    <input type="hidden" name="orig" value="{{ $flight->dpt_airport_id }}">
    <input type="hidden" name="dest" value="{{ $flight->arr_airport_id }}">
    <input type="hidden" name="reg" value="{{ $aircraft->registration }}">
    <input type="hidden" name="type" value="{{ $aircraft->simbrief_type ?: ($aircraft->subfleet?->simbrief_type ?: $aircraft->icao) }}">
      <input type="hidden" name="acdata" value="{'paxwgt':{{ round($pax_weight) }}, 'bagwgt': {{ round($bag_weight) }}}">
      @if($tpaxfig || isset($osLoad))
        <input type="hidden" name="pax" value="{{ $tpaxfig }}">
      @elseif(!$tpaxfig && $tcargoload)
        <input type="hidden" name="pax" value="0">
      @endif
      @if($tcargoload || isset($osLoad))
        <input type='hidden' name='cargo' value="{{ number_format(($tcargoload / 1000),3,'.','') }}">
      @endif
    @if(isset($tpayload) && $tpayload > 0)
      <input type="hidden" name="manualrmk" value="Load Distribution {{ $loaddist }}">
    @endif
    <input type="hidden" name="airline" value="{{ $flight->airline->icao }}">
    <input type="hidden" name="fltnum" value="{{ $flight->flight_number }}">
    @if(setting('simbrief.name_private', true))
      <input type="hidden" name="cpt" value="{{ $user->name_private }}">
    @endif
    <input type="hidden" id="steh" name="steh" maxlength="2">
    <input type="hidden" id="stem" name="stem" maxlength="2">
    <input type="hidden" id="date" name="date" maxlength="9">
    <input type="hidden" id="deph" name="deph" maxlength="2">
    <input type="hidden" id="depm" name="depm" maxlength="2">
    <input type="hidden" name="selcal" value="{{ $aircraft->selcal ?? 'FK-NS'}}">
    <input type="hidden" name="omit_sids" value="0">
    <input type="hidden" name="omit_stars" value="0">
    <input type="hidden" name="cruise" value="CI">
    <input type="hidden" name="civalue" value="AUTO">
    <input type="hidden" name="static_id" value="{{ $static_id }}">
</form>
@endsection
@section('scripts')
<script src="{{public_asset('/assets/global/js/simbrief.apiv1.js')}}"></script>
<script>
(()=>{
    const form=document.getElementById('sbapiform'),fields=form.elements;
    const departure=document.getElementById('sb-utc');
    departure.value=new Date(Math.ceil((Date.now()+45*60000)/300000)*300000).toISOString().slice(0,16);
    function refresh(){
        @if(isset($osLoad))
        fields.cargo.value=(Math.round({{ $osLoad['kg'] }}*(fields.units.value==='LBS'?2.205:1))/1000).toFixed(3);
        @endif
        const [date,time]=departure.value.split('T');
        if(time){
            const [year,month,day]=date.split('-');
            fields.date.value=day+'JANFEBMARAPRMAYJUNJULAUGSEPOCTNOVDEC'.slice((month-1)*3,month*3)+year;
            [fields.deph.value,fields.depm.value]=time.split(':');
        }
        fields.steh.value={{ intdiv($block,60) }};
        fields.stem.value={{ $block%60 }};
        fields.fl.disabled=fields.stepclimbs.value==='1';
        form.querySelectorAll('[data-field]').forEach(node=>node.textContent=fields[node.dataset.field].selectedOptions[0].textContent.trim());
    }
    refresh();
    form.addEventListener('change',refresh);
    document.getElementById('sb-create').onclick=()=>{
        if(!form.reportValidity())return;
        refresh();
        fields.route.value=fields.route.value.replace(/\s+/g," ").trim();
        fields.altn.value=fields.altn.value.trim().toUpperCase()||'AUTO';
        if(typeof simbriefsubmit!=='function'){document.getElementById('sb-failure').hidden=false;return}
        simbriefsubmit(@json((string)$flight->id),@json((string)$aircraft->id),@json($outputUrl));
    };
})();
</script>
@endsection
