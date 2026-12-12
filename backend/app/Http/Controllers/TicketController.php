<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TicketTier;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TicketController extends Controller
{
    /**
     * Show event page (public)
     */
    public function show(Event $event)
    {
        $event->load(['album.artist', 'tiers']);

        return Inertia::render('Tickets/Event', [
            'event' => $event,
            'tiers' => $event->tiers->map(function ($tier) {
                return [
                    'id' => $tier->id,
                    'name' => $tier->name,
                    'description' => $tier->description,
                    'price' => $tier->price,
                    'capacity' => $tier->capacity,
                    'sold' => $tier->sold,
                    'available' => $tier->capacity - $tier->sold,
                    'perks' => $tier->perks,
                    'sale_active' => $tier->isSaleActive(),
                ];
            }),
        ]);
    }

    /**
     * Create reservation
     */
    public function reserve(Request $request, Event $event)
    {
        $validated = $request->validate([
            'tier_id' => 'required|exists:ticket_tiers,id',
            'quantity' => 'required|integer|min:1|max:10',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
        ]);

        $tier = TicketTier::findOrFail($validated['tier_id']);

        // Check availability
        if ($tier->sold + $validated['quantity'] > $tier->capacity) {
            return response()->json([
                'error' => 'Not enough tickets available',
            ], 422);
        }

        // Check max per order
        if ($validated['quantity'] > $tier->max_per_order) {
            return response()->json([
                'error' => "Maximum {$tier->max_per_order} tickets per order",
            ], 422);
        }

        // Create reservation
        $reservation = Reservation::create([
            'event_id' => $event->id,
            'ticket_tier_id' => $tier->id,
            'reservation_code' => Str::random(32),
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'quantity' => $validated['quantity'],
            'total_price' => $tier->price * $validated['quantity'],
            'status' => 'reserved',
            'expires_at' => now()->addMinutes(15),
        ]);

        // Update sold count
        $tier->increment('sold', $validated['quantity']);

        // Check if event should be confirmed (for proposed events)
        if ($event->status === 'proposed') {
            $this->checkEventConfirmation($event);
        }

        return response()->json([
            'message' => 'Reservation created',
            'reservation' => $reservation,
            'event' => $event->fresh(['tiers']),
        ]);
    }

    /**
     * Event management dashboard
     */
    public function manage(Event $event)
    {
        $event->load(['album.artist', 'tiers', 'reservations']);

        $stats = $this->calculateEventStats($event);

        return Inertia::render('Tickets/Manage', [
            'event' => $event,
            'stats' => $stats,
            'reservations' => $event->reservations()->latest()->get(),
        ]);
    }

    /**
     * Create new event
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'album_id' => 'required|exists:albums,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'venue' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'event_date' => 'required|date|after:now',
            'doors_open' => 'nullable|date',
            'status' => 'required|in:proposed,confirmed',
            'fixed_costs' => 'required|numeric|min:0',
            'reservation_deadline' => 'nullable|date',
            'tiers' => 'required|array|min:1',
            'tiers.*.name' => 'required|string',
            'tiers.*.price' => 'required|numeric|min:0',
            'tiers.*.capacity' => 'required|integer|min:1',
            'tiers.*.perks' => 'nullable|array',
        ]);

        $album = \App\Models\Album::findOrFail($validated['album_id']);

        $event = Event::create([
            'album_id' => $album->id,
            'artist_id' => $album->artist_id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'venue' => $validated['venue'],
            'city' => $validated['city'],
            'event_date' => $validated['event_date'],
            'doors_open' => $validated['doors_open'],
            'status' => $validated['status'],
            'fixed_costs' => $validated['fixed_costs'],
            'reservation_deadline' => $validated['reservation_deadline'],
        ]);

        // Create tiers
        foreach ($validated['tiers'] as $index => $tierData) {
            TicketTier::create([
                'event_id' => $event->id,
                'name' => $tierData['name'],
                'description' => $tierData['description'] ?? null,
                'price' => $tierData['price'],
                'capacity' => $tierData['capacity'],
                'order' => $index,
                'perks' => $tierData['perks'] ?? null,
                'max_per_order' => $tierData['max_per_order'] ?? 4,
            ]);
        }

        return response()->json([
            'message' => 'Event created',
            'event' => $event->load('tiers'),
        ]);
    }

    // Private helper methods

    private function checkEventConfirmation(Event $event): void
    {
        $totalRevenue = $event->reservations()
            ->where('status', 'reserved')
            ->sum('total_price');

        $contribution = $totalRevenue * 0.85; // After 15% fees

        if ($contribution >= $event->fixed_costs) {
            $event->update(['status' => 'confirmed']);
        }
    }

    private function calculateEventStats(Event $event): array
    {
        $totalSold = $event->tiers->sum('sold');
        $totalCapacity = $event->tiers->sum('capacity');
        $totalRevenue = $event->reservations()
            ->where('status', '!=', 'cancelled')
            ->sum('total_price');

        $fees = $totalRevenue * 0.15; // 15% platform fee
        $netRevenue = $totalRevenue - $fees;
        $artistPayout = $netRevenue - $event->fixed_costs;

        return [
            'total_sold' => $totalSold,
            'total_capacity' => $totalCapacity,
            'sold_percentage' => $totalCapacity > 0 ? ($totalSold / $totalCapacity) * 100 : 0,
            'total_revenue' => $totalRevenue,
            'fees' => $fees,
            'fixed_costs' => $event->fixed_costs,
            'artist_payout' => max(0, $artistPayout),
            'break_even' => $totalRevenue >= $event->fixed_costs,
        ];
    }
}
