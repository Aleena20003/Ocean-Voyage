<?php
// Secure Logout Script
session_start();

// Unset all session variables and destroy the session completely
$_SESSION = array();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out | Ocean Voyage</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(rgba(0, 15, 36, 0.8), rgba(0, 15, 36, 0.95)), 
                        url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .logout-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            animation: fadeOutUp 2s ease forwards;
        }

        .spinner-border {
            width: 4rem;
            height: 4rem;
            border-width: 0.3em;
            color: #00d2ff;
        }

        @keyframes fadeOutUp {
            0% { opacity: 0; transform: translateY(20px); }
            20% { opacity: 1; transform: translateY(0); }
            80% { opacity: 1; transform: translateY(0); }
            100% { opacity: 0; transform: translateY(-20px); }
        }
    </style>
</head>
<body>

    <div class="logout-card shadow-lg">
        <div class="spinner-border mb-4" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h2 class="fw-bold tracking-wide text-uppercase">Securely Logging Out</h2>
        <p class="text-white-50 mb-0 fs-5">Thank you for using Ocean Voyage.</p>
        <p class="text-white-50 mt-1"><small>Redirecting to homepage...</small></p>
    </div>

    <!-- JavaScript to automatically redirect after 1.5 seconds -->
    <script>
        setTimeout(function() {
            window.location.href = '../index.php';
        }, 1500); // 1500 milliseconds = 1.5 seconds
    </script>
    
</body>
</html>