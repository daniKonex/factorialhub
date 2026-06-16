<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FactorialHub - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header {
            background: #1a237e;
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 24px; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #1a237e;
        }
        .section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section h2 {
            font-size: 18px;
            margin-bottom: 15px;
            color: #1a237e;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        th {
            font-weight: 600;
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-running { background: #e3f2fd; color: #1565c0; }
        .status-failed { background: #ffebee; color: #c62828; }
        .status-pending { background: #fff3e0; color: #ef6c00; }
        .nav {
            background: white;
            border-bottom: 1px solid #e0e0e0;
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .nav-links {
            display: flex;
            gap: 30px;
            list-style: none;
        }
        .nav-links a {
            color: #666;
            text-decoration: none;
            font-weight: 500;
        }
        .nav-links a:hover, .nav-links a.active {
            color: #1a237e;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>FactorialHub Admin Dashboard</h1>
        </div>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Tenants</h3>
                <div class="value">{{ $stats['total_tenants'] }}</div>
            </div>
            <div class="stat-card">
                <h3>Active Tenants</h3>
                <div class="value">{{ $stats['active_tenants'] }}</div>
            </div>
            <div class="stat-card">
                <h3>Sync Jobs Today</h3>
                <div class="value">{{ $stats['sync_jobs_today'] }}</div>
            </div>
        </div>

        <div class="section">
            <h2>Recent Sync Jobs</h2>
            <table>
                <thead>
                    <tr>
                        <th>Job Type</th>
                        <th>Source</th>
                        <th>Target</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stats['recent_sync_jobs'] as $job)
                    <tr>
                        <td>{{ $job->job_type }}</td>
                        <td>{{ $job->source_provider }}</td>
                        <td>{{ $job->target_provider }}</td>
                        <td>
                            <span class="status-badge status-{{ $job->status }}">
                                {{ $job->status }}
                            </span>
                        </td>
                        <td>{{ $job->processed_records }}/{{ $job->total_records }}</td>
                        <td>{{ $job->created_at->diffForHumans() }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #999;">No sync jobs found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
