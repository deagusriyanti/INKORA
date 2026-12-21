@extends('layouts.app')
@section('title', 'Buat Invoice')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">Buat Invoice Baru</h6>
                        <small class="text-muted">Pilih pesanan yang belum memiliki invoice, lalu atur tanggal jatuh tempo</small>
                    </div>
                    <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                        Kembali
                    </a>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('invoices.store') }}" method="POST" id="createInvoiceForm">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilih Pesanan <span class="text-danger">*</span></label>
                            <div class="inkora-select-wrap">
                                <i class="bi bi-receipt select-lead-icon"></i>
                                <select name="order_id"
                                        id="orderPicker"
                                        class="form-select form-select-sm inkora-select @error('order_id') is-invalid @enderror"
                                        required>
                                    <option value="">-- Pilih Pesanan --</option>
                                    @foreach ($orders as $order)
                                        <option value="{{ $order->id }}"
                                                data-total="{{ (float) $order->total_amount }}"
                                                data-customer="{{ $order->customer?->customer_name ?? '-' }}"
                                                @selected((string) old('order_id', $selectedOrderId) === (string) $order->id)>
                                            {{ $order->order_number }} — {{ $order->customer?->customer_name ?? '-' }} (Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('order_id')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Invoice <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="invoice_date"
                                       value="{{ old('invoice_date', now()->toDateString()) }}"
                                       class="form-control form-control-sm rounded-3 @error('invoice_date') is-invalid @enderror"
                                       required>
                                @error('invoice_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Jatuh Tempo</label>
                                <input type="date"
                                       name="due_date"
                                       value="{{ old('due_date', now()->addDays(7)->toDateString()) }}"
                                       class="form-control form-control-sm rounded-3 @error('due_date') is-invalid @enderror">
                                @error('due_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="p-2 bg-light border rounded-3 mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small">Pelanggan</div>
                                <div class="fw-semibold" id="previewCustomer">-</div>
                            </div>
                            <div class="text-end">
                                <div class="text-muted small">Total Tagihan</div>
                                <div class="fw-bold" id="previewTotal">Rp 0</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="notes"
                                      rows="2"
                                      class="form-control form-control-sm rounded-3 @error('notes') is-invalid @enderror"
                                      placeholder="Instruksi pembayaran atau catatan rekening (opsional)">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-sm btn-lime px-3">
                                <i class="bi bi-check-lg me-1"></i> Simpan Invoice
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const picker = document.getElementById('orderPicker');
                const customerEl = document.getElementById('previewCustomer');
                const totalEl = document.getElementById('previewTotal');

                const updatePreview = () => {
                    const selected = picker.options[picker.selectedIndex];
                    if (!selected || !selected.value) {
                        customerEl.textContent = '-';
                        totalEl.textContent = 'Rp 0';
                        return;
                    }
                    const total = parseFloat(selected.dataset.total || 0);
                    customerEl.textContent = selected.dataset.customer || '-';
                    totalEl.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
                };

                picker.addEventListener('change', updatePreview);
                updatePreview();
            });
        </script>
    @endpush
@endsection