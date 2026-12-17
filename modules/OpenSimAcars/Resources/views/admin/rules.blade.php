@php
    $templates = $catalog->templates();
    $categories = collect($templates)->pluck('category')->merge($rules->pluck('category'))->filter()->push('General')->unique()->sort()->values();
    $groups = $rules->groupBy(fn($rule) => $rule->category ?: ($templates[$rule->rule_key]['category'] ?? 'General'))->sortKeys();
    $tailsById = $fleetAircraft->keyBy('id');
    $ruleData = $rules->map(fn($r) => array_merge($r->toArray(), ['revision'=>$ruleService->revision($r)]))->keyBy('id');
    $editor = old('rule_key') ? old() : null;
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
@endphp
@include('opensimacars::admin.manager-css')
<section class="card acars-rules" aria-labelledby="acars-rules-title" id="acars-rules">
<div class="content">
    <div class="acars-toolbar">
        <div><h2 id="acars-rules-title" tabindex="-1">Flight rules</h2><p>{{ $rules->where('enabled',true)->count() }} active / {{ $rules->count() }} stored · Base score {{ $manifest['base_score'] }}</p></div>
        <a class="btn btn-default" href="{{ route('opensimacars.admin.rules.export') }}">Export rules</a>
        <button type="button" class="btn btn-primary" data-new-rule>Create rule</button>
    </div>
    <p>Changes apply when a client next loads its policy. Existing flights retain the policy they started with.</p>
    <div class="acars-workspace-nav" aria-label="Rule workspace"><button type="button" data-show-library aria-current="page">Rule library</button><button type="button" data-show-editor>Rule editor</button><button type="button" data-show-flow>Visual flow lab</button></div>
    <div data-rule-view="library">
    <div class="acars-toolbar">
        <label for="acars-rule-search">Find a rule<input id="acars-rule-search" class="form-control" type="search" placeholder="Name, metric or phase"></label>
        <label for="acars-rule-status">Status<select id="acars-rule-status" class="form-control"><option value="" selected>All rules</option><option value="enabled">Enabled</option><option value="disabled">Disabled</option></select></label>
        <label for="acars-rule-category">Category<select id="acars-rule-category" class="form-control"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
    </div>
    <div class="acars-rule-list">
    @forelse($groups as $category => $categoryRules)
    <section class="acars-rule-group" data-rule-group data-category="{{ $category }}"><h3>{{ $category }} <small>{{ $categoryRules->count() }}</small></h3>
    @foreach($categoryRules as $rule)
        @php $template=$templates[$rule->rule_key]??null; $clauses=$rule->condition['all']??$rule->condition['any']??[]; $scope=$rule->aircraft_scope??[]; $scopeNames=collect($scope['aircraft_ids']??[])->map(fn($id)=>$tailsById->get($id)?->registration)->filter()->all(); @endphp
        <article class="acars-rule-row" data-rule-row data-category="{{ $category }}" data-status="{{ $rule->enabled?'enabled':'disabled' }}">
            <div class="acars-toolbar"><h3>{{ $rule->name }}</h3><span class="acars-rule-status {{ $rule->enabled?'is-on':'is-off' }}">{{ $rule->enabled?'Enabled':'Disabled' }}</span><span>{{ ucfirst($rule->severity) }} · {{ $rule->points }} points</span></div>
            <p>{{ implode(', ',array_map(fn($phase)=>ucfirst(str_replace('_',' ',$phase)),$rule->phases??[])) }} · {{ empty($scope['types']) && empty($scope['aircraft_ids']) ? 'All aircraft' : implode(', ',array_merge($scope['types']??[],$scopeNames)) }}</p>
            <details><summary>Conditions &amp; timing</summary>
                <p>Match {{ isset($rule->condition['all'])?'all':'any' }} conditions:</p>
                <ul>@foreach($clauses as $clause)<li><code>{{ $clause['metric']??'Unknown' }} {{ $clause['op']??'?' }} {{ json_encode($clause['value']??null) }}</code></li>@endforeach</ul>
                <p>Hold for {{ $rule->min_duration_sec }} seconds · Repeat no sooner than {{ $rule->cooldown_sec }} seconds.</p>
                @if($rule->cooldown_sec < 30)<p class="acars-caution">Very short cooldown: a persistent event can repeat penalties. Edit before re-enabling.</p>@endif
                @if($template)<p>{{ $template['note'] }}</p>@endif
            </details>
            <div class="acars-toolbar acars-actions">
                <button type="button" class="btn btn-default" data-edit-rule="{{ $rule->id }}" aria-label="Edit {{ $rule->name }}">Edit</button>
                <form method="POST" action="{{ route('opensimacars.admin.rules.toggle',$rule) }}">@csrf<input type="hidden" name="revision" value="{{ $ruleService->revision($rule) }}"><button class="btn btn-default" type="submit">{{ $rule->enabled?'Disable':'Enable' }}</button></form>
                <form method="POST" action="{{ route('opensimacars.admin.rules.delete',$rule) }}" data-confirm="Delete this rule permanently? Export a backup first.">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ $ruleService->revision($rule) }}"><button class="btn os-remove" type="submit">Delete</button></form>
            </div>
        </article>
    @endforeach
    </section>
    @empty
        <p>No stored rules. With the rules table installed, an empty library means no active rules.</p>
    @endforelse
    </div>
    <p id="acars-search-empty" role="status" hidden>No matching rules.</p>
    <details class="acars-library"><summary>Rule library · {{ count($templates) }} templates</summary>
        <p>Templates start disabled. Check aircraft compatibility and overlapping deductions before enabling. These are airline screening policies, not certified aircraft limitations.</p>
        <label for="acars-template">Choose a template</label>
        <select id="acars-template" class="form-control"><option value="">Select a rule…</option>@foreach($templates as $key=>$template)<option value="{{ $key }}">{{ $template['category'] }} · {{ $template['name'] }}</option>@endforeach</select>
        <p id="acars-template-note" role="status"></p>
        <button type="button" class="btn btn-default" data-load-template>Load into editor</button>
        <form method="POST" action="{{ route('opensimacars.admin.rules.seed') }}" class="acars-actions">@csrf<button class="btn btn-default" type="submit">Add missing templates, disabled</button></form>
    </details>
    </div>
    <section id="acars-rule-editor" aria-labelledby="acars-editor-title">
        <button type="button" class="btn btn-default acars-back" data-show-library>Back to rules</button>
        <h2 id="acars-editor-title" tabindex="-1">New rule</h2>
        <p>Build a rule by choosing a starting point, setting when it applies, and deciding what happens. No code is needed.</p>
        <div class="acars-start"><label for="acars-quick-template">Start from an example<select id="acars-quick-template" class="form-control"><option value="">Blank rule</option>@foreach($templates as $key=>$template)<option value="{{ $key }}">{{ $template['category'] }} · {{ $template['name'] }}</option>@endforeach</select></label><button type="button" class="btn btn-default" data-quick-template>Use example</button></div>
        <p id="acars-editor-note" role="status"></p>
        <form method="POST" action="{{ route('opensimacars.admin.rules.store') }}" id="acars-rule-form">
            @csrf<input type="hidden" name="rule_id"><input type="hidden" name="revision">
            <h3>1. Name the rule</h3>
            <div class="acars-fields">
                <label for="acars-rule-name">Display name<input id="acars-rule-name" name="name" class="form-control" required maxlength="120"></label>
                <label for="acars-rule-category-input">Category<input id="acars-rule-category-input" name="category" class="form-control" list="acars-rule-categories" value="General" required maxlength="60"><datalist id="acars-rule-categories">@foreach($categories as $category)<option value="{{ $category }}">@endforeach</datalist></label>
            </div>
            <fieldset class="acars-aircraft-scope"><legend>Aircraft this rule applies to</legend><div class="acars-scope-choice"><label><input type="radio" name="scope_mode" value="all" checked> All aircraft</label><label><input type="radio" name="scope_mode" value="selected"> Selected types or registrations</label></div><div id="acars-scope-options" hidden><p>Select one or more types or specific aircraft. A match in either list applies the rule.</p><div class="acars-fields"><div><label for="acars-type-search">Find a type<input id="acars-type-search" class="form-control" type="search" placeholder="A320, B738…"></label><div class="acars-scope-list" id="acars-type-list">@foreach($fleetAircraft->pluck('icao')->filter()->unique()->sort() as $type)<label data-scope-label><input type="checkbox" data-scope-type value="{{ $type }}"> {{ $type }}</label>@endforeach</div></div><div><label for="acars-tail-search">Find a registration<input id="acars-tail-search" class="form-control" type="search" placeholder="Registration or ICAO type"></label><div class="acars-scope-list" id="acars-tail-list">@foreach($fleetAircraft as $tail)<label data-scope-label><input type="checkbox" data-scope-tail value="{{ $tail->id }}"> {{ $tail->registration }} <small>{{ $tail->icao }}</small></label>@endforeach</div></div></div></div><input type="hidden" name="aircraft_scope_json" id="acars-aircraft-scope-json" value='{"types":[],"aircraft_ids":[]}'></fieldset>
            <fieldset><legend>2. When should it apply?</legend><p>Select the flight phases where the rule can run.</p><div class="acars-phases">@foreach($catalog::PHASES as $phase)<label><input type="checkbox" name="phases[]" value="{{ $phase }}"> {{ ucfirst(str_replace('_',' ',$phase)) }}</label>@endforeach</div></fieldset>
            <fieldset><legend>3. What should the app detect?</legend>
                <label for="acars-match">Trigger when<select id="acars-match" class="form-control"><option value="all">Every condition matches</option><option value="any">At least one condition matches</option></select></label>
                <div id="acars-clauses"></div><button type="button" class="btn btn-default" data-add-clause>Add condition</button>
                <details><summary>Advanced: edit condition JSON</summary><label for="acars-condition-json">Condition data</label><textarea id="acars-condition-json" name="condition_json" class="form-control" rows="5" required></textarea><button type="button" class="btn btn-default" data-apply-json>Use JSON in builder</button></details><p id="acars-json-error" role="alert"></p>
            </fieldset>
            <h3>4. What should happen?</h3>
            <div class="acars-fields">
                <label for="acars-severity">Severity<select id="acars-severity" class="form-control" name="severity">@foreach(['info','warning','penalty','reject'] as $severity)<option value="{{ $severity }}">{{ ucfirst($severity) }}</option>@endforeach</select></label>
                <label for="acars-points">Score adjustment<input id="acars-points" class="form-control" type="number" name="points" min="-100" max="0" value="0" required></label>
                <label for="acars-duration">Minimum duration · seconds<input id="acars-duration" class="form-control" type="number" name="min_duration_sec" min="0" max="3600" value="5" required></label>
                <label for="acars-cooldown">Repeat cooldown · seconds<input id="acars-cooldown" class="form-control" type="number" name="cooldown_sec" min="30" max="86400" value="86400" required></label>
            </div>
            <details><summary>Advanced: rule key and order</summary><div class="acars-fields"><label for="acars-rule-key">Rule key<input id="acars-rule-key" name="rule_key" class="form-control" required pattern="[a-z0-9_]+" maxlength="64"></label><label for="acars-sort">Sort order<input id="acars-sort" class="form-control" type="number" name="sort_order" min="0" max="65535" value="100" required></label></div></details>
            <div class="acars-preview" aria-live="polite"><h3>Rule preview</h3><p id="acars-rule-preview"></p><p id="acars-rule-impact"></p></div>
            <p>86,400 seconds suppresses repeats for 24 hours; the client has no true per-flight occurrence cap. Positive point awards are not supported here. Reject marks a report rejected: use only for verified policies, never for a safe go-around or diversion.</p>
            <input type="hidden" name="enabled" value="0"><label><input type="checkbox" name="enabled" value="1" id="acars-enabled"> Enable for new flights</label>
            <div class="acars-actions"><button type="submit" class="btn btn-primary" id="acars-save-rule">Save disabled rule</button> <button type="button" class="btn btn-default" data-new-rule>Clear editor</button></div>
        </form>
    </section>
    @include('opensimacars::admin.flow-lab')
    <details><summary>Policy version &amp; recovery</summary><p><code>{{ $manifest['version'] }}</code></p><p><code class="acars-hash">{{ $manifest['hash'] }}</code></p>
        <p>Repair old OpenSim ACARS flights that left a briefing allocated. Matches pilot, flight, tail, route and a unique completed report within 48 hours; ambiguous records stay untouched.</p>
        <form method="POST" action="{{ route('opensimacars.admin.briefings.reconcile') }}" data-confirm="Link uniquely matched completed-flight briefings to their reports and release their aircraft allocations?">@csrf<button type="submit" class="btn btn-default">Reconcile completed flight briefings</button></form>
    </details>
</div>
</section>
<script type="application/json" id="acars-rule-data">{!! json_encode(['rules'=>$ruleData,'templates'=>$templates,'metrics'=>$catalog->metrics(),'fleet'=>$fleetAircraft->map(fn($tail)=>['id'=>$tail->id,'icao'=>$tail->icao,'registration'=>$tail->registration])->values(),'categories'=>$categories,'old'=>$editor],$jsonFlags) !!}</script>
@include('opensimacars::admin.manager-js')
@include('opensimacars::admin.flow-lab-js')
