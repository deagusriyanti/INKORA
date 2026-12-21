@extends('layouts.app')
@section('title', 'Riwayat Pembayaran')

@section('content')
    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Riwayat Pembayaran</h6>
                    <p class="text-muted small mb-0">Pantau seluruh pembayaran masuk untuk tagihan percetakan Anda</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('payments.create'))
                    <a href="{{ route('payments.create') }}" class="btn btn-lime btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Input Pembayaran
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('payments.index') }}" class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control form-control-sm rounded-3"
                           placeholder="Cari no. invoice, no. pesanan, atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-credit-card select-lead-icon"></i>
                        <select name="payment_method" class="form-select form-select-sm inkora-select" aria-label="Filter Metode Pembayaran" onchange="this.form.submit()">
                            <option value="">Semua Metode</option>
                            <option value="cash" @selected((string) request('payment_method') === 'cash')>Tunai / Cash</option>
                            <option value="transfer" @selected((string) request('payment_method') === 'transfer')>Transfer Bank</option>
                            <option value="qris" @selected((string) request('payment_method') === 'qris')>QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('payment_method'))
                    <div class="col-auto">
                        <a href="{{ route('payments.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Tagihan</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th class="text-end">Nominal Bayar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments ?? [] as $payment)
                            @php
                                $payDate = $payment->payment_date ?? $payment->paid_at ?? $payment->created_at;
                                $invoice = $payment->invoice ?? null;
                                $invoiceNumber = $invoice->invoice_number
                                    ?? $invoice->number
                                    ?? $invoice->code
                                    ?? ($invoice ? 'INV-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT) : '-');

                                $customerName = $invoice?->customer?->customer_name
                                    ?? $invoice?->customer?->name
                                    ?? $invoice?->order?->customer?->customer_name
                                    ?? $invoice?->order?->customer?->name
                                    ?? $payment->customer?->customer_name
                                    ?? $payment->customer?->name
                                    ?? '-';

                                $rawMethod = strtolower((string) ($payment->payment_method ?? $payment->method ?? ''));
                                $methodLabel = match ($rawMethod) {
                                    'cash' => 'Tunai / Cash',
                                    'transfer' => 'Transfer Bank',
                                    'qris' => 'QRIS',
                                    default => $rawMethod !== '' ? str_replace('_', ' ', ucfirst($rawMethod)) : '-',
                                };
                                $methodBadge = match ($rawMethod) {
                                    'cash' => 'bg-success-subtle text-success',
                                    'transfer' => 'bg-primary-subtle text-primary',
                                    'qris' => 'bg-info-subtle text-dark',
                                    default => 'text-bg-light border text-dark',
                                };
                                $payAmount = (float) ($payment->amount ?? $payment->paid_amount ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    @if ($payDate)
                                        {{ \Illuminate\Support\Carbon::parse($payDate)->format('d/m/Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $invoiceNumber }}</td>
                                <td class="fw-medium">{{ $customerName }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $methodBadge }}">
                                        {{ $methodLabel }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">Rp {{ number_format($payAmount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    @if ($invoice && \Illuminate\Support\Facades\Route::has('invoices.show'))
                                        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                            Lihat Nota
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">
                                    Belum ada data pembayaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (isset($payments) && method_exists($payments, 'hasPages') && $payments->hasPages())
                <div class="mt-2">
                    {{ $payments->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection