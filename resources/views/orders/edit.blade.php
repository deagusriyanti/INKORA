@extends('layouts.app')

@section('content')
<div>
    <h1>Edit Pesanan: {{ $order->order_number }}</h1>

    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('orders.update', $order) }}">
        @csrf
        @method('PUT')

        <div>
            <label>Pelanggan</label>
            <select name="customer_id" required>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $order->customer_id) == $customer->id)>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label>Tanggal Pesanan</label>
            <input type="date" name="order_date" value="{{ old('order_date', $order->order_date?->toDateString()) }}" required>
        </div>

        <div>
            <label>Status Pesanan</label>
            <select name="order_status">
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('order_status', $order->order_status) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <h3>Item Pesanan</h3>
        @foreach ($order->items as $index => $item)
            <div>
                <input type="text" name="items[{{ $index }}][item_name]" value="{{ old("items.$index.item_name", $item->item_name) }}" required>
                <input type="number" name="items[{{ $index }}][quantity]" value="{{ old("items.$index.quantity", $item->quantity) }}" min="1" required>
                <input type="number" step="0.01" name="items[{{ $index }}][unit_price]" value="{{ old("items.$index.unit_price", $item->unit_price) }}" min="0" required>
            </div>
        @endforeach

        <div>
            <label>Catatan</label>
            <textarea name="notes">{{ old('notes', $order->notes) }}</textarea>
        </div>

        <button type="submit">Update Pesanan</button>
        <a href="{{ route('orders.show', $order) }}">Batal</a>
    </form>
</div>
@endsection
