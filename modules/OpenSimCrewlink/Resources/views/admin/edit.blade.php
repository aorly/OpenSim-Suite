@extends('opensimcore::admin-layout')
@section('title', 'Edit pairing')
@section('os_intro'){{ $listing->flight_number }} · {{ $listing->dpt_airport_id }} → {{ $listing->arr_airport_id }} · Pairing #{{ $listing->id }} @endsection
@section('os_actions')
<a href="{{ url('/admin/shared-cockpit') }}">Back to pairings</a>
@endsection
@section('os_body')
<div>

  {{-- Edit Form Card --}}
  <div class="row">
    <div class="col-md-8">
      <div class="card">
        <div class="header">
          <h4 class="title">Flight Deck Parameters</h4>
        </div>
        <div class="content">
          <form method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/update') }}">
            @csrf

            <div class="row">
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Flight Number <span class="text-danger">*</span></label>
                <input type="text" name="flight_number" class="form-control" value="{{ $listing->flight_number }}" required style="border-radius: 8px;">
              </div>
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Departure Airport (ICAO) <span class="text-danger">*</span></label>
                <input type="text" name="dpt_airport_id" class="form-control" value="{{ $listing->dpt_airport_id }}" maxlength="4" required style="border-radius: 8px; text-transform: uppercase;">
              </div>
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Arrival Airport (ICAO) <span class="text-danger">*</span></label>
                <input type="text" name="arr_airport_id" class="form-control" value="{{ $listing->arr_airport_id }}" maxlength="4" required style="border-radius: 8px; text-transform: uppercase;">
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group">
                <label style="font-weight: 600; font-size: 13px;">Aircraft Type <span class="text-danger">*</span></label>
                <input type="text" name="aircraft_type" class="form-control" value="{{ $listing->aircraft_type }}" required style="border-radius: 8px;">
              </div>
              <div class="col-md-6 form-group">
                <label style="font-weight: 600; font-size: 13px;">Departure Date &amp; Time (UTC) <span class="text-danger">*</span></label>
                <input type="datetime-local" name="departure_time" class="form-control" value="{{ \Carbon\Carbon::parse($listing->departure_time)->format('Y-m-d\TH:i') }}" required style="border-radius: 8px;">
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Simulator <span class="text-danger">*</span></label>
                <select name="simulator" class="form-control" required style="border-radius: 8px;">
                  <option value="MSFS 2024" {{ $listing->simulator === 'MSFS 2024' ? 'selected' : '' }}>MSFS 2024</option>
                  <option value="MSFS 2020" {{ $listing->simulator === 'MSFS 2020' ? 'selected' : '' }}>MSFS 2020</option>
                  <option value="X-Plane 12" {{ $listing->simulator === 'X-Plane 12' ? 'selected' : '' }}>X-Plane 12</option>
                  <option value="Prepar3D" {{ $listing->simulator === 'Prepar3D' ? 'selected' : '' }}>Prepar3D</option>
                </select>
              </div>
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Connection Tool <span class="text-danger">*</span></label>
                <select name="connection_tool" class="form-control" required style="border-radius: 8px;">
                  <option value="YourControls" {{ $listing->connection_tool === 'YourControls' ? 'selected' : '' }}>YourControls</option>
                  <option value="SmartCopilot" {{ $listing->connection_tool === 'SmartCopilot' ? 'selected' : '' }}>SmartCopilot</option>
                  <option value="Shared Flight" {{ $listing->connection_tool === 'Shared Flight' ? 'selected' : '' }}>Shared Flight</option>
                  <option value="MSFS Built-in" {{ $listing->connection_tool === 'MSFS Built-in' ? 'selected' : '' }}>MSFS Built-in</option>
                  <option value="Other / Discord" {{ $listing->connection_tool === 'Other / Discord' ? 'selected' : '' }}>Other / Discord</option>
                </select>
              </div>
              <div class="col-md-4 form-group">
                <label style="font-weight: 600; font-size: 13px;">Required Role <span class="text-danger">*</span></label>
                <select name="required_role" class="form-control" required style="border-radius: 8px;">
                  <option value="First Officer (FO)" {{ $listing->required_role === 'First Officer (FO)' ? 'selected' : '' }}>First Officer (FO)</option>
                  <option value="Captain (PIC)" {{ $listing->required_role === 'Captain (PIC)' ? 'selected' : '' }}>Captain (PIC)</option>
                  <option value="Observer / Jumpseat" {{ $listing->required_role === 'Observer / Jumpseat' ? 'selected' : '' }}>Observer / Jumpseat</option>
                </select>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group">
                <label style="font-weight: 600; font-size: 13px;">Flight Status <span class="text-danger">*</span></label>
                <select name="status" class="form-control" required style="border-radius: 8px;">
                  <option value="open" {{ $listing->status === 'open' ? 'selected' : '' }}>Open (Seeking Co-Pilot)</option>
                  <option value="paired" {{ $listing->status === 'paired' ? 'selected' : '' }}>Paired (Crew Confirmed)</option>
                  <option value="completed" {{ $listing->status === 'completed' ? 'selected' : '' }}>Completed Flight</option>
                  <option value="cancelled" {{ $listing->status === 'cancelled' ? 'selected' : '' }}>Cancelled Flight</option>
                </select>
              </div>
              <div class="col-md-6 form-group">
                <label style="font-weight: 600; font-size: 13px;">Assigned Co-Pilot</label>
                <select name="paired_user_id" class="form-control" style="border-radius: 8px;">
                  <option value="">-- No Co-Pilot (Unpaired) --</option>
                  @foreach($pilots as $p)
                    <option value="{{ $p->id }}" {{ (int)$listing->paired_user_id === (int)$p->id ? 'selected' : '' }}>
                      {{ $p->name }} ({{ $p->callsign ?? ('PIL'.$p->pilot_id) }})
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="form-group">
              <label style="font-weight: 600; font-size: 13px;">Host Discord Handle</label>
              <input type="text" name="discord_tag" class="form-control" value="{{ $listing->discord_tag }}" style="border-radius: 8px;">
            </div>

            <div class="form-group">
              <label style="font-weight: 600; font-size: 13px;">Flight Deck Notes &amp; Routing Plan</label>
              <textarea name="notes" class="form-control" rows="4" style="border-radius: 8px;">{{ $listing->notes }}</textarea>
            </div>

            <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center;">
              <div>
                <a href="{{ url('/admin/shared-cockpit') }}" class="btn btn-default btn-fill" style="border-radius: 8px;">Cancel</a>
                <button type="button" class="btn btn-danger btn-fill" style="border-radius: 8px; margin-left: 8px;" onclick="if(confirm('Are you sure you want to permanently delete flight {{ $listing->flight_number }}?')) { document.getElementById('admin-delete-flight-form').submit(); }">
                  <i class="fa fa-trash"></i> Delete Flight
                </button>
              </div>
              <button type="submit" class="btn btn-primary btn-fill" style="background-color: var(--accent); border: none; border-radius: 8px;">
                <i class="fa fa-save"></i> Save Changes
              </button>
            </div>
          </form>

          <form id="admin-delete-flight-form" method="POST" action="{{ url('/admin/shared-cockpit/' . $listing->id . '/delete') }}" style="display: none;">
            @csrf
          </form>
        </div>
      </div>
    </div>

    {{-- Right Column: Host & Applicants Summary --}}
    <div class="col-md-4">
      {{-- Host Info --}}
      <div class="card">
        <div class="header">
          <h4 class="title">Host Aviator</h4>
        </div>
        <div class="content">
          <h4 style="margin: 0 0 4px 0; font-weight: 700; color: var(--ink);">{{ $listing->user->name ?? 'Unknown' }}</h4>
          <p class="text-muted" style="margin-bottom: 12px; font-size: 13px;">
            Callsign: <strong style="color: var(--accent); font-family: monospace;">{{ $listing->user->callsign ?? ('PIL'.$listing->user->pilot_id) }}</strong>
          </p>
          @if($listing->discord_tag)
            <div style="font-size: 13px; color: #5856d6;"><i class="fa fa-comments"></i> {{ $listing->discord_tag }}</div>
          @endif
        </div>
      </div>

      {{-- Applicants List --}}
      <div class="card">
        <div class="header">
          <h4 class="title">
            Applications ({{ count($listing->requests) }})
          </h4>
        </div>
        <div class="content">
          @if($listing->requests->isEmpty())
            <p class="text-muted" style="font-size: 13px; margin: 10px 0;">No applications received yet.</p>
          @else
            @foreach($listing->requests as $req)
              <div style="padding: 10px 0; border-bottom: 1px solid rgba(0,0,0,0.06); display: flex; justify-content: space-between; align-items: center;">
                <div>
                  <strong style="color: var(--ink); font-size: 13px;">{{ $req->user->name ?? 'Pilot' }}</strong>
                  <div style="font-size: 11.5px; color: var(--muted);">{{ $req->proposed_role }} &bull; {{ $req->status }}</div>
                </div>
                <div>
                  @if($req->status === 'pending')
                    <form method="POST" action="{{ url('/admin/shared-cockpit/requests/' . $req->id . '/accept') }}" style="display: inline-block;">
                      @csrf
                      <button type="submit" class="btn btn-success btn-xs btn-fill" title="Accept Co-Pilot">
                        <i class="fa fa-check"></i>
                      </button>
                    </form>
                  @endif
                  <form method="POST" action="{{ url('/admin/shared-cockpit/requests/' . $req->id . '/delete') }}" style="display: inline-block;" onsubmit="return confirm('Delete application?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-xs" title="Delete">
                      <i class="fa fa-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
