<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.printable_timetable_title') }} — STIC Info</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Noto+Sans+Khmer:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Noto Sans Khmer', 'Inter', sans-serif;
            line-height: 1.7;
            color: #0f172a;
            background: #f8fafc;
            margin: 0;
            padding: 1.25rem;
        }
        .print-container {
            max-width: 1080px;
            margin: 0 auto;
            background: #ffffff;
            padding: 1.75rem;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
        }
        .print-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary { background: #1d4ed8; color: #ffffff; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }
        .doc-header {
            text-align: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #1e3a8a;
        }
        .doc-header h1 {
            font-size: 1.3rem;
            color: #1e3a8a;
            margin: 0 0 0.25rem 0;
        }
        .doc-header p {
            margin: 0.15rem 0;
            font-size: 0.9rem;
            color: #475569;
        }
        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 0.6rem 0.75rem;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: 600;
        }
        tr:nth-child(even) td {
            background: #f8fafc;
        }
        .day-row td {
            background: #eff6ff !important;
            color: #1e3a8a;
            font-weight: 700;
        }
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #64748b;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .print-container { box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .day-row td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="print-container">
        <div class="print-toolbar no-print">
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                ← {{ __('messages.back_to_dashboard') }}
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                {{ __('messages.print_schedule') }}
            </button>
        </div>

        <header class="doc-header">
            <h1>{{ __('messages.institute_name') }}</h1>
            <p><strong>{{ __('messages.printable_timetable_title') }}</strong> — {{ $subtitle }}</p>
            @if (isset($selectedTerm) && $selectedTerm)
                <p><strong>{{ __('messages.academic_term') }}:</strong> {{ $selectedTerm->display_name }}</p>
            @endif
            <p>{{ __('messages.printed_at') }}: {{ now()->timezone('Asia/Phnom_Penh')->format('d/m/Y H:i') }}</p>
        </header>

        @if ($totalSchedules === 0)
            <div class="empty-state">
                {{ __('messages.empty_data') }}
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('messages.time') }}</th>
                            <th>{{ __('messages.shift') }}</th>
                            <th>{{ __('messages.subject') }}</th>
                            <th>{{ __('messages.classes') }}</th>
                            <th>{{ __('messages.teachers') }}</th>
                            <th>{{ __('messages.rooms') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($days as $day)
                            @php $items = $schedulesByDay[$day] ?? collect(); @endphp
                            @if ($items->isNotEmpty())
                                <tr class="day-row">
                                    <td colspan="6">{{ __('messages.' . $day) }} ({{ $items->count() }})</td>
                                </tr>
                                @foreach ($items as $sch)
                                    <tr>
                                        <td>
                                            @if ($sch->start_time && $sch->end_time)
                                                {{ substr($sch->start_time, 0, 5) }} - {{ substr($sch->end_time, 0, 5) }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ ucfirst($sch->shift) }}</td>
                                        <td><strong>{{ $sch->subject }}</strong></td>
                                        <td>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name ?? '-' }}</td>
                                        <td>{{ $sch->teacher->name ?? '-' }}</td>
                                        <td>{{ $sch->display_room }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</body>
</html>
