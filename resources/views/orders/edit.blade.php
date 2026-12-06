@extends('layouts.app')
@section('title', 'Edit Pesanan ' . $order->order_number)

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold mb-0">Edit Pesanan {{ $order->order_number }}</h5>
                        <small class="text-muted">Perubahan item akan otomatis memperbarui nominal pada invoice terkait</small>
                    </div>
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3">Kembali</a>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('orders.update', $order) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer / Pemesan <span
                                        class="text-danger">*</span></label>
                                <select name="customer_id" class="form-select rounded-3" required>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}"
                                            {{ old('customer_id', $order->customer_id) == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->customer_name }} ({{ $customer->phone }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tanggal Pesanan <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="order_date"
                                    value="{{ old('order_date', $order->order_date?->format('Y-m-d')) }}"
                                    class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Jatuh Tempo Tagihan</label>
                                <input type="date" name="due_date"
                                    value="{{ old('due_date', $order->latestInvoice?->due_date?->format('Y-m-d')) }}"
                                    class="form-control rounded-3">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan Pesanan (Opsional)</label>
                            <textarea name="notes" rows="2" class="form-control rounded-3">{{ old('notes', $order->notes) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">Daftar Item Pesanan <span
                                    class="text-danger">*</span></label>
                            <button type="button" class="btn btn-sm btn-dark rounded-3" id="addItemBtn">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Baris Item
                            </button>
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr>
                                        <th style="width: 25%">Produk Katalog</th>
                                        <th style="width: 21%">Nama Item / Custom</th>
                                        <th style="width: 10%">Satuan</th>
                                        <th style="width: 10%">Qty</th>
                                        <th style="width: 14%">Harga Satuan</th>
                                        <th style="width: 14%" class="text-end">Subtotal</th>
                                        <th style="width: 6%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    @foreach ($order->items as $idx => $item)
                                        <tr class="item-row">
                                            <td>
                                                <select name="items[{{ $idx }}][product_id]"
                                                    class="form-select form-select-sm rounded-3 product-select">
                                                    <option value="">-- Custom / Pilih --</option>
                                                    @foreach ($products as $product)
                                                        <option value="{{ $product->id }}"
                                                            data-name="{{ $product->product_name }}"
                                                            data-unit="{{ $product->unit }}"
                                                            data-price="{{ $product->price }}"
                                                            {{ $item->product_id == $product->id ? 'selected' : '' }}>
                                                            {{ $product->product_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="items[{{ $idx }}][item_notes]"
                                                    value="{{ $item->item_notes }}"
                                                    class="form-control form-control-sm rounded-3 mt-1"
                                                    placeholder="Ukuran / finishing...">
                                            </td>
                                            <td>
                                                <input type="text" name="items[{{ $idx }}][product_name]"
                                                    value="{{ $item->product_name }}"
                                                    class="form-control form-control-sm rounded-3 item-name" required>
                                            </td>
                                            <td>
                                                <input type="text" name="items[{{ $idx }}][unit]"
                                                    value="{{ $item->unit }}"
                                                    class="form-control form-control-sm rounded-3 item-unit">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0.01"
                                                    name="items[{{ $idx }}][quantity]"
                                                    value="{{ $item->quantity }}"
                                                    class="form-control form-control-sm rounded-3 item-qty" required>
                                            </td>
                                            <td>
                                                <input type="number" step="1" min="0"
                                                    name="items[{{ $idx }}][unit_price]"
                                                    value="{{ (int) $item->unit_price }}"
                                                    class="form-control form-control-sm rounded-3 item-price" required>
                                            </td>
                                            <td class="text-end fw-semibold item-subtotal">Rp
                                                {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger rounded-3 remove-row"
                                                    title="Hapus Baris">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-light">
                                        <th colspan="5" class="text-end">Total Pesanan:</th>
                                        <th class="text-end fs-6 fw-bold text-dark" id="grandTotal">Rp
                                            {{ number_format($order->total_amount, 0, ',', '.') }}</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('orders.show', $order) }}"
                                class="btn btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-lime px-4">
                                <i class="bi bi-save me-1"></i> Simpan Perubahan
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
        let rowIndex = {{ $order->items->count() }};
        const productsOptions = `
            <option value="">-- Custom / Pilih --</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" data-name="{{ e($product->product_name) }}" data-unit="{{ e($product->unit) }}" data-price="{{ $product->price }}">
                    {{ e($product->product_name) }}
                </option>
            @endforeach
        `;

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function recalculate() {
            let total = 0;
            document.querySelectorAll('#itemsBody .item-row').forEach(row => {
                const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
                const price = parseFloat(row.querySelector('.item-price').value) || 0;
                const sub = qty * price;
                row.querySelector('.item-subtotal').textContent = formatRupiah(sub);
                total += sub;
            });
            document.getElementById('grandTotal').textContent = formatRupiah(total);
        }

        document.getElementById('addItemBtn').addEventListener('click', () => {
            const tr = document.createElement('tr');
            tr.className = 'item-row';
            tr.innerHTML = `
                <td>
                    <select name="items[${rowIndex}][product_id]" class="form-select form-select-sm rounded-3 product-select">${productsOptions}</select>
                    <input type="text" name="items[${rowIndex}][item_notes]" class="form-control form-control-sm rounded-3 mt-1" placeholder="Ukuran / finishing...">
                </td>
                <td><input type="text" name="items[${rowIndex}][product_name]" class="form-control form-control-sm rounded-3 item-name" required></td>
                <td><input type="text" name="items[${rowIndex}][unit]" class="form-control form-control-sm rounded-3 item-unit" value="pcs"></td>
                <td><input type="number" step="0.01" min="0.01" name="items[${rowIndex}][quantity]" class="form-control form-control-sm rounded-3 item-qty" value="1" required></td>
                <td><input type="number" step="1" min="0" name="items[${rowIndex}][unit_price]" class="form-control form-control-sm rounded-3 item-price" value="0" required></td>
                <td class="text-end fw-semibold item-subtotal">Rp 0</td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger rounded-3 remove-row"><i class="bi bi-trash"></i></button></td>
            `;
            document.getElementById('itemsBody').appendChild(tr);
            rowIndex++;
        });

        document.getElementById('itemsBody').addEventListener('change', e => {
            if (e.target.classList.contains('product-select')) {
                const opt = e.target.selectedOptions[0];
                const row = e.target.closest('.item-row');
                if (opt.value) {
                    row.querySelector('.item-name').value = opt.dataset.name || '';
                    row.querySelector('.item-unit').value = opt.dataset.unit || 'pcs';
                    row.querySelector('.item-price').value = opt.dataset.price || 0;
                }
                recalculate();
            }
        });

        document.getElementById('itemsBody').addEventListener('input', e => {
            if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
                recalculate();
            }
        });

        document.getElementById('itemsBody').addEventListener('click', e => {
            const btn = e.target.closest('.remove-row');
            if (btn && document.querySelectorAll('#itemsBody .item-row').length > 1) {
                btn.closest('.item-row').remove();
                recalculate();
            }
        });
    </script>
@endpush