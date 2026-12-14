@extends('layouts.app')
@section('title', 'Input Pembayaran')

@section('content')
    @php
        $selectedInvoiceId = old('invoice_id', request('invoice_id', $invoice->id ?? null));
    @endphp

    <div class="row justify-content-center">
        <div class="col-lg-8">
            @if ($errors->any())
                <div class="alert alert-danger rounded-3 mb-3">
                    <div class="fw-semibold mb-1">Periksa kembali data yang dimasukkan:</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Input Pembayaran Baru</h5>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('payments.index') ? route('payments.index') : route('invoices.index') }}"
                        class="btn btn-sm btn-light border rounded-3">Kembali</a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('payments.store') }}" method="POST">
                        @csrf

                        @if (isset($invoices) && count($invoices) > 0)
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Tagihan / Nota <span class="text-danger">*</span></label>
                                <select name="invoice_id" id="invoiceSelect" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Tagihan --</option>
                                    @foreach ($invoices as $inv)
                                        @php
                                            $invNumber = $inv->invoice_number
                                                ?? $inv->number
                                                ?? $inv->code
                                                ?? ('INV-' . str_pad($inv->id, 4, '0', STR_PAD_LEFT));
                                            $custName = $inv->customer->name
                                                ?? $inv->customer->customer_name
                                                ?? $inv->order->customer->name
                                                ?? $inv->order->customer->customer_name
                                                ?? '-';
                                            $invTotal = (float) ($inv->total_amount ?? $inv->total ?? $inv->amount ?? 0);
                                            $invPaid = isset($inv->paid_amount)
                                                ? (float) $inv->paid_amount
                                                : (float) ($inv->payments ?? collect())->sum(fn($p) => (float) ($p->amount ?? $p->paid_amount ?? 0));
                                            $invRemaining = isset($inv->remaining_amount)
                                                ? (float) $inv->remaining_amount
                                                : max($invTotal - $invPaid, 0);
                                        @endphp
                                        <option value="{{ $inv->id }}" data-remaining="{{ $invRemaining }}"
                                            @selected((string) $selectedInvoiceId === (string) $inv->id)>
                                            {{ $invNumber }} — {{ $custName }} (Sisa: Rp {{ number_format($invRemaining, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif (isset($invoice))
                            @php
                                $invNumber = $invoice->invoice_number
                                    ?? $invoice->number
                                    ?? $invoice->code
                                    ?? ('INV-' . str_pad($invoice->id, 4, '0', STR_PAD_LEFT));
                                $invTotal = (float) ($invoice->total_amount ?? $invoice->total ?? $invoice->amount ?? 0);
                                $invPaid = isset($invoice->paid_amount)
                                    ? (float) $invoice->paid_amount
                                    : (float) ($invoice->payments ?? collect())->sum(fn($p) => (float) ($p->amount ?? $p->paid_amount ?? 0));
                                $invRemaining = isset($invoice->remaining_amount)
                                    ? (float) $invoice->remaining_amount
                                    : max($invTotal - $invPaid, 0);
                            @endphp
                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Tagihan / Nota</label>
                                <input type="text" class="form-control rounded-3 bg-light"
                                    value="{{ $invNumber }} (Sisa: Rp {{ number_format($invRemaining, 0, ',', '.') }})" readonly>
                            </div>
                        @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Pembayaran <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date"
                                    value="{{ old('payment_date', now()->toDateString()) }}"
                                    class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Metode Pembayaran <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Metode --</option>
                                    <option value="cash" @selected(old('payment_method') === 'cash')>Tunai / Cash</option>
                                    <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                                    <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="paymentAmountInput"
                                value="{{ old('amount', $invRemaining ?? 0) }}" class="form-control rounded-3" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan Pembayaran</label>
                            <textarea name="notes" rows="3" class="form-control rounded-3"
                                placeholder="Contoh: DP 50%, transfer BCA, atau pelunasan (opsional)">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ \Illuminate\Support\Facades\Route::has('payments.index') ? route('payments.index') : route('invoices.index') }}"
                                class="btn btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-lime px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const invoiceSelect = document.getElementById('invoiceSelect');
        const amountInput = document.getElementById('paymentAmountInput');
        if (invoiceSelect && amountInput) {
            const fillRemaining = function () {
                const selected = invoiceSelect.options[invoiceSelect.selectedIndex];
                const remaining = selected ? selected.getAttribute('data-remaining') : null;
                if (remaining !== null && remaining !== '' && (!amountInput.value || Number(amountInput.value) === 0)) {
                    amountInput.value = remaining;
                }
            };
            invoiceSelect.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                const remaining = selected ? selected.getAttribute('data-remaining') : null;
                if (remaining !== null && remaining !== '') {
                    amountInput.value = remaining;
                }
            });
            fillRemaining();
        }
    });
</script>
@endpush