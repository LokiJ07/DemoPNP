<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get statistics for dashboard
$stats = [
    'foot_patrol' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 1 AND status = 'approved'")->fetchColumn(),
    'mobile_patrol' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 2 AND status = 'approved'")->fetchColumn(),
    'motorcycle_patrol' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 3 AND status = 'approved'")->fetchColumn(),
    'checkpoint' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 4 AND status = 'approved'")->fetchColumn(),
    'oplan_sita' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 5 AND status = 'approved'")->fetchColumn(),
    'oplan_bakal' => $pdo->query("SELECT COUNT(*) FROM reports WHERE activity_id = 6 AND status = 'approved'")->fetchColumn(),
    'total_personnel' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'personnel'")->fetchColumn(),
    'pending_reports' => $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn()
];

// Get recent reports
$recent_reports = $pdo->query("
    SELECT r.*, u.name as personnel_name, a.activity_name 
    FROM reports r 
    JOIN users u ON r.user_id = u.id 
    JOIN activities a ON r.activity_id = a.id 
    ORDER BY r.created_at DESC 
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PNP Activity Monitoring</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>PNP Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="active"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="view_reports.php"><i class="fas fa-flag"></i> Checkpoint</a>
                <a href="view_reports.php?type=patrol"><i class="fas fa-person-walking"></i> Patrol</a>
                <a href="view_reports.php?type=oplan_bakal"><i class="fas fa-gun"></i> Oplan Bakal / Sita</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../logout.php"><i class="fas fa-sign-out"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Dashboard Overview</h1>
                <p>Welcome back, <?php echo $_SESSION['name']; ?>. System monitoring panel.</p>
            </header>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon patrol">
                        <i class="fas fa-person-walking"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Patrol Summary</h3>
                        <div class="patrol-breakdown">
                            <span>Foot: <?php echo $stats['foot_patrol']; ?></span>
                            <span>Mobile: <?php echo $stats['mobile_patrol']; ?></span>
                            <span>Motor: <?php echo $stats['motorcycle_patrol']; ?></span>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon checkpoint">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Checkpoint</h3>
                        <p><?php echo $stats['checkpoint']; ?> operations</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon oplan">
                        <i class="fas fa-gun"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Oplan Operations</h3>
                        <div class="oplan-breakdown">
                            <span>Bakal: <?php echo $stats['oplan_bakal']; ?></span>
                            <span>Sita: <?php echo $stats['oplan_sita']; ?></span>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon personnel">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Personnel</h3>
                        <p><?php echo $stats['total_personnel']; ?> active</p>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-container">
                    <canvas id="activityChart"></canvas>
                </div>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <!-- Recent Reports Table -->
            <div class="recent-reports">
                <h2>Recent Reports</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Personnel</th>
                            <th>Activity</th>
                            <th>Operations</th>
                            <th>Personnel Deployed</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_reports as $report): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($report['personnel_name']); ?></td>
                            <td><?php echo htmlspecialchars($report['activity_name']); ?></td>
                            <td><?php echo $report['operations_conducted']; ?></td>
                            <td><?php echo $report['personnel_deployed']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($report['report_date'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $report['status']; ?>">
                                    <?php echo ucfirst($report['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="report_details.php?id=<?php echo $report['id']; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Activity Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: ['Foot Patrol', 'Mobile Patrol', 'Motor Patrol', 'Checkpoint', 'Oplan Bakal', 'Oplan Sita'],
                datasets: [{
                    label: 'Number of Operations',
                    data: [
                        <?php echo $stats['foot_patrol']; ?>,
                        <?php echo $stats['mobile_patrol']; ?>,
                        <?php echo $stats['motorcycle_patrol']; ?>,
                        <?php echo $stats['checkpoint']; ?>,
                        <?php echo $stats['oplan_bakal']; ?>,
                        <?php echo $stats['oplan_sita']; ?>
                    ],
                    backgroundColor: '#2f6ea5',
                    borderColor: '#0f3d5c',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Activity Distribution'
                    }
                }
            }
        });

        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Declined'],
                datasets: [{
                    data: [
                        <?php echo $stats['pending_reports']; ?>,
                        <?php echo $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'approved'")->fetchColumn(); ?>,
                        <?php echo $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'declined'")->fetchColumn(); ?>
                    ],
                    backgroundColor: ['#ffc107', '#28a745', '#dc3545'],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Report Status Distribution'
                    }
                }
            }
        });
    </script>
</body>
</html>