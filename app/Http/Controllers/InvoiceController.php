<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public const PAYMENT_STATUSES = [
        'unpaid'  => 'Belum Dibayar',
        'partial' => 'Sebagian / DP',
        'paid'    => 'Lunas',
    ];

    public function index(Request $request)
    {
        $query = Invoice::with(['order.customer'])
            ->latest('invoice_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('customer_name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('payment_status')) {
            $status = trim((string) $request->string('payment_status'));
            $query->where('payment_status', $status);
        }

        $invoices = $query->paginate(15)->withQueryString();
        $statuses = self::PAYMENT_STATUSES;

        return view('invoices.index', compact('invoices', 'statuses'));
    }

    public function create(Request $request)
    {
        $orders = Order::with(['customer', 'items'])
            ->whereDoesntHave('invoices')
            ->latest()
            ->get();

        $selectedOrderId = $request->query('order_id');

        return view('invoices.create', compact('orders', 'selectedOrderId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id'     => ['required', 'integer', 'exists:orders,id'],
            'invoice_date' => ['required', 'date'],
            'due_date'     => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes'        => ['nullable', 'string'],
        ]);

        $order = Order::with('customer')->findOrFail($validated['order_id']);

        $invoice = DB::transaction(function () use ($validated, $order) {
            return Invoice::create([
                'order_id'       => $order->id,
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . random_int(1000, 9999),
                'invoice_date'   => $validated['invoice_date'],
                'due_date'       => $validated['due_date'] ?? null,
                'total_amount'   => (float) $order->total_amount,
                'paid_amount'    => 0,
                'payment_status' => 'unpaid',
                'notes'          => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice berhasil dibuat.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['order.customer', 'order.items']);

        return view('invoices.show', compact('invoice'));
    }

    public function destroy(Invoice $invoice)
    {
        if ((float) ($invoice->paid_amount ?? 0) > 0) {
            return back()->with('error', 'Invoice tidak dapat dihapus karena sudah ada pembayaran masuk.');
        }

        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice berhasil dihapus.');
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['order.customer', 'order.items']);

        return view('invoices.print', compact('invoice'));
    }

    public function downloadPdf(Invoice $invoice)
    {
        $invoice->load(['order.customer', 'order.items']);

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('invoices.pdf', compact('invoice'));
            return $pdf->download($invoice->invoice_number . '.pdf');
        }

        return view('invoices.print', compact('invoice'));
    }
}