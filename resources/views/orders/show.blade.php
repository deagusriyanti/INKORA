@extends('layouts.app')

@section('content')
<div>
    <h1>Detail Pesanan: {{ $order->order_number }}</h1>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <p><strong>Pelanggan:</strong> {{ $order->customer->name ?? '-' }}</p>
    <p><strong>Dibuat Oleh:</strong> {{ $order->creator->name ?? '-' }}</p>
    <p><strong>Tanggal Pesanan:</strong> {{ $order->order_date?->format('d/m/Y') ?? '-' }}</p>
    <p><strong>Status:</strong> {{ $order->status_label }}</p>
    <p><strong>Catatan:</strong> {{ $order->notes ?? '-' }}</p>

    <h3>Rincian Item</h3>
    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th>Item</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Subtotal Item</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p><strong>Total Pesanan:</strong> Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>

    <a href="{{ route('orders.edit', $order) }}">Edit Pesanan</a>
    <a href="{{ route('orders.index') }}">Kembali ke Daftar</a>
</div>
@endsection