<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$report_id = $_GET['id'] ?? 0;

// Get report details
$stmt = $pdo->prepare("
    SELECT r.*, u.name as personnel_name, u.rank, u.email, a.activity_name 
    FROM reports r 
    JOIN users u ON r.user_id = u.id 
    JOIN activities a ON r.activity_id = a.id 
    WHERE r.id = ?
");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    redirect('view_reports.php');
}

// Handle approve/decline actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve'])) {
        $stmt = $pdo->prepare("UPDATE reports SET status = 'approved', admin_comment = ? WHERE id = ?");
        $stmt->execute([$_POST['comment'], $report_id]);
        $success = "Report approved successfully!";
    } elseif (isset($_POST['decline'])) {
        $stmt = $pdo->prepare("UPDATE reports SET status = 'declined', admin_comment = ? WHERE id = ?");
        $stmt->execute([$_POST['comment'], $report_id]);
        $success = "Report declined successfully!";
    } elseif (isset($_POST['delete'])) {
        // Delete image file if exists
        if ($report['image'] && file_exists('../' . $report['image'])) {
            unlink('../' . $report['image']);
        }
        $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
        $stmt->execute([$report_id]);
        redirect('view_reports.php');
    }
    
    // Refresh report data
    $stmt->execute([$report_id]);
    $report = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Details - PNP Activity Monitoring</title>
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
                <a href="view_reports.php"><i class="fas fa-flag"></i> Reports</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../logout.php"><i class="fas fa-sign-out"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Report Details</h1>
                <p>View and manage report #<?php echo $report_id; ?></p>
            </header>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="report-details-container">
                <div class="details-section">
                    <h2>Personnel Information</h2>
                    <div class="details-grid">
                        <div class="detail-item">
                            <label>Name:</label>
                            <span><?php echo htmlspecialchars($report['personnel_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Rank:</label>
                            <span><?php echo htmlspecialchars($report['rank']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($report['email']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="details-section">
                    <h2>Activity Details</h2>
                    <div class="details-grid">
                        <div class="detail-item">
                            <label>Activity Type:</label>
                            <span><?php echo htmlspecialchars($report['activity_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Operations Conducted:</label>
                            <span><?php echo $report['operations_conducted']; ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Personnel Deployed:</label>
                            <span><?php echo $report['personnel_deployed']; ?></span>
                        </div>
                        <?php if ($report['location']): ?>
                        <div class="detail-item">
                            <label>Location:</label>
                            <span><?php echo htmlspecialchars($report['location']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($report['vehicles_checked'] > 0): ?>
                        <div class="detail-item">
                            <label>Vehicles Checked:</label>
                            <span><?php echo $report['vehicles_checked']; ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-item">
                            <label>Date:</label>
                            <span><?php echo date('F d, Y', strtotime($report['report_date'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Time:</label>
                            <span><?php echo date('h:i A', strtotime($report['report_time'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Status:</label>
                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                <?php echo ucfirst($report['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="details-section">
                    <h2>Accomplishment Details</h2>
                    <div class="accomplishment-text">
                        <?php echo nl2br(htmlspecialchars($report['accomplishment_details'])); ?>
                    </div>
                </div>

                <?php if ($report['image']): ?>
                <div class="details-section">
                    <h2>Photo Evidence</h2>
                    <div class="photo-container">
                        <img src="../<?php echo $report['image']; ?>" alt="Report Photo" class="report-photo">
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($report['admin_comment']): ?>
                <div class="details-section">
                    <h2>Admin Comment</h2>
                    <div class="admin-comment">
                        <?php echo nl2br(htmlspecialchars($report['admin_comment'])); ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($report['status'] === 'pending'): ?>
                <div class="action-buttons">
                    <form method="POST" action="" class="inline-form">
                        <div class="form-group">
                            <label for="comment">Add Comment (Optional):</label>
                            <textarea id="comment" name="comment" rows="3"></textarea>
                        </div>
                        <div class="button-group">
                            <button type="submit" name="approve" class="btn-approve">
                                <i class="fas fa-check"></i> Approve Report
                            </button>
                            <button type="submit" name="decline" class="btn-decline">
                                <i class="fas fa-times"></i> Decline Report
                            </button>
                            <button type="submit" name="delete" class="btn-delete" 
                                    onclick="return confirm('Are you sure you want to delete this report?')">
                                <i class="fas fa-trash"></i> Delete Report
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="action-buttons">
                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this report?')">
                        <button type="submit" name="delete" class="btn-delete">
                            <i class="fas fa-trash"></i> Delete Report
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <style>
    .report-details-container {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .details-section {
        margin-bottom: 30px;
        padding-bottom: 30px;
        border-bottom: 1px solid #e0e0e0;
    }

    .details-section:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .details-section h2 {
        color: #0f3d5c;
        font-size: 18px;
        margin-bottom: 20px;
    }

    .details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }

    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .detail-item label {
        font-size: 13px;
        color: #666;
        font-weight: 500;
    }

    .detail-item span {
        font-size: 16px;
        color: #333;
        font-weight: 500;
    }

    .accomplishment-text {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
        line-height: 1.6;
        color: #333;
    }

    .photo-container {
        max-width: 500px;
        margin: 0 auto;
    }

    .report-photo {
        width: 100%;
        height: auto;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .admin-comment {
        background: #e8f4fd;
        padding: 20px;
        border-radius: 10px;
        color: #0f3d5c;
        line-height: 1.6;
    }

    .action-buttons {
        margin-top: 30px;
    }

    .inline-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .button-group {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .btn-approve {
        padding: 12px 25px;
        background: #28a745;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-decline {
        padding: 12px 25px;
        background: #dc3545;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-delete {
        padding: 12px 25px;
        background: #6c757d;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-approve:hover {
        background: #218838;
    }

    .btn-decline:hover {
        background: #c82333;
    }

    .btn-delete:hover {
        background: #5a6268;
    }
    </style>
</body>
</html>