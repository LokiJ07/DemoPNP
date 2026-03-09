<?php
require_once 'config/database.php';

// If logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/admin_dashboard.php");
    } else {
        header("Location: personnel/add_report.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PNP Activity Monitoring and Reporting System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="landing-page">
    <div class="landing-container">
        <div class="landing-content">
            <div class="landing-logo-section">
                <img src="images/pnp-logo.png" alt="PNP Logo" class="landing-logo">
                <h1>Philippine National Police</h1>
                <h2>Activity Monitoring and Reporting System</h2>
            </div>
            
            <div class="landing-buttons">
                <a href="login.php" class="btn-landing btn-login">Login to System</a>
                <a href="register.php" class="btn-landing btn-register">Create Account</a>
            </div>
            
            <div class="landing-footer">
                <p>© 2024 Philippine National Police. All rights reserved.</p>
            </div>
        </div>
    </div>

    <style>
    .landing-page {
        min-height: 100vh;
        background: linear-gradient(rgba(15, 61, 92, 0.8), rgba(15, 61, 92, 0.9)), 
                    url('images/police-station-bg.jpg') no-repeat center center fixed;
        background-size: cover;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Inter', sans-serif;
    }

    .landing-container {
        width: 100%;
        max-width: 800px;
        padding: 20px;
    }

    .landing-content {
        text-align: center;
        color: white;
    }

    .landing-logo-section {
        margin-bottom: 50px;
    }

    .landing-logo {
        width: 180px;
        height: auto;
        margin-bottom: 30px;
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
    }

    .landing-logo-section h1 {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 10px;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    }

    .landing-logo-section h2 {
        font-size: 24px;
        font-weight: 400;
        opacity: 0.9;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }

    .landing-buttons {
        display: flex;
        gap: 20px;
        justify-content: center;
        margin-bottom: 40px;
    }

    .btn-landing {
        padding: 15px 40px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        font-size: 18px;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .btn-login {
        background: #2f6ea5;
        color: white;
        border: 2px solid #2f6ea5;
    }

    .btn-login:hover {
        background: transparent;
        color: white;
        border-color: white;
    }

    .btn-register {
        background: transparent;
        color: white;
        border: 2px solid white;
    }

    .btn-register:hover {
        background: white;
        color: #0f3d5c;
    }

    .landing-footer {
        margin-top: 60px;
        font-size: 14px;
        opacity: 0.8;
    }

    @media (max-width: 768px) {
        .landing-logo-section h1 {
            font-size: 28px;
        }
        
        .landing-logo-section h2 {
            font-size: 18px;
        }
        
        .landing-buttons {
            flex-direction: column;
            gap: 15px;
        }
        
        .btn-landing {
            width: 100%;
            text-align: center;
        }
    }
    </style>
</body>
</html>