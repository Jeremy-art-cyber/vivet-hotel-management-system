<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Room-type management (rates, occupancy, amenities, photo). */
class RoomTypeController extends Controller
{
    public function index()
    {
        return view('admin.room-types.index', [
            'types' => RoomType::withCount('rooms')->orderBy('sort_order')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.room-types.form', ['type' => new RoomType(['max_occupancy' => 2, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $type = RoomType::create($this->payload($request));

        return redirect()->route('admin.room-types.index')->with('success', "Room type {$type->name} created.");
    }

    public function edit(RoomType $roomType)
    {
        return view('admin.room-types.form', ['type' => $roomType]);
    }

    public function update(Request $request, RoomType $roomType)
    {
        $roomType->update($this->payload($request, $roomType));

        return redirect()->route('admin.room-types.index')->with('success', "Room type {$roomType->name} updated.");
    }

    public function destroy(RoomType $roomType)
    {
        if ($roomType->rooms()->exists()) {
            return back()->with('error', 'Remove or reassign the rooms of this type before deleting it.');
        }
        if ($roomType->image_path && file_exists(public_path($roomType->image_path))) {
            @unlink(public_path($roomType->image_path));
        }
        $roomType->delete();

        return back()->with('success', 'Room type deleted.');
    }

    private function payload(Request $request, ?RoomType $type = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('room_types')->ignore($type)],
            'description' => ['nullable', 'string', 'max:2000'],
            'base_rate' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'max_occupancy' => ['required', 'integer', 'min:1', 'max:12'],
            'bed_configuration' => ['nullable', 'string', 'max:120'],
            'amenities' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $data['slug'] = Str::slug($data['name']);
        $data['amenities'] = collect(preg_split('/[\r\n,]+/', $data['amenities'] ?? ''))
            ->map(fn ($a) => trim($a))->filter()->values()->all();
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = $data['slug'].'-'.time().'.'.$file->extension();
            $file->move(public_path('uploads/rooms'), $name);
            if ($type?->image_path && file_exists(public_path($type->image_path))) {
                @unlink(public_path($type->image_path));
            }
            $data['image_path'] = 'uploads/rooms/'.$name;
        }
        unset($data['image']);

        return $data;
    }
}
