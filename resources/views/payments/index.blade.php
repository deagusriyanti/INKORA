@extends('layouts.app')
@section('title', 'Riwayat Pembayaran')

@section('content')
    @if (session('success'))
        <div class="alert alert-success rounded-3 mb-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Riwayat Pembayaran</h4>
                    <p class="text-muted small mb-0">Pantau seluruh pembayaran masuk untuk tagihan percetakan Anda</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('payments.create'))
                    <a href="{{ route('payments.create') }}" class="btn btn-lime px-3 py-2 fw-semibold rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Input Pembayaran
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('payments.index') }}" class="row g-2 align-items-center mb-4">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="form-control rounded-3" placeholder="Cari no. invoice, no. pesanan, atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <select name="payment_method" class="form-select rounded-3">
                        <option value="">Semua Metode</option>
                        <option value="cash" @selected(request('payment_method') === 'cash')>Tunai / Cash</option>
                        <option value="transfer" @selected(request('payment_method') === 'transfer')>Transfer Bank</option>
                        <option value="qris" @selected(request('payment_method') === 'qris')>QRIS</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark px-4 rounded-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('payment_method'))
                    <div class="col-auto">
                        <a href="{{ route('payments.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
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

                                $customerName = $invoice->customer->name
                                    ?? $invoice->customer->customer_name
                                    ?? $invoice->order->customer->name
                                    ?? $invoice->order->customer->customer_name
                                    ?? $payment->customer->name
                                    ?? '-';

                                $payMethod = $payment->payment_method ?? $payment->method ?? '-';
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
                                <td>{{ $customerName }}</td>
                                <td>
                                    <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
                                        {{ str_replace('_', ' ', ucfirst((string) $payMethod)) }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">Rp {{ number_format($payAmount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    @if ($invoice && \Illuminate\Support\Facades\Route::has('invoices.show'))
                                        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-light border rounded-3">
                                            Lihat Nota
                                        </a>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    Belum ada data pembayaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (isset($payments) && method_exists($payments, 'links'))
                <div class="mt-3">
                    {{ $payments->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection