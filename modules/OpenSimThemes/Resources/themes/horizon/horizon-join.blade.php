<section class="hz-panel mb-4">
    <h2>From joining to your first flight</h2>
    <ol class="hz-library list-unstyled mb-3">
        <li><strong>01 · Set up your profile</strong><p>Choose your airline, home airport, country and local time zone.</p></li>
        <li><strong>02 · Check your setup</strong><p>After approval, check your simulator and tracking client against the airline’s requirements.</p></li>
        <li><strong>03 · Choose a departure</strong><p>Review your rank and permitted aircraft, then reserve a flight from your station.</p></li>
    </ol>
    <details>
        <summary>Preview the rank requirements</summary>
        @forelse(\App\Models\Rank::orderBy('hours')->get(['name','hours','auto_promote']) as $tier)
            <div class="d-flex justify-content-between gap-3 py-2">
                <span>{{ $tier->name }}</span>
                <strong>{{ $tier->auto_promote?$tier->hours.' h':'Manual review' }}</strong>
            </div>
        @empty
            <p>Rank requirements are set by the airline.</p>
        @endforelse
    </details>
</section>
