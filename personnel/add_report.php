<?php
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'personnel') {
    redirect('../login.php');
}

// Get activities for dropdown
$activities = $pdo->query("SELECT * FROM activities")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_id = $_POST['activity_id'];
    $operations_conducted = $_POST['operations_conducted'];
    $personnel_deployed = $_POST['personnel_deployed'];
    $accomplishment_details = $_POST['accomplishment_details'];
    $location = $_POST['location'] ?? '';
    $vehicles_checked = $_POST['vehicles_checked'] ?? 0;
    $report_date = $_POST['report_date'];
    $report_time = $_POST['report_time'];
    
    // Handle file upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/images/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $filename;
        
        // Check file size (max 5MB)
        if ($_FILES['image']['size'] <= 5 * 1024 * 1024) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image_path = 'uploads/images/' . $filename;
            }
        }
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO reports (user_id, activity_id, operations_conducted, personnel_deployed, 
                            accomplishment_details, location, vehicles_checked, report_date, report_time, image) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$_SESSION['user_id'], $activity_id, $operations_conducted, 
                       $personnel_deployed, $accomplishment_details, $location, 
                       $vehicles_checked, $report_date, $report_time, $image_path])) {
        $success = "Report submitted successfully!";
    } else {
        $error = "Error submitting report.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Report - PNP Activity Monitoring</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar for personnel -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>PNP Personnel</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="add_report.php" class="active"><i class="fas fa-plus-circle"></i> Add Report</a>
                <a href="my_reports.php"><i class="fas fa-list"></i> My Reports</a>
                <a href="../logout.php"><i class="fas fa-sign-out"></i> Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="dashboard-header">
                <h1>Submit Accomplishment Report</h1>
                <p>Fill in the details of your daily accomplishment.</p>
            </header>

            <div class="report-form-container">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" class="report-form">
                    <div class="form-group">
                        <label for="activity_id">Activity Type</label>
                        <select id="activity_id" name="activity_id" required onchange="toggleFields()">
                            <option value="">Select Activity</option>
                            <?php foreach ($activities as $activity): ?>
                                <option value="<?php echo $activity['id']; ?>">
                                    <?php echo $activity['activity_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="operations_conducted">Number of Operations Conducted</label>
                            <input type="number" id="operations_conducted" name="operations_conducted" required min="1">
                        </div>

                        <div class="form-group">
                            <label for="personnel_deployed">Number of Personnel Deployed</label>
                            <input type="number" id="personnel_deployed" name="personnel_deployed" required min="1">
                        </div>
                    </div>

                    <div class="form-group" id="location_field" style="display: none;">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location">
                    </div>

                    <div class="form-group" id="vehicles_field" style="display: none;">
                        <label for="vehicles_checked">Vehicles Inspected/Checked</label>
                        <input type="number" id="vehicles_checked" name="vehicles_checked" min="0">
                    </div>

                    <div class="form-group">
                        <label for="accomplishment_details">Accomplishment Details</label>
                        <textarea id="accomplishment_details" name="accomplishment_details" rows="4" required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="report_date">Date</label>
                            <input type="date" id="report_date" name="report_date" required 
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="report_time">Time</label>
                            <input type="time" id="report_time" name="report_time" required 
                                   value="<?php echo date('H:i'); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="image">Photo Upload (Max 5MB)</label>
                        <input type="file" id="image" name="image" accept="image/*">
                    </div>

                    <button type="submit" class="btn-submit">Submit Report</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleFields() {
            const activityId = document.getElementById('activity_id').value;
            const locationField = document.getElementById('location_field');
            const vehiclesField = document.getElementById('vehicles_field');
            
            // Check if selected activity is Checkpoint (ID 4)
            if (activityId === '4') {
                locationField.style.display = 'block';
                vehiclesField.style.display = 'block';
            } else {
                locationField.style.display = 'none';
                vehiclesField.style.display = 'none';
            }
        }
    </script>
</body>
</html>