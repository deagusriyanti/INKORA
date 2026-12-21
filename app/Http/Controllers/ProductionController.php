<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public const PRODUCTION_STATUSES = [
        'received'      => 'Pesanan Diterima',
        'queued'        => 'Menunggu Produksi',
        'in_production' => 'Sedang Diproduksi',
        'completed'     => 'Produksi Selesai',
        'ready'         => 'Siap Dikirim/Diambil',
        'handed_over'   => 'Sudah Diserahkan ke Pelanggan',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $query = Order::with(['customer', 'items', 'productionLogs.updater'])
            ->where('order_status', '!=', 'cancelled')
            ->latest('order_date')
            ->latest('id');

        if ($request->filled('order_status')) {
            $query->where('order_status', (string) $request->string('order_status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statuses = self::PRODUCTION_STATUSES;

        $summary = [
            'queued'        => Order::whereIn('order_status', ['received', 'queued'])->count(),
            'in_production' => Order::where('order_status', 'in_production')->count(),
            'completed'     => Order::whereIn('order_status', ['completed', 'ready'])->count(),
        ];

        return view('production.index', compact('orders', 'statuses', 'summary'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::PRODUCTION_STATUSES))],
            'notes'  => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->update([
                'order_status' => $validated['status'],
            ]);

            ProductionLog::create([
                'order_id'   => $order->id,
                'status'     => $validated['status'],
                'notes'      => $validated['notes'] ?? null,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ]);
        });

        $label = self::PRODUCTION_STATUSES[$validated['status']] ?? $validated['status'];

        return back()->with('success', "Status produksi {$order->order_number} diperbarui ke: {$label}.");
    }
}
