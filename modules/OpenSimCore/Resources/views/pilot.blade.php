@extends('app')
@section('title','OpenSim')
@section('content')
<div class="container py-3">
    <h1 class="h2 mb-4">OpenSim</h1>
    <div class="row g-4">
        @forelse($groups as $title => $links)
            <section class="col-12 col-md">
                <h2 class="h5 mb-3">{{ $title }}</h2>
                <div class="list-group">
                    @foreach($links as $name => [$label, $icon])
                        <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center py-3" href="{{ route($name) }}">
                            <i class="bi bi-{{ $icon }} text-primary" aria-hidden="true"></i>
                            {{ $label }}
                            <i class="bi bi-chevron-right ms-auto small" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <p>No pilot modules are enabled.</p>
        @endforelse
    </div>
</div>
@endsection
