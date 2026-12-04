<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $reportType->label() }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1f2937;
            font-size: 10px;
            line-height: 1.45;
            margin: 0;
        }
        header {
            border-bottom: 3px solid #1d4ed8;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .brand {
            color: #1d4ed8;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        h1 {
            font-size: 16px;
            margin: 10px 0 4px;
            color: #111827;
        }
        h2 {
            font-size: 12px;
            margin: 0 0 10px;
            color: #1d4ed8;
            border-bottom: 1px solid #dbeafe;
            padding-bottom: 5px;
        }
        .meta {
            color: #6b7280;
            font-size: 9px;
        }
        section { margin-bottom: 22px; }
        .page-break { page-break-before: always; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #eff6ff;
            color: #1e3a8a;
            font-size: 9px;
            text-transform: uppercase;
        }
        .kpi td {
            width: 25%;
            background: #f9fafb;
        }
        .kpi-label {
            display: block;
            color: #6b7280;
            font-size: 8px;
            text-transform: uppercase;
        }
        .kpi-value {
            display: block;
            font-size: 17px;
            font-weight: bold;
            color: #111827;
        }
        .number { text-align: right; }
        .muted { color: #6b7280; }
        footer {
            border-top: 1px solid #e5e7eb;
            margin-top: 20px;
            padding-top: 8px;
            color: #6b7280;
            font-size: 8px;
        }
    </style>
</head>
<body>
    <header>
        <div class="brand">TUKIO</div>
        <h1>{{ $reportType->label() }}</h1>
        <div class="meta">
            Generated {{ $statistics['generated_at'] }} by {{ $generatedBy }} &middot; {{ $reportType->description() }}
        </div>
    </header>

    @php($printed = false)

    @if (in_array('overview', $sections, true))
        @php($overview = $statistics['overview'])
        <section class="{{ $printed ? 'page-break' : '' }}">
            @php($printed = true)
            <h2>Programme Overview</h2>

            <table class="kpi">
                <tr>
                    <td><span class="kpi-label">Beneficiaries</span><span class="kpi-value">{{ $overview['girls']['total'] }}</span></td>
                    <td><span class="kpi-label">Active</span><span class="kpi-value">{{ $overview['girls']['active'] }}</span></td>
                    <td><span class="kpi-label">Assigned</span><span class="kpi-value">{{ $overview['girls']['assigned'] }}</span></td>
                    <td><span class="kpi-label">Consent coverage</span><span class="kpi-value">{{ $overview['consent']['coverage_percentage'] }}%</span></td>
                </tr>
            </table>

            <table>
                <tr><th>Indicator</th><th class="number">Count</th><th>Indicator</th><th class="number">Count</th></tr>
                <tr>
                    <td>Inactive beneficiaries</td><td class="number">{{ $overview['girls']['inactive'] }}</td>
                    <td>Unassigned beneficiaries</td><td class="number">{{ $overview['girls']['unassigned'] }}</td>
                </tr>
                <tr>
                    <td>Active assignments</td><td class="number">{{ $overview['girls']['active_assigned'] }}</td>
                    <td>Registered in last 30 days</td><td class="number">{{ $overview['girls']['recent_registrations'] }}</td>
                </tr>
                <tr>
                    <td>Community champions</td><td class="number">{{ $overview['champions']['total'] }}</td>
                    <td>Assignments in last 30 days</td><td class="number">{{ $overview['champions']['recent_assignments'] }}</td>
                </tr>
                <tr>
                    <td>Schools / partner schools</td><td class="number">{{ $overview['schools']['total'] }} / {{ $overview['schools']['partner'] }}</td>
                    <td>Recorded locations</td><td class="number">{{ $overview['locations']['total'] }}</td>
                </tr>
                <tr>
                    <td>Consent forms</td><td class="number">{{ $overview['consent']['total'] }}</td>
                    <td>Uploads in last 30 days</td><td class="number">{{ $overview['consent']['recent_uploads'] }}</td>
                </tr>
                <tr>
                    <td>Beneficiaries with consent</td><td class="number">{{ $overview['consent']['girls_with_consent'] }}</td>
                    <td>Beneficiaries without consent</td><td class="number">{{ $overview['consent']['girls_without_consent'] }}</td>
                </tr>
            </table>
        </section>
    @endif

    @if (in_array('beneficiaries', $sections, true))
        @php($beneficiaries = $statistics['beneficiaries'])
        <section class="{{ $printed ? 'page-break' : '' }}">
            @php($printed = true)
            <h2>Beneficiary Distribution</h2>

            <h3 style="font-size: 10px; margin: 10px 0 5px;">Top locations</h3>
            <table>
                <tr><th>Location</th><th>Sub-county</th><th class="number">Beneficiaries</th></tr>
                @forelse ($beneficiaries['by_location'] as $location)
                    <tr>
                        <td>{{ $location['name'] }}</td>
                        <td>{{ $location['sub_county'] }}</td>
                        <td class="number">{{ $location['girls_count'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No beneficiaries have a recorded location.</td></tr>
                @endforelse
            </table>

            <h3 style="font-size: 10px; margin: 10px 0 5px;">Top schools</h3>
            <table>
                <tr><th>School</th><th>Partner</th><th class="number">Beneficiaries</th></tr>
                @forelse ($beneficiaries['by_school'] as $school)
                    <tr>
                        <td>{{ $school['name'] }}</td>
                        <td>{{ $school['is_partner'] ? 'Yes' : 'No' }}</td>
                        <td class="number">{{ $school['girls_count'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No beneficiaries have a recorded school.</td></tr>
                @endforelse
            </table>
        </section>
    @endif

    @if (in_array('champions', $sections, true))
        @php($champions = $statistics['champions'])
        <section class="{{ $printed ? 'page-break' : '' }}">
            @php($printed = true)
            <h2>Community Champion Workload</h2>
            <p class="muted">Unassigned beneficiaries: {{ $champions['unassigned_girls'] }}</p>

            <table>
                <tr>
                    <th>Champion</th>
                    <th class="number">Assigned beneficiaries</th>
                    <th class="number">Active assignments</th>
                </tr>
                @forelse ($champions['workload'] as $champion)
                    <tr>
                        <td>{{ $champion['name'] }}</td>
                        <td class="number">{{ $champion['assigned_girls_count'] }}</td>
                        <td class="number">{{ $champion['active_assigned_girls_count'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No community champions have been registered.</td></tr>
                @endforelse
            </table>
        </section>
    @endif

    @if (in_array('consent', $sections, true))
        @php($consent = $statistics['consent'])
        <section class="{{ $printed ? 'page-break' : '' }}">
            @php($printed = true)
            <h2>Consent Compliance</h2>
            <p class="muted">Coverage: {{ $consent['coverage_percentage'] }}% of beneficiaries have at least one consent form.</p>

            <table>
                <tr><th>Status</th><th class="number">Forms</th><th class="number">Share</th></tr>
                @foreach ($consent['by_status'] as $status)
                    <tr>
                        <td>{{ $status['label'] }}</td>
                        <td class="number">{{ $status['count'] }}</td>
                        <td class="number">{{ $status['percentage'] }}%</td>
                    </tr>
                @endforeach
            </table>

            <table class="kpi">
                <tr>
                    <td><span class="kpi-label">Beneficiaries without consent</span><span class="kpi-value">{{ $consent['girls_without_consent'] }}</span></td>
                </tr>
            </table>
        </section>
    @endif

    <footer>
        Tukio REST API &middot; Confidential programme statistics &middot; {{ $reportType->label() }}
    </footer>
</body>
</html>
