@extends('layouts.app')
@section('title', 'Buat Nota')

@section('content')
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
                    <h5 class="fw-bold mb-0">Buat Nota Baru</h5>
                    <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border rounded-3">Kembali</a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('invoices.store') }}" method="POST">
                        @csrf

                        @if (isset($orders) && count($orders) > 0)
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Pesanan <span class="text-danger">*</span></label>
                                <select name="order_id" id="orderSelect" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Pesanan --</option>
                                    @foreach ($orders as $order)
                                        @php
                                            $ordNumber = $order->order_number ?? ('ORD-' . str_pad($order->id, 4, '0', STR_PAD_LEFT));
                                            $custName = $order->customer->name ?? $order->customer->customer_name ?? '-';
                                            $ordTotal = (float) ($order->total_amount ?? $order->total ?? 0);
                                        @endphp
                                        <option value="{{ $order->id }}" data-total="{{ $ordTotal }}"
                                            @selected(old('order_id', request('order_id')) == $order->id)>
                                            {{ $ordNumber }} — {{ $custName }} (Rp {{ number_format($ordTotal, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif (isset($customers) && count($customers) > 0)
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Pelanggan <span class="text-danger">*</span></label>
                                <select name="customer_id" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Pelanggan --</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                            {{ $customer->name ?? $customer->customer_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Nota <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date"
                                    value="{{ old('invoice_date', now()->toDateString()) }}"
                                    class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Jatuh Tempo (Opsional)</label>
                                <input type="date" name="due_date" value="{{ old('due_date') }}"
                                    class="form-control rounded-3">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Total Tagihan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="total_amount" id="totalAmountInput"
                                value="{{ old('total_amount', 0) }}" class="form-control rounded-3" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan Nota</label>
                            <textarea name="notes" rows="3" class="form-control rounded-3"
                                placeholder="Catatan tambahan pada nota tagihan (opsional)">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('invoices.index') }}" class="btn btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-lime px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Nota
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
        const orderSelect = document.getElementById('orderSelect');
        const totalInput = document.getElementById('totalAmountInput');
        if (orderSelect && totalInput) {
            orderSelect.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                const total = selected ? selected.getAttribute('data-total') : null;
                if (total !== null && total !== '') {
                    totalInput.value = total;
                }
            });
        }
    });
</script>
@endpush