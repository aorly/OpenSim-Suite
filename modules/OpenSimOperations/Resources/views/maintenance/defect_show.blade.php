@extends('opensimoperations::maintenance.layout')
@section('title', 'Aircraft issue #'.$report->id)
@section('hangar')
<header class="jm-heading"><div><a href="{{ route('opensimoperations.defects') }}">My reports</a><h1>Aircraft issue #{{ $report->id }}</h1><p>Your report, maintenance findings and recorded review history.</p></div>
@if(auth()->user()->hasRole('admin'))
<a class="jm-mode" href="{{ route('opensimoperations.admin.defects.show', [$report->id]) }}">Staff review</a>
@endif
</header>
@include('opensimoperations::maintenance.defect_details')
@if($job)
<section class="jm-panel"><h2>Linked maintenance job</h2><p>#{{ $job->id }} · {{ $job->title }} · {{ ucfirst(str_replace('_',' ',$job->status)) }}</p><p>Completing a work order does not close an issue report automatically; maintenance staff record the final findings.</p></section>
@endif
@endsection
