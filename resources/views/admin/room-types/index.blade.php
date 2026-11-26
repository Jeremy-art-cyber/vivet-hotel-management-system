@extends('layouts.staff')
@section('title', 'Room Types')
@section('subtitle', 'Categories, nightly rates, occupancy and photos')
@section('actions')<a href="{{ route('admin.room-types.create') }}" class="btn btn-primary">+ Add room type</a>@endsection

@section('content')
@unless(config('vivet.show_public_rates'))
  <div class="alert alert-info">Rates are used for billing but are hidden on the guest website. Set <code>HOTEL_SHOW_PUBLIC_RATES=true</code> in <code>.env</code> once management approves publishing them.</div>
@endunless
<div class="grid g-2">
  @foreach($types as $t)
    <div class="card" style="display:grid;grid-template-columns:150px 1fr;gap:16px;align-items:start">
      <div style="height:120px;border-radius:12px;background:#ddd center/cover;background-image:url('{{ $t->imageUrl() }}')"></div>
      <div>
        <div class="card-head" style="margin-bottom:6px"><h2>{{ $t->name }}</h2>{!! $t->is_active ? status_badge('active', 'Active') : status_badge('inactive', 'Hidden') !!}</div>
        <p class="small muted" style="margin:0 0 8px">{{ $t->description }}</p>
        <p class="small" style="margin:0"><strong>{{ kes($t->base_rate) }}</strong> / night · up to {{ $t->max_occupancy }} guests · {{ $t->rooms_count }} room(s)</p>
        @if($t->amenities)<p class="small muted" style="margin:4px 0 0">{{ implode(' · ', $t->amenities) }}</p>@endif
        <div class="btn-row mt">
          <a href="{{ route('admin.room-types.edit', $t) }}" class="btn btn-light btn-sm">Edit</a>
          @if(! $t->rooms_count)
            <form method="POST" action="{{ route('admin.room-types.destroy', $t) }}" data-confirm="Delete {{ $t->name }}?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
          @endif
        </div>
      </div>
    </div>
  @endforeach
</div>
@endsection
