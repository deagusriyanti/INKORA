@extends('layouts.app')
@section('title', 'Edit Pesanan')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0">Edit Pesanan: {{ $order->order_number }}</h6>
                        <small class="text-muted">Perbarui data pelanggan, status, atau rincian item cetak</small>
                    </div>
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3 py-0 px-2">
                        Kembali
                    </a>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('orders.update', $order) }}" method="POST" id="editOrderForm">
                        @csrf
                        @method('PUT')

                        <div class="row g-2 mb-3">
                            <div class="col-md-5">
                                @php
                                    $selectedCustomerId = old('customer_id', $order->customer_id);
                                    $selectedCustomer = $customers->firstWhere('id', $selectedCustomerId);
                                @endphp
                                <label class="form-label fw-semibold">Pelanggan <span class="text-danger">*</span></label>
                                <div class="inkora-select-wrap inkora-combo-wrap" id="customerCombo">
                                    <i class="bi bi-search select-lead-icon"></i>
                                    <input type="text"
                                           id="customerSearchInput"
                                           class="form-control form-control-sm rounded-3 inkora-combo-input @error('customer_id') is-invalid @enderror"
                                           placeholder="Ketik nama atau no. HP pelanggan..."
                                           value="{{ $selectedCustomer?->customer_name ?? '' }}"
                                           autocomplete="off"
                                           required>
                                    <input type="hidden" name="customer_id" id="customerIdInput" value="{{ $selectedCustomerId }}">
                                    <button type="button"
                                            class="inkora-combo-clear {{ $selectedCustomer ? 'show' : '' }}"
                                            id="customerClearBtn"
                                            title="Hapus pilihan">
                                        <i class="bi bi-x-lg"></i>
                                    </button>

                                    <div class="inkora-combo-list" id="customerComboList">
                                        @foreach ($customers as $customer)
                                            <div class="inkora-combo-item {{ (string) $selectedCustomerId === (string) $customer->id ? 'selected' : '' }}"
                                                 data-id="{{ $customer->id }}"
                                                 data-name="{{ $customer->customer_name }}"
                                                 data-phone="{{ $customer->phone ?? '' }}">
                                                <span>{{ $customer->customer_name }}</span>
                                                @if (!empty($customer->phone))
                                                    <small class="text-muted">{{ $customer->phone }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                        <div class="inkora-combo-empty d-none" id="customerComboEmpty">
                                            Pelanggan tidak ditemukan.
                                        </div>
                                    </div>
                                </div>
                                @error('customer_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tanggal Pesanan <span class="text-danger">*</span></label>
                                <input type="date"
                                       name="order_date"
                                       value="{{ old('order_date', $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date)->toDateString() : now()->toDateString()) }}"
                                       class="form-control form-control-sm rounded-3 @error('order_date') is-invalid @enderror"
                                       required>
                                @error('order_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Status Pesanan <span class="text-danger">*</span></label>
                                <div class="inkora-select-wrap">
                                    <i class="bi bi-flag select-lead-icon"></i>
                                    <select name="order_status"
                                            class="form-select form-select-sm inkora-select @error('order_status') is-invalid @enderror"
                                            required>
                                        @foreach ($statuses as $value => $label)
                                            <option value="{{ $value }}" @selected(old('order_status', $order->order_status) === $value)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('order_status')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">Item Pesanan <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-light border rounded-3 py-0 px-2" id="addItemBtn">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Baris
                                </button>
                            </div>

                            <div id="orderItemsContainer" class="d-flex flex-column gap-2">
                                @php
                                    $existingItems = old('items');
                                    if (!$existingItems) {
                                        $existingItems = $order->items->map(function ($it) {
                                            return [
                                                'item_name' => $it->product_name ?? $it->item_name ?? '',
                                                'quantity' => (int) ($it->quantity ?? 1),
                                                'unit_price' => (float) ($it->unit_price ?? 0),
                                            ];
                                        })->toArray();
                                    }
                                    if (empty($existingItems)) {
                                        $existingItems = [['item_name' => '', 'quantity' => 1, 'unit_price' => 0]];
                                    }
                                @endphp
                                @foreach ($existingItems as $idx => $item)
                                    <div class="p-2 bg-light border rounded-3 order-item-row">
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-5">
                                                <label class="form-label small text-muted mb-1">Produk / Jasa Cetak</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text"
                                                           name="items[{{ $idx }}][item_name]"
                                                           value="{{ $item['item_name'] ?? '' }}"
                                                           class="form-control form-control-sm rounded-start-3 item-name-input"
                                                           placeholder="Pilih dari tabel barang..."
                                                           readonly
                                                           required>
                                                    <button type="button"
                                                            class="btn btn-dark btn-sm rounded-end-3 open-product-modal-btn"
                                                            title="Pilih dari Tabel Barang">
                                                        <i class="bi bi-grid me-1"></i> Pilih
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-4 col-md-2">
                                                <label class="form-label small text-muted mb-1">Jumlah</label>
                                                <input type="number"
                                                       name="items[{{ $idx }}][quantity]"
                                                       value="{{ (int) ($item['quantity'] ?? 1) }}"
                                                       min="1"
                                                       class="form-control form-control-sm rounded-3 item-qty"
                                                       required>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label small text-muted mb-1">Harga Satuan (Rp)</label>
                                                <input type="number"
                                                       step="0.01"
                                                       name="items[{{ $idx }}][unit_price]"
                                                       value="{{ $item['unit_price'] ?? 0 }}"
                                                       min="0"
                                                       class="form-control form-control-sm rounded-3 item-price"
                                                       readonly
                                                       required>
                                            </div>
                                            <div class="col-2 col-md-2 text-end">
                                                <div class="small text-muted mb-1 d-none d-md-block">Subtotal</div>
                                                <div class="d-flex align-items-center justify-content-end gap-1">
                                                    <span class="fw-semibold small item-subtotal d-none d-md-inline">Rp 0</span>
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2 remove-item-btn"
                                                            title="Hapus item">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-end align-items-center gap-2 mt-2 pt-2 border-top">
                                <span class="text-muted small">Estimasi Total:</span>
                                <span class="fw-bold" id="grandTotalDisplay">Rp 0</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="notes"
                                      rows="2"
                                      class="form-control form-control-sm rounded-3 @error('notes') is-invalid @enderror"
                                      placeholder="Catatan tambahan pesanan atau spesifikasi cetak (opsional)">{{ old('notes', $order->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-light border rounded-3">Batal</a>
                            <button type="submit" class="btn btn-sm btn-lime px-3">
                                <i class="bi bi-check-lg me-1"></i> Update Pesanan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pop-Up Tabel Barang -->
    <div class="modal fade" id="productPickerModal" tabindex="-1" aria-labelledby="productPickerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header py-2 px-3">
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="productPickerModalLabel">Pilih Produk / Jasa Cetak</h6>
                        <small class="text-muted">Cari dan klik tombol Pilih untuk memasukkan ke pesanan</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-light border-end-0 rounded-start-3">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text"
                               id="modalProductSearch"
                               class="form-control border-start-0 rounded-end-3"
                               placeholder="Cari nama produk, kategori, atau satuan..."
                               autocomplete="off">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" id="modalProductTable">
                            <thead>
                                <tr>
                                    <th>Nama Produk / Jasa</th>
                                    <th>Satuan / Kategori</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($products as $product)
                                    @php
                                        $prodName = $product->product_name ?? $product->name ?? $product->service_name ?? '-';
                                        $prodPrice = (float) ($product->price ?? $product->unit_price ?? $product->selling_price ?? $product->base_price ?? 0);
                                        $prodMeta = $product->unit ?? $product->category ?? '-';
                                    @endphp
                                    <tr class="product-modal-row"
                                        data-search="{{ strtolower($prodName . ' ' . $prodMeta) }}">
                                        <td class="fw-medium">{{ $prodName }}</td>
                                        <td class="text-muted">{{ $prodMeta }}</td>
                                        <td class="text-end fw-semibold">Rp {{ number_format($prodPrice, 0, ',', '.') }}</td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-lime py-0 px-2 select-product-btn"
                                                    data-name="{{ $prodName }}"
                                                    data-price="{{ $prodPrice }}">
                                                <i class="bi bi-check-lg me-1"></i> Pilih
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">
                                            Belum ada data produk & jasa. Tambahkan terlebih dahulu di menu Produk & Jasa.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr id="modalProductEmptyRow" class="d-none">
                                    <td colspan="4" class="text-center text-muted py-3">
                                        Barang tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // 1. Searchable Autocomplete Pelanggan
                const comboWrap = document.getElementById('customerCombo');
                const searchInput = document.getElementById('customerSearchInput');
                const idInput = document.getElementById('customerIdInput');
                const clearBtn = document.getElementById('customerClearBtn');
                const listEl = document.getElementById('customerComboList');
                const emptyEl = document.getElementById('customerComboEmpty');
                const comboItems = Array.from(listEl.querySelectorAll('.inkora-combo-item'));

                const filterCustomers = () => {
                    const keyword = searchInput.value.trim().toLowerCase();
                    let visibleCount = 0;

                    comboItems.forEach((item) => {
                        const name = (item.dataset.name || '').toLowerCase();
                        const phone = (item.dataset.phone || '').toLowerCase();
                        const match = keyword === '' || name.includes(keyword) || phone.includes(keyword);
                        item.classList.toggle('d-none', !match);
                        if (match) visibleCount++;
                    });

                    emptyEl.classList.toggle('d-none', visibleCount > 0);
                };

                searchInput.addEventListener('focus', () => {
                    filterCustomers();
                    listEl.classList.add('show');
                });

                searchInput.addEventListener('input', () => {
                    idInput.value = '';
                    clearBtn.classList.toggle('show', searchInput.value.length > 0);
                    comboItems.forEach((el) => el.classList.remove('selected'));
                    filterCustomers();
                    listEl.classList.add('show');
                });

                comboItems.forEach((item) => {
                    item.addEventListener('click', () => {
                        idInput.value = item.dataset.id;
                        searchInput.value = item.dataset.name;
                        clearBtn.classList.add('show');
                        comboItems.forEach((el) => el.classList.remove('selected'));
                        item.classList.add('selected');
                        listEl.classList.remove('show');
                    });
                });

                clearBtn.addEventListener('click', () => {
                    idInput.value = '';
                    searchInput.value = '';
                    clearBtn.classList.remove('show');
                    comboItems.forEach((el) => el.classList.remove('selected'));
                    filterCustomers();
                    searchInput.focus();
                });

                document.addEventListener('click', (e) => {
                    if (!comboWrap.contains(e.target)) {
                        listEl.classList.remove('show');
                    }
                });

                document.getElementById('editOrderForm').addEventListener('submit', (e) => {
                    if (!idInput.value) {
                        e.preventDefault();
                        searchInput.focus();
                        listEl.classList.add('show');
                    }
                });

                // 2. Pop-Up Modal Tabel Barang & Hitung Total Otomatis
                const container = document.getElementById('orderItemsContainer');
                const addItemBtn = document.getElementById('addItemBtn');
                const grandTotalDisplay = document.getElementById('grandTotalDisplay');
                const modalEl = document.getElementById('productPickerModal');
                const productModal = new bootstrap.Modal(modalEl);
                const modalSearch = document.getElementById('modalProductSearch');
                const modalRows = Array.from(document.querySelectorAll('.product-modal-row'));
                const modalEmptyRow = document.getElementById('modalProductEmptyRow');
                let activeRow = null;
                let nextIndex = container.querySelectorAll('.order-item-row').length;

                const formatRupiah = (value) => 'Rp ' + Math.round(value).toLocaleString('id-ID');

                const recalculate = () => {
                    let grandTotal = 0;
                    const rows = container.querySelectorAll('.order-item-row');
                    rows.forEach((row) => {
                        const qty = parseFloat(row.querySelector('.item-qty')?.value || 0);
                        const price = parseFloat(row.querySelector('.item-price')?.value || 0);
                        const subtotal = Math.max(0, qty) * Math.max(0, price);
                        grandTotal += subtotal;
                        const subEl = row.querySelector('.item-subtotal');
                        if (subEl) subEl.textContent = formatRupiah(subtotal);

                        const removeBtn = row.querySelector('.remove-item-btn');
                        if (removeBtn) removeBtn.disabled = rows.length <= 1;
                    });
                    grandTotalDisplay.textContent = formatRupiah(grandTotal);
                };

                container.addEventListener('click', (e) => {
                    const openBtn = e.target.closest('.open-product-modal-btn') || e.target.closest('.item-name-input');
                    if (openBtn) {
                        activeRow = openBtn.closest('.order-item-row');
                        modalSearch.value = '';
                        modalRows.forEach((r) => r.classList.remove('d-none'));
                        if (modalEmptyRow) modalEmptyRow.classList.add('d-none');
                        productModal.show();
                        return;
                    }

                    const removeBtn = e.target.closest('.remove-item-btn');
                    if (removeBtn && container.querySelectorAll('.order-item-row').length > 1) {
                        removeBtn.closest('.order-item-row').remove();
                        recalculate();
                    }
                });

                modalEl.addEventListener('shown.bs.modal', () => {
                    modalSearch.focus();
                });

                modalSearch.addEventListener('input', () => {
                    const keyword = modalSearch.value.trim().toLowerCase();
                    let visible = 0;
                    modalRows.forEach((row) => {
                        const text = row.dataset.search || '';
                        const match = keyword === '' || text.includes(keyword);
                        row.classList.toggle('d-none', !match);
                        if (match) visible++;
                    });
                    if (modalEmptyRow) {
                        modalEmptyRow.classList.toggle('d-none', visible > 0 || modalRows.length === 0);
                    }
                });

                document.getElementById('modalProductTable').addEventListener('click', (e) => {
                    const btn = e.target.closest('.select-product-btn');
                    if (!btn || !activeRow) return;

                    activeRow.querySelector('.item-name-input').value = btn.dataset.name;
                    activeRow.querySelector('.item-price').value = btn.dataset.price;
                    productModal.hide();
                    recalculate();
                });

                addItemBtn.addEventListener('click', () => {
                    const idx = nextIndex++;
                    const row = document.createElement('div');
                    row.className = 'p-2 bg-light border rounded-3 order-item-row';
                    row.innerHTML = `
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small text-muted mb-1">Produk / Jasa Cetak</label>
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           name="items[${idx}][item_name]"
                                           class="form-control form-control-sm rounded-start-3 item-name-input"
                                           placeholder="Pilih dari tabel barang..."
                                           readonly
                                           required>
                                    <button type="button"
                                            class="btn btn-dark btn-sm rounded-end-3 open-product-modal-btn"
                                            title="Pilih dari Tabel Barang">
                                        <i class="bi bi-grid me-1"></i> Pilih
                                    </button>
                                </div>
                            </div>
                            <div class="col-4 col-md-2">
                                <label class="form-label small text-muted mb-1">Jumlah</label>
                                <input type="number" name="items[${idx}][quantity]" value="1" min="1"
                                       class="form-control form-control-sm rounded-3 item-qty" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small text-muted mb-1">Harga Satuan (Rp)</label>
                                <input type="number" step="0.01" name="items[${idx}][unit_price]" value="0" min="0"
                                       class="form-control form-control-sm rounded-3 item-price" readonly required>
                            </div>
                            <div class="col-2 col-md-2 text-end">
                                <div class="small text-muted mb-1 d-none d-md-block">Subtotal</div>
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    <span class="fw-semibold small item-subtotal d-none d-md-inline">Rp 0</span>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2 remove-item-btn" title="Hapus item">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(row);
                    recalculate();
                });

                container.addEventListener('input', (e) => {
                    if (e.target.classList.contains('item-qty')) {
                        recalculate();
                    }
                });

                recalculate();
            });
        </script>
    @endpush
@endsection