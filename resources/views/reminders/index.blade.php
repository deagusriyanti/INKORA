@extends('layouts.app')
@section('title', 'Pengingat Tagihan')

@section('content')
    <div class="card">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h6 class="fw-bold mb-0">Pengingat Tagihan</h6>
                    <p class="text-muted small mb-0">Pantau tagihan yang belum lunas atau mendekati jatuh tempo</p>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('invoices.index'))
                    <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border rounded-3">
                        <i class="bi bi-receipt me-1"></i> Semua Tagihan
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('reminders.index') }}" class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control form-control-sm rounded-3"
                           placeholder="Cari no. tagihan, no. pesanan, atau pelanggan...">
                </div>
                <div class="col-md-3">
                    <div class="inkora-select-wrap">
                        <i class="bi bi-funnel select-lead-icon"></i>
                        <select name="status" class="form-select form-select-sm inkora-select" aria-label="Filter Status Pengingat" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="overdue" @selected((string) request('status') === 'overdue')>Lewat Jatuh Tempo</option>
                            <option value="unpaid" @selected((string) request('status') === 'unpaid')>Belum Dibayar</option>
                            <option value="partial" @selected((string) request('status') === 'partial')>Dibayar Sebagian</option>
                        </select>
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="bi bi-search me-1"></i> Filter
                    </button>
                </div>
                @if (request()->filled('search') || request()->filled('status'))
                    <div class="col-auto">
                        <a href="{{ route('reminders.index') }}" class="btn btn-light btn-sm border rounded-3">Reset</a>
                    </div>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Tagihan</th>
                            <th>Pelanggan / Pesanan</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th class="text-end">Sisa Tagihan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $items = $reminders ?? $invoices ?? [];
                        @endphp
                        @forelse ($items as $item)
                            @php
                                $invoice = $item->invoice ?? $item;
                                $invoiceNumber = $invoice->invoice_number
                                    ?? $invoice->number
                                    ?? $invoice->code
                                    ?? ('INV-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT));

                                $customer = $invoice->customer ?? $invoice->order?->customer ?? null;
                                $customerName = $customer?->customer_name ?? $customer?->name ?? '-';
                                $orderNumber = $invoice->order?->order_number;

                                $dueDateRaw = $item->due_date ?? $invoice->due_date ?? null;
                                $dueDate = $dueDateRaw ? \Illuminate\Support\Carbon::parse($dueDateRaw) : null;
                                $isOverdue = $dueDate && $dueDate->isPast() && !$dueDate->isToday();

                                $totalAmount = (float) ($invoice->total_amount ?? $invoice->total ?? $invoice->amount ?? 0);
                                $paidAmount = (float) ($invoice->paid_amount ?? $invoice->total_paid ?? 0);
                                $remaining = isset($invoice->remaining_amount)
                                    ? (float) $invoice->remaining_amount
                                    : max(0, $totalAmount - $paidAmount);

                                $rawStatus = strtolower((string) ($invoice->payment_status ?? $invoice->status ?? 'unpaid'));
                                $statusLabel = match (true) {
                                    $isOverdue => 'Lewat Tempo',
                                    in_array($rawStatus, ['partial', 'dp'], true) => 'Sebagian / DP',
                                    default => 'Belum Dibayar',
                                };
                                $badgeClass = match (true) {
                                    $isOverdue => 'bg-danger-subtle text-danger',
                                    in_array($rawStatus, ['partial', 'dp'], true) => 'bg-info-subtle text-dark',
                                    default => 'bg-warning-subtle text-dark',
                                };

                                $rawPhone = preg_replace('/[^0-9]/', '', (string) ($customer?->phone ?? ''));
                                $waPhone = str_starts_with($rawPhone, '0')
                                    ? '62' . substr($rawPhone, 1)
                                    : $rawPhone;
                                $waText = urlencode("Halo {$customerName}, kami dari Inkora ingin mengingatkan tagihan {$invoiceNumber} sebesar Rp " . number_format($remaining, 0, ',', '.') . ". Terima kasih.");
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $invoiceNumber }}</td>
                                <td>
                                    <div class="fw-medium">{{ $customerName }}</div>
                                    @if ($orderNumber)
                                        <div class="text-muted small">Pesanan: {{ $orderNumber }}</div>
                                    @endif
                                </td>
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
                                    <span class="badge rounded-pill {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format($remaining, 0, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if ($waPhone !== '')
                                            <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="btn btn-sm btn-lime py-0 px-2"
                                               title="Kirim Pengingat WhatsApp">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        @endif
                                        @if (\Illuminate\Support\Facades\Route::has('invoices.show'))
                                            <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                                                Detail
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">
                                    Tidak ada tagihan yang perlu diingatkan saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (isset($items) && method_exists($items, 'hasPages') && $items->hasPages())
                <div class="mt-2">
                    {{ $items->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection