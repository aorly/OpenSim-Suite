@extends('opensimcore::admin-layout')
@section('title', 'Shared cockpit')
@section('os_intro')Manage flight pairings, crew applications and matching.@endsection
@section('os_actions')
<a href="{{ url('/shared-cockpit') }}">Pilot view</a>
<button type="button" class="btn-danger" data-toggle="modal" data-target="#purgeModal">Purge stale</button>
<button type="button" class="btn-primary" data-toggle="modal" data-target="#createPairingModal">New pairing</button>
@endsection
@section('os_body')
<div>

  <div class="os-metrics">
    @foreach(['total_listings'=>'Total flights','open_count'=>'Open decks','paired_count'=>'Paired crews','completed_count'=>'Completed','cancelled_count'=>'Cancelled','total_requests'=>'Applications'] as $key=>$label)
      <div><span>{{ $label }}</span><strong>{{ $stats[$key] }}</strong></div>
    @endforeach
  </div>

  {{-- Main Listings Card --}}
  <div class="card">
    <div class="header">
      <div>
        <h4 class="title">
          <i class="pe-7s-plane text-primary" style="font-size: 20px; margin-right: 6px; vertical-align: middle;"></i> Flight Deck Pairings Inventory
        </h4>
        <p class="category" style="margin: 4px 0 0 0; color: var(--muted); font-size: 13px;">All registered flights across MSFS, X-Plane, and Prepar3D</p>
      </div>

      {{-- Search / Filter Form --}}
      <form method="GET" action="{{ url('/admin/shared-cockpit') }}" class="form-inline" style="margin-top: 8px;">
        <div class="form-group" style="margin-right: 6px;">
          <input type="text" name="search" value="{{ $filters['search'] }}" class="form-control input-sm" placeholder="Search flight, ICAO, pilot..." style="border-radius: 8px;">
        </div>
        <div class="form-group" style="margin-right: 6px;">
          <select name="status" class="form-control input-sm" onchange="this.form.submit()" style="border-radius: 8px;">
            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
            <option value="open" {{ $filters['status'] === 'open' ? 'selected' : '' }}>Open</option>
            <option value="paired" {{ $filters['status'] === 'paired' ? 'selected' : '' }}>Paired</option>
            <option value="completed" {{ $filters['status'] === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="cancelled" {{ $filters['status'] === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
          </select>
        </div>
        <div class="form-group" style="margin-right: 6px;">
          <select name="simulator" class="form-control input-sm" onchange="this.form.submit()" style="border-radius: 8px;">
            <option value="all" {{ $filters['simulator'] === 'all' ? 'selected' : '' }}>All Simulators</option>
            <option value="MSFS 2024" {{ $filters['simulator'] === 'MSFS 2024' ? 'selected' : '' }}>MSFS 2024</option>
            <option value="MSFS 2020" {{ $filters['simulator'] === 'MSFS 2020' ? 'selected' : '' }}>MSFS 2020</option>
            <option value="X-Plane 12" {{ $filters['simulator'] === 'X-Plane 12' ? 'selected' : '' }}>X-Plane 12</option>
            <option value="Prepar3D" {{ $filters['simulator'] === 'Prepar3D' ? 'selected' : '' }}>Prepar3D</option>
          </select>
        </div>
        <button type="submit" class="btn btn-default btn-sm btn-fill" style="border-radius: 8px;">Filter</button>
      </form>
    </div>

    <div class="content table-responsive table-full-width">
      @if($listings->isEmpty())
        <div style="text-align: center; padding: 40px 0; color: var(--muted);">
          <i class="pe-7s-info" style="font-size: 38px; display: block; margin-bottom: 10px;"></i>
          <strong>No flight deck pairings found matching your criteria.</strong>
        </div>
      @else
        <table class="table table-hover table-striped align-middle">
          <thead>
            <tr>
              <th>Flight &amp; Route</th>
              <th>Host Aviator</th>
              <th>Aircraft &amp; Platform</th>
              <th>Departure Time</th>
              <th>Crew Pairing</th>
              <th>Status</th>
              <th class="text-center">Apps</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($listings as $listing)
            <tr>
              <td>
                <strong style="color: var(--accent); font-family: monospace; font-size: 14px;">{{ $listing->flight_number }}</strong>
                <div style="font-size: 12px; color: var(--ink); margin-top: 2px;">
                  <span class="label label-default" style="font-family: monospace;">{{ $listing->dpt_airport_id }}</span>
                  <i class="fa fa-arrow-right text-muted" style="font-size: 10px; margin: 0 4px;"></i>
                  <span class="label label-default" style="font-family: monospace;">{{ $listing->arr_airport_id }}</span>
                </div>
              </td>
              <td>
                <div style="font-weight: 600; color: var(--ink); font-size: 13px;">{{ $listing->user->name ?? 'Host Pilot' }}</div>
                @if($listing->discord_tag)
                  <div style="font-size: 11.5px; color: #5856d6;"><i class="fa fa-comments"></i> {{ $listing->discord_tag }}</div>
                @endif
              </td>
              <td>
                <div style="font-size: 13px; font-weight: 600; color: var(--ink);">{{ $listing->aircraft_type }}</div>
                <div style="font-size: 11px; color: var(--muted); margin-top: 2px;">
                  <span class="badge" style="background-color: #f1f2f6; color: #333; font-weight: normal;">{{ $listing->simulator }}</span>
                  <span class="badge" style="background-color: #f1f2f6; color: #333; font-weight: normal;">{{ $listing->connection_tool }}</span>
                </div>
              </td>
              <td>
                <div style="font-weight: 600; font-family: monospace; font-size: 12.5px;">
                  {{ \Carbon\Carbon::parse($listing->departure_time)->format('M d, H:i') }} UTC
                </div>
                <div style="font-size: 11px; color: var(--muted);">
                  {{ \Carbon\Carbon::parse($listing->departure_time)->diffForHumans() }}
                </div>
              </td>
              <td>
                <div style="font-size: 12px; color: var(--muted);">{{ $listing->required_role }}</div>
                @if($listing->status === 'paired' && $listing->paired_user)
                  <span class="badge" style="background-color: var(--accent); color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                    <i class="fa fa-check"></i> {{ $listing->paired_user->name }}
                  </span>
                @else
                  <span style="font-size: 11px; color: var(--muted); font-style: italic;">Awaiting Partner</span>
                @endif
              </td>
              <td>
                @if($listing->status === 'open')
                  <span class="label label-success" style="font-size: 11px;">OPEN</span>
                @elseif($listing->status === 'paired')
                  <span class="label label-primary" style="font-size: 11px; background-color: var(--accent);">PAIRED</span>
                @elseif($listing->status === 'completed')
                  <span class="label label-info" style="font-size: 11px;">COMPLETED</span>
                @else
                  <span class="label label-default" style="font-size: 11px;">CANCELLED</span>
                @endif
              </td>
              <td class="text-center">
                @php $countReqs = count($listing->requests); @endphp
                @if($countReqs > 0)
                  <span class="badge" style="background-color: #ff9500; color: #fff; font-family: monospace;">{{ $countReqs }}</span>
                @else
                  <span class="text-muted" style="font-size: 12px;">0</span>
                @endif
              </td>
              <td class="text-right">
                {{-- Quick status dropdown --}}
                <div class="btn-group">
                  <button type="button" class="btn btn-default btn-xs dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Change Status">
                    <i class="fa fa-exchange"></i> <span class="caret"></span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-right" style="border-radius: 8px; box-shadow: 0 4px 14px rgba(0,0,0,0.1);">
                    <li>
                      <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/status') }}">
                        @csrf
                        <input type="hidden" name="status" value="open">
                        <button type="submit" class="btn btn-link btn-sm text-left" style="width: 100%; text-align: left; color: #34c759; padding: 6px 16px;">
                          <i class="fa fa-door-open"></i> Set Open
                        </button>
                      </form>
                    </li>
                    <li>
                      <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/status') }}">
                        @csrf
                        <input type="hidden" name="status" value="paired">
                        <button type="submit" class="btn btn-link btn-sm text-left" style="width: 100%; text-align: left; color: var(--accent); padding: 6px 16px;">
                          <i class="fa fa-user"></i> Set Paired
                        </button>
                      </form>
                    </li>
                    <li>
                      <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/status') }}">
                        @csrf
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="btn btn-link btn-sm text-left" style="width: 100%; text-align: left; color: #5856d6; padding: 6px 16px;">
                          <i class="fa fa-check"></i> Set Completed
                        </button>
                      </form>
                    </li>
                    <li>
                      <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/status') }}">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn btn-link btn-sm text-left" style="width: 100%; text-align: left; color: #8e8e93; padding: 6px 16px;">
                          <i class="fa fa-ban"></i> Set Cancelled
                        </button>
                      </form>
                    </li>
                  </ul>
                </div>

                {{-- Edit Button --}}
                <a href="{{ url('/admin/shared-cockpit/' . $listing->id . '/edit') }}" class="btn btn-default btn-xs" title="Edit Flight Details">
                  <i class="fa fa-pencil"></i>
                </a>

                {{-- Delete Form --}}
                <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/delete') }}" style="display: inline-block;" onsubmit="return confirm('Delete this flight pairing?');">
                  @csrf
                  <button type="submit" class="btn btn-danger btn-xs btn-fill" title="Delete Flight" onclick="return confirm('Delete this flight pairing?');">
                    <i class="fa fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>

        {{-- Pagination --}}
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; padding: 0 10px;">
          <span style="font-size: 13px; color: var(--muted);">
            Showing {{ $listings->firstItem() ?? 0 }} to {{ $listings->lastItem() ?? 0 }} of {{ $listings->total() }} pairings
          </span>
          <div>
            {{ $listings->appends($filters)->links() }}
          </div>
        </div>
      @endif
    </div>
  </div>

  {{-- Applications Moderation Card --}}
  <div class="card">
    <div class="header">
      <h4 class="title">
        <i class="pe-7s-id text-warning" style="font-size: 20px; margin-right: 6px; vertical-align: middle;"></i> Co-Pilot Applications &amp; Moderation Queue
      </h4>
      <p class="category" style="margin: 4px 0 0 0; color: var(--muted); font-size: 13px;">Review and moderate pilot join pitches across all flight decks</p>
    </div>

    <div class="content table-responsive table-full-width">
      @if($recentRequests->isEmpty())
        <div style="text-align: center; padding: 30px 0; color: var(--muted);">
          <i class="pe-7s-mail" style="font-size: 34px; display: block; margin-bottom: 8px;"></i>
          <strong>No co-pilot applications on record.</strong>
        </div>
      @else
        <table class="table table-hover table-striped">
          <thead>
            <tr>
              <th>App #</th>
              <th>Target Flight</th>
              <th>Applicant Aviator</th>
              <th>Proposed Role</th>
              <th>Message / Briefing Note</th>
              <th>Submitted</th>
              <th>Status</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($recentRequests as $req)
            <tr>
              <td style="font-family: monospace; font-weight: 700; color: var(--muted);">#{{ $req->id }}</td>
              <td>
                @if($req->listing)
                  <strong style="color: var(--accent); font-family: monospace;">{{ $req->listing->flight_number }}</strong>
                  <div style="font-size: 11px; color: var(--muted);">{{ $req->listing->dpt_airport_id }} &rarr; {{ $req->listing->arr_airport_id }}</div>
                @else
                  <span class="text-muted" style="font-size: 11px; font-style: italic;">Flight Deleted</span>
                @endif
              </td>
              <td>
                <div style="font-weight: 600; color: var(--ink); font-size: 13px;">{{ $req->user->name ?? 'Unknown Pilot' }}</div>
                @if($req->discord_tag)
                  <div style="font-size: 11.5px; color: #5856d6;"><i class="fa fa-comments"></i> {{ $req->discord_tag }}</div>
                @endif
              </td>
              <td>
                <span class="badge" style="background-color: #f1f2f6; color: #333; font-weight: 600;">{{ $req->proposed_role }}</span>
              </td>
              <td>
                <div style="max-width: 320px; font-size: 12px; color: #555; word-break: break-word;">
                  {{ $req->message ?: 'No message provided.' }}
                </div>
              </td>
              <td style="font-size: 12px; color: var(--muted);">
                {{ $req->created_at->diffForHumans() }}
              </td>
              <td>
                @if($req->status === 'accepted')
                  <span class="label label-success" style="font-size: 10px;">ACCEPTED</span>
                @elseif($req->status === 'pending')
                  <span class="label label-warning" style="font-size: 10px;">PENDING</span>
                @else
                  <span class="label label-default" style="font-size: 10px;">{{ strtoupper($req->status) }}</span>
                @endif
              </td>
              <td class="text-right">
                @if($req->status === 'pending' && $req->listing && $req->listing->status === 'open')
                  <form method="POST" action="{{ url('/admin/shared-cockpit/requests/' . $req->id . '/accept') }}" style="display: inline-block;">
                    @csrf
                    <button type="submit" class="btn btn-success btn-xs btn-fill" title="Accept as Co-Pilot">
                      <i class="fa fa-check"></i> Pair
                    </button>
                  </form>
                @endif

                <form method="POST" action="{{ url('/admin/shared-cockpit/requests/' . $req->id . '/delete') }}" style="display: inline-block;" onsubmit="return confirm('Delete this application?');">
                  @csrf
                  <button type="submit" class="btn btn-danger btn-xs" title="Delete Application" onclick="return confirm('Delete this application?');">
                    <i class="fa fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>

        <div style="margin-top: 15px; padding: 0 10px;">
          {{ $recentRequests->links() }}
        </div>
      @endif
    </div>
  </div>

</div>

{{-- Keep Bootstrap dialogs outside the admin panel stacking context. --}}
<div class="os-admin os-dialogs" style="display:contents" id="os-crew-dialogs">
<div class="os-page">
{{-- MODAL: CREATE FLIGHT PAIRING --}}
<div class="modal fade" id="createPairingModal" tabindex="-1" role="dialog" aria-labelledby="createPairingModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 8px 30px rgba(0,0,0,0.15);">
      <form method="POST" action="{{ url('/admin/shared-cockpit/store') }}">
        @csrf
        <div class="modal-header" style="border-bottom: 1px solid rgba(0,0,0,0.06); padding: 20px 24px;">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="createPairingModalLabel" style="font-weight: 700; color: var(--ink);">
            <i class="pe-7s-plus text-primary" style="font-size: 22px; vertical-align: middle; margin-right: 6px;"></i> Create Flight Deck Pairing
          </h4>
        </div>
        <div class="modal-body" style="padding: 24px;">
          <div class="row">
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Host Aviator</label>
              <select name="user_id" class="form-control" style="border-radius: 8px;">
                @foreach($pilots as $p)
                  <option value="{{ $p->id }}" {{ Auth::id() === $p->id ? 'selected' : '' }}>
                    {{ $p->name }} ({{ $p->callsign ?? ('PIL'.$p->pilot_id) }})
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Flight Number <span class="text-danger">*</span></label>
              <input type="text" name="flight_number" class="form-control" placeholder="e.g. FL104" required style="border-radius: 8px;">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Departure Airport (ICAO) <span class="text-danger">*</span></label>
              <input type="text" name="dpt_airport_id" class="form-control" placeholder="LPPT" maxlength="4" required style="border-radius: 8px; text-transform: uppercase;">
            </div>
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Arrival Airport (ICAO) <span class="text-danger">*</span></label>
              <input type="text" name="arr_airport_id" class="form-control" placeholder="LPMA" maxlength="4" required style="border-radius: 8px; text-transform: uppercase;">
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Aircraft Type <span class="text-danger">*</span></label>
              <input type="text" name="aircraft_type" class="form-control" placeholder="e.g. Fenix A320 V2 (CFM)" required style="border-radius: 8px;">
            </div>
            <div class="col-md-6 form-group">
              <label style="font-weight: 600; font-size: 13px;">Departure Time (UTC) <span class="text-danger">*</span></label>
              <input type="datetime-local" name="departure_time" class="form-control" required style="border-radius: 8px;" value="{{ \Carbon\Carbon::now()->addHours(2)->format('Y-m-d\TH:i') }}">
            </div>
          </div>

          <div class="row">
            <div class="col-md-4 form-group">
              <label style="font-weight: 600; font-size: 13px;">Simulator <span class="text-danger">*</span></label>
              <select name="simulator" class="form-control" required style="border-radius: 8px;">
                <option value="MSFS 2024">MSFS 2024</option>
                <option value="MSFS 2020">MSFS 2020</option>
                <option value="X-Plane 12">X-Plane 12</option>
                <option value="Prepar3D">Prepar3D</option>
              </select>
            </div>
            <div class="col-md-4 form-group">
              <label style="font-weight: 600; font-size: 13px;">Connection Tool <span class="text-danger">*</span></label>
              <select name="connection_tool" class="form-control" required style="border-radius: 8px;">
                <option value="YourControls">YourControls</option>
                <option value="SmartCopilot">SmartCopilot</option>
                <option value="Shared Flight">Shared Flight</option>
                <option value="MSFS Built-in">MSFS Built-in</option>
                <option value="Other / Discord">Other / Discord</option>
              </select>
            </div>
            <div class="col-md-4 form-group">
              <label style="font-weight: 600; font-size: 13px;">Required Role <span class="text-danger">*</span></label>
              <select name="required_role" class="form-control" required style="border-radius: 8px;">
                <option value="First Officer (FO)">First Officer (FO)</option>
                <option value="Captain (PIC)">Captain (PIC)</option>
                <option value="Observer / Jumpseat">Observer / Jumpseat</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label style="font-weight: 600; font-size: 13px;">Host Discord Handle</label>
            <input type="text" name="discord_tag" class="form-control" placeholder="e.g. HostPilot#1234" style="border-radius: 8px;">
          </div>

          <div class="form-group">
            <label style="font-weight: 600; font-size: 13px;">Briefing &amp; Routing Notes</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="Route info, SimBrief OFP plan, VATSIM online participation, SOPs..." style="border-radius: 8px;"></textarea>
          </div>
        </div>
        <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.06); padding: 16px 24px;">
          <button type="button" class="btn btn-default btn-fill" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
          <button type="submit" class="btn btn-primary btn-fill" style="background-color: var(--accent); border: none; border-radius: 8px;">
            <i class="fa fa-paper-plane"></i> Create Flight
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- MODAL: MAINTENANCE PURGE --}}
<div class="modal fade" id="purgeModal" tabindex="-1" role="dialog" aria-labelledby="purgeModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 8px 30px rgba(0,0,0,0.15);">
      <form method="POST" action="{{ url('/admin/shared-cockpit/purge') }}">
        @csrf
        <div class="modal-header" style="border-bottom: 1px solid rgba(0,0,0,0.06); padding: 20px 24px;">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="purgeModalLabel" style="font-weight: 700; color: #ff3b30;">
            <i class="pe-7s-trash" style="font-size: 22px; vertical-align: middle; margin-right: 6px;"></i> Maintenance Purge
          </h4>
        </div>
        <div class="modal-body" style="padding: 24px;">
          <p class="text-muted" style="font-size: 13.5px; margin-bottom: 18px;">
            Safely delete old cancelled or completed flight pairings and their corresponding applicant records to keep the Shared Cockpit board relevant and performant.
          </p>
          <div class="form-group">
            <label style="font-weight: 600; font-size: 13px;">Retention Threshold</label>
            <select name="days" class="form-control" style="border-radius: 8px;">
              <option value="7">Older than 7 days</option>
              <option value="14">Older than 14 days</option>
              <option value="30">Older than 30 days</option>
              <option value="60">Older than 60 days</option>
            </select>
          </div>
          <div class="form-group">
            <label style="font-weight: 600; font-size: 13px; display: block;">Target Flight Statuses</label>
            <label class="checkbox-inline" style="font-weight: normal; margin-right: 15px;">
              <input type="checkbox" name="statuses[]" value="cancelled" checked> Cancelled Flights
            </label>
            <label class="checkbox-inline" style="font-weight: normal;">
              <input type="checkbox" name="statuses[]" value="completed" checked> Completed Flights
            </label>
          </div>
        </div>
        <div class="modal-footer" style="border-top: 1px solid rgba(0,0,0,0.06); padding: 16px 24px;">
          <button type="button" class="btn btn-default btn-fill" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
          <button type="submit" class="btn btn-danger btn-fill" style="background-color: #ff3b30; border: none; border-radius: 8px;" onclick="return confirm('Execute purge? This action cannot be undone.');">
            <i class="fa fa-trash"></i> Execute Purge
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
</div>
</div>
<script>
    document.body.appendChild(document.getElementById('os-crew-dialogs'));
</script>
@endsection
