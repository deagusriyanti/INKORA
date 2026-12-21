@extends('layouts.app')
@section('title', 'Daftar Invoice')

@section('content')
    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Daftar Invoice</h6>
                    <p class="text-muted small mb-0">Kelola semua nota tagihan dari pesanan pelanggan</p>
                </div>
                <a href="{{ route('invoices.create') }}" class="btn btn-sm btn-lime">
                    <i class="bi bi-plus-lg me-1"></i> Buat Invoice
                </a>
            </div>

            <form method="GET" action="{{ route('invoices.index') }}" class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control form-control-sm rounded-3"
                           placeholder="Cari no. invoice, no. pesanan, atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select name="payment_status" class="form-select form-select-sm inkora-select" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected((string) request('payment_status') === (string) $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('payment_status'))
                    <div class="col-auto">
                        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Invoice</th>
                            <th>Pelanggan / Pesanan</th>
                            <th>Tgl Terbit</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            @php
                                $status = strtolower((string) ($invoice->payment_status ?? 'unpaid'));
                                $badgeClass = match ($status) {
                                    'paid' => 'bg-success-subtle text-success',
                                    'partial' => 'bg-info-subtle text-dark',
                                    default => 'bg-warning-subtle text-dark',
                                };
                                $statusLabel = $statuses[$status] ?? ucfirst($status);
                                $invDate = $invoice->invoice_date
                                    ? \Illuminate\Support\Carbon::parse($invoice->invoice_date)->format('d/m/Y')
                                    : '-';
                                $dueDate = $invoice->due_date
                                    ? \Illuminate\Support\Carbon::parse($invoice->due_date)
                                    : null;
                                $isOverdue = $status !== 'paid' && $dueDate && $dueDate->isPast() && !$dueDate->isToday();
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $invoice->invoice_number }}</td>
                                <td>
                                    <div class="fw-medium">{{ $invoice->order?->customer?->customer_name ?? '-' }}</div>
                                    <div class="text-muted small">{{ $invoice->order?->order_number ?? '-' }}</div>
                                </td>
                                <td>{{ $invDate }}</td>
                                <td>
                                    @if ($dueDate)
                                        <span class="{{ $isOverdue ? 'text-danger fw-semibold' : '' }}">
                                            {{ $dueDate->format('d/m/Y') }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $badgeClass }}">{{ $statusLabel }}</span>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format((float) $invoice->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                            Detail
                                        </a>
                                        <form action="{{ route('invoices.destroy', $invoice) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus invoice {{ $invoice->invoice_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2" title="Hapus Invoice">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">
                                    Belum ada data invoice.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="mt-2">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection