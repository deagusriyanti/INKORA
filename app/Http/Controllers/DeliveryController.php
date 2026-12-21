<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use App\Models\DeliveryLog;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public const DELIVERY_STATUSES = [
        'not_shipped' => 'Belum Dikirim',
        'in_transit'  => 'Dalam Proses Pengiriman',
        'delivered'   => 'Sudah Diterima Pelanggan',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $query = Delivery::with(['order.customer', 'logs.updater'])
            ->latest('delivery_date')
            ->latest('id');

        if ($request->filled('delivery_status')) {
            $query->where('delivery_status', (string) $request->string('delivery_status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('customer_name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $deliveries = $query->paginate(15)->withQueryString();
        $statuses = self::DELIVERY_STATUSES;

        $availableOrders = Order::with('customer')
            ->where('order_status', '!=', 'cancelled')
            ->whereDoesntHave('delivery')
            ->latest('order_date')
            ->latest('id')
            ->get();

        $summary = [
            'not_shipped' => Delivery::where('delivery_status', 'not_shipped')->count(),
            'in_transit'  => Delivery::where('delivery_status', 'in_transit')->count(),
            'delivered'   => Delivery::where('delivery_status', 'delivered')->count(),
        ];

        return view('deliveries.index', compact('deliveries', 'statuses', 'availableOrders', 'summary'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $validated = $request->validate([
            'order_id'         => ['required', 'integer', 'exists:orders,id', 'unique:deliveries,order_id'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_date'    => ['required', 'date'],
            'delivery_method'  => ['required', 'string', 'max:100'],
            'tracking_number'  => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated) {
            $delivery = Delivery::create([
                'order_id'         => $validated['order_id'],
                'delivery_address' => $validated['delivery_address'],
                'delivery_date'    => $validated['delivery_date'],
                'delivery_method'  => $validated['delivery_method'],
                'delivery_status'  => 'not_shipped',
                'tracking_number'  => $validated['tracking_number'] ?? null,
                'notes'            => $validated['notes'] ?? null,
            ]);

            DeliveryLog::create([
                'delivery_id' => $delivery->id,
                'status'      => 'not_shipped',
                'notes'       => $validated['notes'] ?? 'Data pengiriman dibuat.',
                'updated_by'  => Auth::id(),
                'updated_at'  => now(),
            ]);
        });

        return back()->with('success', 'Data pengiriman berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, Delivery $delivery): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $validated = $request->validate([
            'delivery_status' => ['required', Rule::in(array_keys(self::DELIVERY_STATUSES))],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($delivery, $validated) {
            $delivery->update([
                'delivery_status' => $validated['delivery_status'],
                'tracking_number' => $validated['tracking_number'] ?? $delivery->tracking_number,
                'notes'           => $validated['notes'] ?? $delivery->notes,
            ]);

            if ($validated['delivery_status'] === 'delivered' && $delivery->order) {
                $delivery->order->update(['order_status' => 'handed_over']);
            }

            DeliveryLog::create([
                'delivery_id' => $delivery->id,
                'status'      => $validated['delivery_status'],
                'notes'       => $validated['notes'] ?? null,
                'updated_by'  => Auth::id(),
                'updated_at'  => now(),
            ]);
        });

        $label = self::DELIVERY_STATUSES[$validated['delivery_status']] ?? $validated['delivery_status'];

        return back()->with('success', "Status pengiriman diperbarui ke: {$label}.");
    }
}