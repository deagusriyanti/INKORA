@extends('layouts.app')
@section('title', 'Input Pembayaran')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0">Input Pembayaran Baru</h5>
                        <small class="text-muted">Catat pembayaran DP, cicilan, atau pelunasan tagihan customer</small>
                    </div>
                    <a href="{{ route('payments.index') }}" class="btn btn-sm btn-light border rounded-3">Kembali</a>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('payments.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilih Nomor Invoice <span
                                    class="text-danger">*</span></label>
                            <select name="invoice_id" id="invoiceSelect" class="form-select rounded-3" required>
                                <option value="">-- Pilih Invoice Belum Lunas --</option>
                                @foreach ($invoices as $inv)
                                    <option value="{{ $inv->id }}"
                                        data-customer="{{ $inv->order->customer->customer_name ?? '-' }}"
                                        data-order="{{ $inv->order->order_number ?? '-' }}"
                                        data-total="{{ $inv->total_amount }}"
                                        data-paid="{{ $inv->paid_amount }}"
                                        data-remaining="{{ $inv->remaining_amount }}"
                                        {{ old('invoice_id', $selectedInvoice?->id) == $inv->id ? 'selected' : '' }}>
                                        {{ $inv->invoice_number }} - {{ $inv->order->customer->customer_name ?? '-' }}
                                        (Sisa: Rp {{ number_format($inv->remaining_amount, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="invoiceSummaryBox" class="p-3 bg-light rounded-3 border mb-4 d-none">
                            <div class="row g-2 small">
                                <div class="col-sm-6">
                                    <div class="text-muted">Customer / No. Pesanan</div>
                                    <div class="fw-bold" id="sumCustomer">-</div>
                                </div>
                                <div class="col-sm-6 text-sm-end">
                                    <div class="text-muted">Total Tagihan</div>
                                    <div class="fw-semibold" id="sumTotal">Rp 0</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Sudah Dibayar</div>
                                    <div class="text-success fw-semibold" id="sumPaid">Rp 0</div>
                                </div>
                                <div class="col-6 text-end">
                                    <div class="text-muted">Sisa Tagihan</div>
                                    <div class="text-danger fw-bold fs-6" id="sumRemaining">Rp 0</div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Tanggal Pembayaran <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}"
                                    class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Metode Pembayaran <span
                                        class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select rounded-3" required>
                                    <option value="">-- Pilih Metode --</option>
                                    <option value="Tunai / Cash"
                                        {{ old('payment_method') === 'Tunai / Cash' ? 'selected' : '' }}>Tunai / Cash
                                    </option>
                                    <option value="Transfer Bank"
                                        {{ old('payment_method') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank
                                    </option>
                                    <option value="QRIS" {{ old('payment_method') === 'QRIS' ? 'selected' : '' }}>QRIS
                                    </option>
                                    <option value="E-Wallet"
                                        {{ old('payment_method') === 'E-Wallet' ? 'selected' : '' }}>E-Wallet</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Nominal Pembayaran (Rp) <span
                                        class="text-danger">*</span></label>
                                <div class="d-flex gap-1" id="quickFillBtns">
                                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-3 py-0 px-2 small"
                                        id="btnDp50">DP 50%</button>
                                    <button type="button" class="btn btn-xs btn-outline-dark rounded-3 py-0 px-2 small"
                                        id="btnFullPay">Bayar Lunas</button>
                                </div>
                            </div>
                            <input type="number" step="1" min="1" name="amount" id="amountInput"
                                value="{{ old('amount', $selectedInvoice ? (int) $selectedInvoice->remaining_amount : '') }}"
                                class="form-control rounded-3" placeholder="Masukkan nominal pembayaran..." required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan Pembayaran (Opsional)</label>
                            <textarea name="notes" rows="2" class="form-control rounded-3"
                                placeholder="Contoh: DP 50% via transfer BCA, pelunasan saat pengambilan, dll...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('payments.index') }}" class="btn btn-light border rounded-3">Batal</a>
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
        const invoiceSelect = document.getElementById('invoiceSelect');
        const summaryBox = document.getElementById('invoiceSummaryBox');
        const amountInput = document.getElementById('amountInput');
        let currentRemaining = 0;

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function updateInvoiceSummary(autoFillAmount = false) {
            const opt = invoiceSelect.selectedOptions[0];
            if (!opt || !opt.value) {
                summaryBox.classList.add('d-none');
                currentRemaining = 0;
                return;
            }

            const customer = opt.dataset.customer || '-';
            const order = opt.dataset.order || '-';
            const total = parseFloat(opt.dataset.total) || 0;
            const paid = parseFloat(opt.dataset.paid) || 0;
            currentRemaining = parseFloat(opt.dataset.remaining) || 0;

            document.getElementById('sumCustomer').textContent = `${customer} (${order})`;
            document.getElementById('sumTotal').textContent = formatRupiah(total);
            document.getElementById('sumPaid').textContent = formatRupiah(paid);
            document.getElementById('sumRemaining').textContent = formatRupiah(currentRemaining);
            summaryBox.classList.remove('d-none');

            if (autoFillAmount && currentRemaining > 0) {
                amountInput.value = Math.round(currentRemaining);
            }
        }

        invoiceSelect.addEventListener('change', () => updateInvoiceSummary(true));

        document.getElementById('btnDp50').addEventListener('click', () => {
            if (currentRemaining > 0) {
                amountInput.value = Math.round(currentRemaining / 2);
            }
        });

        document.getElementById('btnFullPay').addEventListener('click', () => {
            if (currentRemaining > 0) {
                amountInput.value = Math.round(currentRemaining);
            }
        });

        // Inisialisasi jika invoice sudah terpilih dari query ?invoice_id=...
        updateInvoiceSummary(false);
    </script>
@endpush