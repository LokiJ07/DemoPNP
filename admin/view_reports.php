<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Filter and search
$where_clause = "1=1";
$params = [];

if (isset($_GET['status']) && $_GET['status'] !== '') {
    $where_clause .= " AND r.status = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['activity_id']) && $_GET['activity_id'] !== '') {
    $where_clause .= " AND r.activity_id = ?";
    $params[] = $_GET['activity_id'];
}

if (isset($_GET['search']) && $_GET['search'] !== '') {
    $where_clause .= " AND u.name LIKE ?";
    $params[] = "%" . $_GET['search'] . "%";
}

if (isset($_GET['date_from']) && $_GET['date_from'] !== '') {
    $where_clause .= " AND r.report_date >= ?";
    $params[] = $_GET['date_from'];
}

if (isset($_GET['date_to']) && $_GET['date_to'] !== '') {
    $where_clause .= " AND r.report_date <= ?";
    $params[] = $_GET['date_to'];
}

// Get reports with filters
$query = "
    SELECT r.*, u.name as personnel_name, u.rank, a.activity_name 
    FROM reports r 
    JOIN users u ON r.user_id = u.id 
    JOIN activities a ON r.activity_id = a.id 
    WHERE $where_clause 
    ORDER BY r.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Get activities for filter dropdown
$activities = $pdo->query("SELECT * FROM activities")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Reports - PNP Activity Monitoring</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>PNP Admin</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php"><i class="fas fa-dashboard"></i> Dashboard</a>
                <a href="view_reports.php" class="active"><i class="fas fa-flag"></i> Checkpoint</a>
                <a href="view_reports.php?type=patrol"><i class="fas fa-person-walking"></i> Patrol</a>
                <a href="view_reports.php?type=oplan_bakal"><i class="fas fa-gun"></i> Oplan Bakal / Sita</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../logout.php"><i class="fas fa-sign-out"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Reports Management</h1>
                <p>View and manage all submitted reports.</p>
            </header>

            <!-- Filters Section -->
            <div class="filters-section">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Search:</label>
                            <input type="text" name="search" placeholder="Personnel name" 
                                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>Status:</label>
                            <select name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo (isset($_GET['status']) && $_GET['status'] == 'approved') ? 'selected' : ''; ?>>Approved</option>
                                <option value="declined" <?php echo (isset($_GET['status']) && $_GET['status'] == 'declined') ? 'selected' : ''; ?>>Declined</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>Activity:</label>
                            <select name="activity_id">
                                <option value="">All Activities</option>
                                <?php foreach ($activities as $activity): ?>
                                    <option value="<?php echo $activity['id']; ?>" 
                                        <?php echo (isset($_GET['activity_id']) && $_GET['activity_id'] == $activity['id']) ? 'selected' : ''; ?>>
                                        <?php echo $activity['activity_name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>From Date:</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>To Date:</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>">
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">Apply Filters</button>
                            <a href="view_reports.php" class="btn-reset">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Export Buttons -->
            <div class="export-buttons">
                <button onclick="exportToExcel()" class="btn-export">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </button>
                <button onclick="exportToPDF()" class="btn-export">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </button>
            </div>

            <!-- Reports Table -->
            <div class="reports-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Personnel</th>
                            <th>Rank</th>
                            <th>Activity</th>
                            <th>Operations</th>
                            <th>Personnel Deployed</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reports) > 0): ?>
                            <?php foreach ($reports as $report): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($report['personnel_name']); ?></td>
                                <td><?php echo htmlspecialchars($report['rank']); ?></td>
                                <td><?php echo htmlspecialchars($report['activity_name']); ?></td>
                                <td><?php echo $report['operations_conducted']; ?></td>
                                <td><?php echo $report['personnel_deployed']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($report['report_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($report['report_time'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <?php echo ucfirst($report['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="report_details.php?id=<?php echo $report['id']; ?>" class="btn-view">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="no-data">No reports found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function exportToExcel() {
            // Get current filters
            const params = new URLSearchParams(window.location.search);
            params.append('export', 'excel');
            window.location.href = 'export_reports.php?' + params.toString();
        }
        
        function exportToPDF() {
            const params = new URLSearchParams(window.location.search);
            params.append('export', 'pdf');
            window.location.href = 'export_reports.php?' + params.toString();
        }
    </script>
</body>
</html>