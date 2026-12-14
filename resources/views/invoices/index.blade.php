@extends('layouts.app')
@section('title', 'Daftar Tagihan')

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
                    <h4 class="fw-bold mb-1">Daftar Tagihan</h4>
                    <p class="text-muted small mb-0">Kelola nota tagihan dan status pembayaran pelanggan</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('invoices.create'))
                    <a href="{{ route('invoices.create') }}" class="btn btn-lime px-3 py-2 fw-semibold rounded-3">
                        <i class="bi bi-plus-lg me-1"></i> Buat Nota
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('invoices.index') }}" class="row g-2 align-items-center mb-4">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="form-control rounded-3" placeholder="Cari no. invoice, no. pesanan, atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select rounded-3">
                        <option value="">Semua Status</option>
                        @if (isset($statuses) && is_iterable($statuses))
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === (string) $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        @else
                            <option value="unpaid" @selected(request('status') === 'unpaid')>Belum Dibayar</option>
                            <option value="partial" @selected(request('status') === 'partial')>Dibayar Sebagian</option>
                            <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                        @endif
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark px-4 rounded-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('status'))
                    <div class="col-auto">
                        <a href="{{ route('invoices.index') }}" class="btn btn-light border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table align-middle table-hover mb-0">
                    <thead class="table-light text-secondary small text-uppercase">
                        <tr>
                            <th>No. Tagihan</th>
                            <th>Pelanggan / Pesanan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices ?? [] as $invoice)
                            @php
                                $invoiceNumber = $invoice->invoice_number
                                    ?? $invoice->number
                                    ?? $invoice->code
                                    ?? ('INV-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT));

                                $customerName = $invoice->customer->name
                                    ?? $invoice->customer->customer_name
                                    ?? $invoice->order->customer->name
                                    ?? $invoice->order->customer->customer_name
                                    ?? '-';

                                $orderNumber = $invoice->order->order_number ?? null;
                                $invoiceDate = $invoice->invoice_date ?? $invoice->issued_at ?? $invoice->created_at;
                                $statusVal = $invoice->status_label ?? $invoice->status ?? 'Belum Dibayar';
                                $totalAmount = (float) ($invoice->total_amount ?? $invoice->total ?? $invoice->amount ?? 0);
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $invoiceNumber }}</td>
                                <td>
                                    <div>{{ $customerName }}</div>
                                    @if ($orderNumber)
                                        <div class="text-muted small">Pesanan: {{ $orderNumber }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($invoiceDate)
                                        {{ \Illuminate\Support\Carbon::parse($invoiceDate)->format('d/m/Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
                                        {{ str_replace('_', ' ', ucfirst((string) $statusVal)) }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if (\Illuminate\Support\Facades\Route::has('invoices.show'))
                                            <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-light border rounded-3">
                                                Detail
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    Belum ada data tagihan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (isset($invoices) && method_exists($invoices, 'links'))
                <div class="mt-3">
                    {{ $invoices->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection