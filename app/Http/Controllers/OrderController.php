<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public const ORDER_STATUSES = [
        'received'      => 'Pesanan Diterima',
        'queued'        => 'Menunggu Produksi',
        'in_production' => 'Sedang Diproduksi',
        'completed'     => 'Produksi Selesai',
        'ready'         => 'Siap Dikirim/Diambil',
        'handed_over'   => 'Sudah Diserahkan ke Pelanggan',
        'cancelled'     => 'Dibatalkan',
    ];

    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items', 'latestInvoice'])->latest();

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->string('order_status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statuses = self::ORDER_STATUSES;

        return view('orders.index', compact('orders', 'statuses'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        $statuses = self::ORDER_STATUSES;

        return view('orders.create', compact('customers', 'statuses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'        => ['required', 'integer', 'exists:customers,id'],
            'order_date'         => ['required', 'date'],
            'notes'              => ['nullable', 'string'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.item_name'  => ['required', 'string', 'max:255'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $totalAmount = 0;
            foreach ($validated['items'] as $item) {
                $totalAmount += (int) $item['quantity'] * (float) $item['unit_price'];
            }

            $order = Order::create([
                'customer_id'  => $validated['customer_id'],
                'order_number' => 'ORD-' . now()->format('Ymd') . '-' . random_int(1000, 9999),
                'order_date'   => $validated['order_date'],
                'total_amount' => $totalAmount,
                'notes'        => $validated['notes'] ?? null,
                'order_status' => 'received',
                'created_by'   => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $order->items()->create([
                    'item_name'  => $item['item_name'],
                    'quantity'   => (int) $item['quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'line_total' => (int) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }

            return $order;
        });

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil ditambahkan.');
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'creator', 'items', 'invoices', 'latestInvoice', 'productionLogs', 'delivery']);

        return view('orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        $order->load('items');
        $customers = Customer::orderBy('name')->get();
        $statuses = self::ORDER_STATUSES;

        return view('orders.edit', compact('order', 'customers', 'statuses'));
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'customer_id'        => ['required', 'integer', 'exists:customers,id'],
            'order_date'         => ['required', 'date'],
            'order_status'       => ['required', Rule::in(array_keys(self::ORDER_STATUSES))],
            'notes'              => ['nullable', 'string'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.item_name'  => ['required', 'string', 'max:255'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $order) {
            $totalAmount = 0;
            foreach ($validated['items'] as $item) {
                $totalAmount += (int) $item['quantity'] * (float) $item['unit_price'];
            }

            $order->update([
                'customer_id'  => $validated['customer_id'],
                'order_date'   => $validated['order_date'],
                'total_amount' => $totalAmount,
                'notes'        => $validated['notes'] ?? null,
                'order_status' => $validated['order_status'],
            ]);

            $order->items()->delete();
            foreach ($validated['items'] as $item) {
                $order->items()->create([
                    'item_name'  => $item['item_name'],
                    'quantity'   => (int) $item['quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'line_total' => (int) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }
        });

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil diperbarui.');
    }
}