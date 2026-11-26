<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function index(Request $request)
    {
        $guests = Guest::search($request->query('q'))
            ->withCount('reservations')
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return $guests->through(fn ($g) => [
                'id' => $g->id, 'name' => $g->full_name, 'phone' => $g->phone, 'email' => $g->email,
            ]);
        }

        return view('staff.guests.index', ['guests' => $guests, 'q' => $request->query('q')]);
    }

    public function create()
    {
        return view('staff.guests.form', ['guest' => new Guest]);
    }

    public function store(Request $request)
    {
        $guest = Guest::create($this->validated($request));

        return redirect()->route('staff.guests.show', $guest)->with('success', "Guest {$guest->full_name} registered.");
    }

    public function show(Guest $guest)
    {
        $guest->load(['reservations' => fn ($q) => $q->with(['room.roomType', 'payments'])->latest('check_in_date')]);

        return view('staff.guests.show', [
            'guest' => $guest,
            'totalPaid' => $guest->reservations->sum(fn ($r) => $r->amountPaid()),
            'nights' => $guest->reservations->where('status', 'checked_out')->sum(fn ($r) => $r->nights()),
        ]);
    }

    public function edit(Guest $guest)
    {
        return view('staff.guests.form', ['guest' => $guest]);
    }

    public function update(Request $request, Guest $guest)
    {
        $guest->update($this->validated($request));

        return redirect()->route('staff.guests.show', $guest)->with('success', 'Guest record updated.');
    }

    public function destroy(Request $request, Guest $guest)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can delete guest records.');

        if ($guest->reservations()->exists()) {
            return back()->with('error', 'This guest has reservation history and cannot be deleted. Records are retained for reporting.');
        }

        $guest->delete();

        return redirect()->route('staff.guests.index')->with('success', 'Guest record deleted.');
    }

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'first_name' => ['required', 'string', 'max:80'],
            $prefix.'last_name' => ['required', 'string', 'max:80'],
            $prefix.'email' => ['nullable', 'email', 'max:255'],
            $prefix.'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            $prefix.'id_number' => ['nullable', 'string', 'max:40'],
            $prefix.'nationality' => ['nullable', 'string', 'max:60'],
            $prefix.'address' => ['nullable', 'string', 'max:255'],
            $prefix.'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate(self::rules(), ['phone.regex' => 'Enter a valid phone number.']);
    }
}
