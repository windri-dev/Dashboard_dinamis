<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print - {{ $dynamicTable->name }}</title>
    <link rel="icon" href="{{ asset('assets/image/fav-icon/icon-logo.png') }}" type="image/png">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #666;
        }
        .info {
            margin-bottom: 20px;
            font-size: 11px;
            color: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 11px;
        }
        td {
            font-size: 10px;
        }
        .text-center {
            text-align: center;
        }
        .footer {
            margin-top: 30px;
            text-align: right;
            font-size: 10px;
            color: #666;
        }
        @media print {
            body {
                margin: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $dynamicTable->name }}</h1>
        @if($dynamicTable->description)
            <p>{{ $dynamicTable->description }}</p>
        @endif
    </div>

    <div class="info">
        <strong>Tanggal Print:</strong> {{ date('d/m/Y H:i:s') }}<br>
        <strong>Total Data:</strong> {{ $data->count() }} record(s)
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" width="5%">#</th>
                @foreach($dynamicTable->activeColumns as $column)
                    <th>{{ $column->name }}</th>
                @endforeach
                <th width="12%">Created At</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    @foreach($dynamicTable->activeColumns as $column)
                        <td>
                            @if($column->type == 'boolean')
                                {{ $row->{$column->column_name} ? 'Ya' : 'Tidak' }}
                            @elseif($column->type == 'date')
                                {{ $row->{$column->column_name} ? \Carbon\Carbon::parse($row->{$column->column_name})->format('d/m/Y') : '-' }}
                            @elseif($column->type == 'datetime')
                                {{ $row->{$column->column_name} ? \Carbon\Carbon::parse($row->{$column->column_name})->format('d/m/Y H:i') : '-' }}
                            @elseif($column->type == 'image')
                                @if($row->{$column->column_name})
                                    [Gambar: {{ basename($row->{$column->column_name}) }}]
                                @else
                                    -
                                @endif
                            @elseif($column->type == 'file')
                                @if($row->{$column->column_name})
                                    [File: {{ basename($row->{$column->column_name}) }}]
                                @else
                                    -
                                @endif
                            @else
                                {{ $row->{$column->column_name} ?? '-' }}
                            @endif
                        </td>
                    @endforeach
                    <td>
                        {{ isset($row->created_at) ? \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dynamicTable->activeColumns) + 2 }}" class="text-center">
                        Tidak ada data untuk ditampilkan
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div>Dashboard Dinamis - Generated on {{ date('d/m/Y H:i:s') }}</div>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>