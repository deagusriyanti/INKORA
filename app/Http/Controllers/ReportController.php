<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Services\FeatureGateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const REPORTS = [
        'transactions' => 'Laporan Transaksi',
        'payments' => 'Laporan Pembayaran',
        'invoices' => 'Laporan Tagihan',
        'production' => 'Laporan Produksi',
    ];

    private const ORDER_STATUSES = [
        'received' => 'Pesanan Diterima',
        'queued' => 'Menunggu Produksi',
        'in_production' => 'Sedang Diproduksi',
        'completed' => 'Produksi Selesai',
        'ready' => 'Siap Dikirim/Diambil',
        'handed_over' => 'Sudah Diserahkan ke Pelanggan',
        'cancelled' => 'Dibatalkan',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        return view('reports.index', $this->buildReport($request));
    }

    public function export(Request $request): Response|RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $report = $this->buildReport($request);
        $filename = 'laporan-'.$report['type'].'-'.now()->format('Ymd-His').'.pdf';

        return Pdf::loadView('reports.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    private function buildReport(Request $request): array
    {
        $requestedType = $request->query('type', 'transactions');
        $validationType = is_string($requestedType) && array_key_exists($requestedType, self::REPORTS)
            ? $requestedType
            : 'transactions';

        $filters = $request->validate([
            'type' => ['sometimes', Rule::in(array_keys(self::REPORTS))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(array_keys($this->statusOptions($validationType)))],
        ], [
            'date_to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

        $type = $filters['type'] ?? 'transactions';
        $this->authorizeReport($type);
        $statuses = $this->statusOptions($type);
        $status = $filters['status'] ?? null;

        $rows = match ($type) {
            'transactions' => $this->transactionRows($filters, $status),
            'payments' => $this->paymentRows($filters, $status),
            'invoices' => $this->invoiceRows($filters, $status),
            'production' => $this->productionRows($filters, $status),
        };

        $summary = match ($type) {
            'transactions' => [
                ['label' => 'Jumlah Pesanan', 'value' => $rows->count(), 'format' => 'count'],
                ['label' => 'Nilai Transaksi', 'value' => $rows->sum('amount'), 'format' => 'currency'],
            ],
            'payments' => [
                ['label' => 'Jumlah Pembayaran', 'value' => $rows->count(), 'format' => 'count'],
                ['label' => 'Pembayaran Valid', 'value' => $rows->where('is_valid', true)->sum('amount'), 'format' => 'currency'],
            ],
            'invoices' => [
                ['label' => 'Jumlah Tagihan', 'value' => $rows->count(), 'format' => 'count'],
                ['label' => 'Sisa Tagihan', 'value' => $rows->sum('remaining'), 'format' => 'currency'],
            ],
            'production' => [
                ['label' => 'Jumlah Pesanan Produksi', 'value' => $rows->count(), 'format' => 'count'],
                ['label' => 'Nilai Pesanan', 'value' => $rows->sum('amount'), 'format' => 'currency'],
            ],
        };

        return [
            'type' => $type,
            'title' => self::REPORTS[$type],
            'reports' => self::REPORTS,
            'statuses' => $statuses,
            'rows' => $rows,
            'summary' => $summary,
            'filters' => [
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
                'status' => $status ?? '',
            ],
            'generatedAt' => now(),
        ];
    }

    private function authorizeReport(string $type): void
    {
        if ($type === 'invoices') {
            FeatureGateService::ensure('unpaid_reports');
        }

        if ($type === 'production') {
            FeatureGateService::ensure('operational_reports');
        }
    }

    private function statusOptions(string $type): array
    {
        return match ($type) {
            'transactions', 'production' => self::ORDER_STATUSES + ['all' => 'Semua Status'],
            'payments' => [
                'valid' => 'Valid',
                'cancelled' => 'Dibatalkan',
                'all' => 'Semua Status',
            ],
            'invoices' => [
                'unpaid' => 'Belum Dibayar',
                'dp' => 'DP',
                'partial' => 'Sebagian Dibayar',
                'paid' => 'Lunas',
                'cancelled' => 'Dibatalkan',
                'all' => 'Semua Status',
            ],
        };
    }

    private function transactionRows(array $filters, ?string $status)
    {
        $query = Order::with('customer')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '<=', $date));

        if ($status === 'all') {
            // Include cancelled orders when the report explicitly asks for every status.
        } elseif ($status) {
            $query->where('order_status', $status);
        } else {
            $query->where('order_status', '!=', 'cancelled');
        }

        return $query->orderByDesc('order_date')->orderByDesc('id')->get()->map(fn (Order $order) => [
            'date' => $order->order_date?->format('d/m/Y') ?? '-',
            'reference' => $order->order_number,
            'party' => $order->customer?->customer_name ?? $order->customer?->name ?? '-',
            'status' => $order->status_label,
            'detail' => 'Pesanan',
            'amount' => (float) $order->total_amount,
            'is_valid' => true,
            'remaining' => 0,
        ]);
    }

    private function paymentRows(array $filters, ?string $status)
    {
        $query = Payment::with(['invoice.order.customer'])
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('payment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('payment_date', '<=', $date));

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        } elseif (! $status) {
            $query->where('status', 'valid');
        }

        return $query->orderByDesc('payment_date')->orderByDesc('id')->get()->map(function (Payment $payment) {
            $customer = $payment->invoice?->order?->customer;

            return [
                'date' => $payment->payment_date?->format('d/m/Y') ?? $payment->created_at?->format('d/m/Y') ?? '-',
                'reference' => $payment->invoice?->invoice_number ?? 'Pembayaran #'.$payment->id,
                'party' => $customer?->customer_name ?? $customer?->name ?? '-',
                'status' => $payment->status === 'valid' ? 'Valid' : 'Dibatalkan',
                'detail' => str_replace('_', ' ', ucfirst((string) $payment->payment_method)),
                'amount' => (float) $payment->amount,
                'is_valid' => $payment->status === 'valid',
                'remaining' => 0,
            ];
        });
    }

    private function invoiceRows(array $filters, ?string $status)
    {
        $query = Invoice::with('order.customer')
            ->withSum(['payments as valid_paid_amount' => fn (Builder $payments) => $payments->where('status', 'valid')], 'amount')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '<=', $date));

        if ($status && $status !== 'all') {
            $query->where('payment_status', $status);
        } elseif (! $status) {
            $query->whereIn('payment_status', ['unpaid', 'dp', 'partial']);
        }

        return $query->orderByDesc('invoice_date')->orderByDesc('id')->get()->map(function (Invoice $invoice) {
            $customer = $invoice->order?->customer;
            $remaining = max(0, (float) $invoice->total_amount - (float) ($invoice->valid_paid_amount ?? 0));

            return [
                'date' => $invoice->invoice_date?->format('d/m/Y') ?? $invoice->created_at?->format('d/m/Y') ?? '-',
                'reference' => $invoice->invoice_number ?? 'Tagihan #'.$invoice->id,
                'party' => $customer?->customer_name ?? $customer?->name ?? '-',
                'status' => $invoice->status_label,
                'detail' => ($invoice->due_date ? 'Jatuh tempo '.$invoice->due_date->format('d/m/Y') : 'Tanpa tanggal jatuh tempo')
                    .' · Sisa Rp '.number_format($remaining, 0, ',', '.'),
                'amount' => $remaining,
                'is_valid' => true,
                'remaining' => $remaining,
            ];
        });
    }

    private function productionRows(array $filters, ?string $status)
    {
        $query = Order::with('customer')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '<=', $date));

        if ($status && $status !== 'all') {
            $query->where('order_status', $status);
        } elseif (! $status) {
            $query->where('order_status', '!=', 'cancelled');
        }

        return $query->orderByDesc('order_date')->orderByDesc('id')->get()->map(fn (Order $order) => [
            'date' => $order->order_date?->format('d/m/Y') ?? '-',
            'reference' => $order->order_number,
            'party' => $order->customer?->customer_name ?? $order->customer?->name ?? '-',
            'status' => $order->status_label,
            'detail' => 'Status operasional pesanan',
            'amount' => (float) $order->total_amount,
            'is_valid' => true,
            'remaining' => 0,
        ]);
    }
}
