@extends('layouts.staff')
@section('title', $type->exists ? 'Edit '.$type->name : 'Add room type')

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $type->exists ? route('admin.room-types.update', $type) : route('admin.room-types.store') }}" class="card" style="max-width:860px">
  @csrf @if($type->exists) @method('PUT') @endif
  <div class="form-grid">
    <div class="field"><label for="name">Name *</label><input id="name" name="name" value="{{ old('name', $type->name) }}" required></div>
    <div class="field"><label for="base_rate">Nightly rate (KES) *</label><input id="base_rate" type="number" step="0.01" min="0" name="base_rate" value="{{ old('base_rate', $type->base_rate) }}" required>
      <span class="hint">Changing the rate affects new bookings only.</span></div>
    <div class="field"><label for="max_occupancy">Maximum guests *</label><input id="max_occupancy" type="number" min="1" max="12" name="max_occupancy" value="{{ old('max_occupancy', $type->max_occupancy) }}" required></div>
    <div class="field"><label for="bed_configuration">Beds</label><input id="bed_configuration" name="bed_configuration" value="{{ old('bed_configuration', $type->bed_configuration) }}" placeholder="e.g. King bed"></div>
    <div class="field full"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $type->description) }}</textarea></div>
    <div class="field full"><label for="amenities">Amenities</label><textarea id="amenities" name="amenities" placeholder="One per line or comma-separated">{{ old('amenities', implode("\n", $type->amenities ?? [])) }}</textarea></div>
    <div class="field"><label for="image">Photo</label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <span class="hint">JPG, PNG or WebP, up to 4 MB. Landscape, at least 1600 px wide.</span></div>
    <div class="field"><label for="sort_order">Display order</label><input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $type->sort_order) }}"></div>
    @if($type->exists)<div class="full"><img src="{{ $type->imageUrl() }}" alt="" style="max-height:160px;border-radius:12px"></div>@endif
    <label class="check full"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $type->is_active))> Show on the guest website and allow bookings</label>
  </div>
  <div class="btn-row mt"><button class="btn btn-primary">Save</button><a href="{{ route('admin.room-types.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
