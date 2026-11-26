<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Payments and Billing module. */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from', today()->startOfMonth()->toDateString());
        $to = $request->query('to', today()->toDateString());
        $method = $request->query('method');

        $query = Payment::with(['reservation.guest', 'receiver'])
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->when($method, fn ($q) => $q->where('method', $method));

        return view('staff.payments.index', [
            'payments' => (clone $query)->latest('paid_at')->paginate(20)->withQueryString(),
            'total' => (clone $query)->sum('amount'),
            'byMethod' => (clone $query)->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method'),
            'from' => $from, 'to' => $to, 'method' => $method,
        ]);
    }

    public function create(Reservation $reservation)
    {
        $reservation->load(['guest', 'room.roomType', 'payments']);

        if ($reservation->status === 'cancelled') {
            return redirect()->route('staff.reservations.show', $reservation)->with('error', 'Payments cannot be recorded against a cancelled reservation.');
        }

        return view('staff.payments.create', compact('reservation'));
    }

    public function store(Request $request, Reservation $reservation)
    {
        $reservation->load('payments');
        abort_if($reservation->status === 'cancelled', 422, 'Cancelled reservation.');
        $balance = $reservation->balance();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.max($balance, 0)],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'transaction_reference' => [Rule::requiredIf(in_array($request->input('method'), ['mpesa', 'card', 'bank_transfer'])), 'nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.max' => 'The amount cannot exceed the outstanding balance of KES '.number_format($balance, 2).'.',
            'transaction_reference.required' => 'Enter the M-Pesa code, card slip or bank reference.',
        ]);

        $payment = $reservation->payments()->create($data + [
            'paid_at' => now(),
            'received_by' => $request->user()->id,
        ]);

        return redirect()->route('staff.reservations.show', $reservation)
            ->with('success', 'Payment of KES '.number_format($payment->amount, 2)." recorded (receipt {$payment->receipt_number}).");
    }

    public function receipt(Payment $payment)
    {
        $payment->load(['reservation.guest', 'reservation.room.roomType', 'reservation.payments', 'receiver']);

        return view('staff.payments.receipt', compact('payment'));
    }
}
