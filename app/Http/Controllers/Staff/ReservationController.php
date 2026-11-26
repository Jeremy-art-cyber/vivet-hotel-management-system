<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service) {}

    public function index(Request $request)
    {
        $q = $request->query('q');
        $status = $request->query('status');

        $reservations = Reservation::with(['guest', 'room.roomType', 'payments'])
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($q, function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('reference', 'like', "%{$q}%")
                        ->orWhereHas('guest', fn ($g) => $g->search($q))
                        ->orWhereHas('room', fn ($r) => $r->where('room_number', $q));
                });
            })
            ->when($request->query('from'), fn ($x, $d) => $x->whereDate('check_out_date', '>', $d))
            ->when($request->query('to'), fn ($x, $d) => $x->whereDate('check_in_date', '<=', $d))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'checked_in' THEN 1 WHEN 'confirmed' THEN 2 ELSE 3 END")
            ->orderBy('check_in_date', 'desc')
            ->paginate(15)->withQueryString();

        $counts = Reservation::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('staff.reservations.index', compact('reservations', 'counts', 'q', 'status'));
    }

    public function create(Request $request)
    {
        return view('staff.reservations.form', [
            'reservation' => new Reservation([
                'check_in_date' => $request->query('check_in', today()->toDateString()),
                'check_out_date' => $request->query('check_out', today()->addDay()->toDateString()),
                'number_of_guests' => 1,
                'room_id' => $request->query('room_id'),
                'source' => 'walk_in',
            ]),
            'selectedGuest' => $request->query('guest_id') ? Guest::find($request->query('guest_id')) : null,
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'guest_mode' => ['required', Rule::in(['existing', 'new'])],
            'guest_id' => ['required_if:guest_mode,existing', 'nullable', 'exists:guests,id'],
            ...$this->bookingRules(),
            'status' => ['required', Rule::in(['pending', 'confirmed'])],
        ];
        if ($request->input('guest_mode') === 'new') {
            $rules += GuestController::rules('guest.');
        }
        $data = $request->validate($rules, [
            'guest_id.required_if' => 'Select an existing guest or register a new one.',
            'guest.phone.regex' => 'Enter a valid phone number.',
        ], [
            'guest.first_name' => 'first name', 'guest.last_name' => 'last name', 'guest.phone' => 'phone', 'guest.email' => 'email',
        ]);

        $guest = $data['guest_mode'] === 'existing'
            ? Guest::findOrFail($data['guest_id'])
            : Guest::create($data['guest']);

        $reservation = $this->service->create($guest, Room::findOrFail($data['room_id']), $data, $request->user());

        return redirect()->route('staff.reservations.show', $reservation)
            ->with('success', "Reservation {$reservation->reference} created for {$guest->full_name}.");
    }

    public function show(Reservation $reservation)
    {
        $reservation->load(['guest', 'room.roomType', 'payments.receiver', 'creator']);

        return view('staff.reservations.show', compact('reservation'));
    }

    public function edit(Reservation $reservation)
    {
        if (! $reservation->isEditable()) {
            return redirect()->route('staff.reservations.show', $reservation)->with('error', 'Only pending or confirmed reservations can be edited.');
        }

        return view('staff.reservations.form', ['reservation' => $reservation->load('guest'), 'selectedGuest' => $reservation->guest]);
    }

    public function update(Request $request, Reservation $reservation)
    {
        $data = $request->validate($this->bookingRules());
        $this->service->update($reservation, Room::findOrFail($data['room_id']), $data);

        return redirect()->route('staff.reservations.show', $reservation)->with('success', 'Reservation updated.');
    }

    public function confirm(Reservation $reservation)
    {
        $this->service->confirm($reservation);

        return back()->with('success', "Reservation {$reservation->reference} confirmed.");
    }

    public function cancel(Reservation $reservation)
    {
        $this->service->cancel($reservation);

        return back()->with('success', "Reservation {$reservation->reference} cancelled. The room has been released.");
    }

    public function bill(Reservation $reservation)
    {
        $reservation->load(['guest', 'room.roomType', 'payments']);

        return view('staff.reservations.bill', compact('reservation'));
    }

    private function bookingRules(): array
    {
        return [
            'room_id' => ['required', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'number_of_guests' => ['required', 'integer', 'min:1', 'max:12'],
            'source' => ['required', Rule::in(array_keys(Reservation::SOURCES))],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
