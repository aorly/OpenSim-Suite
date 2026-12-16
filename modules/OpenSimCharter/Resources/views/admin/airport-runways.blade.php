<style>
.os-airport-rwy{padding:16px 20px}
.os-airport-rwy header{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.os-airport-rwy header strong{font-size:17px}
.os-airport-rwy small{display:block;margin-top:3px}
.os-airport-rwy .table{margin:14px 0 0;white-space:nowrap}
#airports-table .os-rwy-link{display:block;font-size:12px;white-space:nowrap;margin-top:3px}
</style>
<section class="card os-airport-rwy">
@if($editing)
    @php($rows=$directions->get($editing->id,collect()))
    <header>
        <div><strong>{{ $editing->icao }} · Runways</strong>
        <small>{{ $rows->isEmpty() ? 'No runway directions recorded.' : 'Distances in metres · A dash uses the full runway length.' }}</small></div>
        <a class="btn btn-primary btn-sm" href="{{ route('opensimcharter.manage.runways',['airport'=>$editing->id]) }}">{{ $rows->isEmpty()?'Add runway':'Manage runways' }} →</a>
    </header>
    @if($rows->isNotEmpty())
    <div style="overflow:auto"><table class="table">
        <thead><tr><th>Direction</th><th>Length × width</th><th>TORA</th><th>LDA</th><th>Surface</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($rows as $row)
            <tr><th scope="row">{{ $row->designator }}</th>
                <td>{{ number_format($row->length_m) }} × {{ $row->width_m }}</td>
                <td>{{ $row->tora_m ?? '—' }}</td><td>{{ $row->lda_m ?? '—' }}</td>
                <td>{{ $row->surface==='UNKNOWN'?'Unconfirmed':ucfirst(strtolower($row->surface)) }}</td>
                <td>{{ $row->surface==='UNKNOWN'?'Pending review · Disabled':($row->closed?'Closed':'Open') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
@else
    <header>
        <div><strong>Airline airports</strong> · <a href="{{ route('admin.airports.index') }}">All airports</a>
        <small>{{ $directions->count() }} of {{ $airports->count() }} airports on this page have runway data · {{ $directions->flatten(1)->where('surface','UNKNOWN')->count() }} directions pending review</small></div>
        <a class="btn btn-primary btn-sm" href="{{ route('opensimcharter.manage.runways') }}">Manage runways →</a>
    </header>
    @foreach($airports as $a)
        @php($rows=$directions->get($a->id,collect()))
        <template data-airport-edit="{{ route('admin.airports.edit',$a->id) }}">
            <a class="os-rwy-link" href="{{ route('opensimcharter.manage.runways',['airport'=>$a->id]) }}"
               aria-label="Manage {{ $a->icao }} runways" title="{{ $rows->pluck('designator')->join(' · ') }}">
                @if($rows->isEmpty()) + Add runway
                @else {{ $rows->count() }} dirs · {{ number_format($rows->max('length_m')) }} m
                    @if($rows->contains('surface','UNKNOWN')) · Review @endif
                @endif
            </a>
        </template>
    @endforeach
    <script>
    document.addEventListener('DOMContentLoaded',()=>{
        const links=new Map(Array.from(document.querySelectorAll('template[data-airport-edit]'), t=>[t.dataset.airportEdit,t]));
        for(const link of document.querySelectorAll('#airports-table tbody td:first-child a')){
            const template=links.get(link.href);
            if(template)link.after(template.content.cloneNode(true));
        }
    });
    </script>
@endif
</section>
