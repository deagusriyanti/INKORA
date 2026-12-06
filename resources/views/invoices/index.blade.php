@extends('layouts.app')
@section('title', 'Manajemen Tagihan')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0">Daftar Tagihan (Invoice)</h5>
                <small class="text-muted">Pantau seluruh tagihan pesanan, status DP, pelunasan, dan cetak nota</small>
            </div>
            <a href="{{ route('payments.create') }}" class="btn btn-lime">
                <i class="bi bi-wallet2 me-1"></i> Input Pembayaran
            </a>
        </div>

        <div class="card-body p-4">
            <form method="GET" action="{{ route('invoices.index') }}" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ $search }}" class="form-control rounded-3"
                        placeholder="Cari no. invoice, no. pesanan, atau customer...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select rounded-3">
                        <option value="">-- Semua Status Tagihan --</option>
                        <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Belum Dibayar</option>
                        <option value="dp" {{ $status === 'dp' ? 'selected' : '' }}>DP / Uang Muka</option>
                        <option value="partial" {{ $status === 'partial' ? 'selected' : '' }}>Cicilan / Sebagian</option>
                        <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Lunas</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark rounded-3 px-3">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                    @if ($search || $status)
                        <a href="{{ route('invoices.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th>No. Invoice</th>
                            <th>Customer & Pesanan</th>
                            <th>Tgl Invoice / Jatuh Tempo</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-end">Sisa Tagihan</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $invoice)
                            @php
                                $statusBadge = match ($invoice->payment_status) {
                                    'paid' => 'bg-success-subtle text-success border border-success-subtle',
                                    'dp', 'partial' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'unpaid' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                    'cancelled' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                    default => 'bg-light text-dark border',
                                };
                            @endphp
                            <tr>
                                <td class="fw-semibold">
                                    <a href="{{ route('invoices.show', $invoice) }}"
                                        class="text-decoration-none text-dark">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $invoice->order->customer->customer_name ?? '-' }}</div>
                                    <div class="small text-muted">
                                        Pesanan:
                                        @if ($invoice->order)
                                            <a href="{{ route('orders.show', $invoice->order) }}"
                                                class="text-decoration-none">
                                                {{ $invoice->order->order_number }}
                                            </a>
                                        @else
                                            -
                                        @endif
                                    </div>
                                </td>
                                <td class="small">
                                    <div>{{ $invoice->invoice_date?->translatedFormat('d M Y') }}</div>
                                    <div class="text-muted">
                                        Tempo: {{ $invoice->due_date?->translatedFormat('d M Y') ?? '-' }}
                                    </div>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="text-end fw-bold {{ $invoice->remaining_amount > 0 ? 'text-danger' : 'text-success' }}">
                                    Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-3 {{ $statusBadge }}">
                                        {{ $invoice->status_label }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('invoices.show', $invoice) }}"
                                        class="btn btn-sm btn-light border rounded-3" title="Detail Tagihan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('invoices.print', $invoice) }}" target="_blank"
                                        class="btn btn-sm btn-light border rounded-3" title="Cetak Nota">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="{{ route('invoices.pdf', $invoice) }}"
                                        class="btn btn-sm btn-light border rounded-3" title="Download PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                    @if ($invoice->remaining_amount > 0 && $invoice->payment_status !== 'cancelled')
                                        <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}"
                                            class="btn btn-sm btn-lime" title="Input Pembayaran">
                                            <i class="bi bi-cash-coin"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada data tagihan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $invoices->links() }}
            </div>
        </div>
    </div>
@endsection