<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #20252b;
            font-size: 10px;
        }

        h1 {
            margin: 0 0 5px;
            font-size: 18px;
        }

        p {
            margin: 0 0 16px;
            color: #666;
        }

        .summary {
            width: 100%;
            margin-bottom: 16px;
        }

        .summary td {
            padding: 8px;
            border: 1px solid #ddd;
        }

        .summary strong {
            display: block;
            margin-top: 5px;
            font-size: 13px;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
        }

        .report th,
        .report td {
            padding: 7px;
            border: 1px solid #ddd;
            text-align: left;
        }

        .report th {
            background: #f1f3f5;
        }

        .amount {
            text-align: right !important;
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <h1>{{ $title }}</h1>
    <p>
        Rentang: {{ $filters['date_from'] ?: 'Semua tanggal' }} s.d. {{ $filters['date_to'] ?: 'Semua tanggal' }}
        &middot; Dicetak {{ $generatedAt->translatedFormat('d M Y H:i') }}
    </p>

    <table class="summary">
        <tr>
            @foreach ($summary as $item)
                <td>
                    {{ $item['label'] }}
                    <strong>
                        @if ($item['format'] === 'currency')
                            Rp {{ number_format($item['value'], 0, ',', '.') }}
                        @else
                            {{ number_format($item['value'], 0, ',', '.') }}
                        @endif
                    </strong>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="report">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor</th>
                <th>Pelanggan</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th class="amount">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['reference'] }}</td>
                    <td>{{ $row['party'] }}</td>
                    <td>{{ $row['status'] }}</td>
                    <td>{{ $row['detail'] }}</td>
                    <td class="amount">Rp {{ number_format($row['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada data untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
            <tfoot>
                <tr>
                    <th colspan="5" class="amount">Total nominal pada daftar</th>
                    <th class="amount">Rp {{ number_format($rows->sum('amount'), 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        @endif
    </table>
</body>

</html>
