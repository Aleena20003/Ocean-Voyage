<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ocean Voyage | Luxury Cruise Management</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons (Crucial for all your dashboard icons to work!) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Animate.css for smooth page loading transitions -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    
    <style>
        body { 
            background-color: #f4f7f6; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 76px; /* Pushes content down so the fixed navbar doesn't cover it */
        }
        
        /* Premium Dark Navbar */
        .navbar-premium { 
            background-color: #0a192f; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .navbar-premium .navbar-brand { 
            color: #ffffff !important; 
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .navbar-premium .nav-link { 
            color: #ccd6f6 !important; 
            font-weight: 500;
            transition: all 0.2s ease;
            margin-left: 10px;
        }
        
        .navbar-premium .nav-link:hover { 
            color: #64ffda !important; 
            transform: translateY(-1px);
        }

        /* Styling for the mobile hamburger menu icon */
        .navbar-toggler {
            border-color: rgba(255,255,255,0.2);
        }
        .navbar-toggler-icon {
            filter: invert(1); /* Makes the hamburger icon white */
        }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-expand-lg navbar-premium fixed-top py-3">
        <div class="container-fluid px-4">
            
            <a class="navbar-brand text-uppercase" href="/ocean_voyage/index.php">
                <i class="bi bi-water text-info me-2"></i> Ocean Voyage
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    
                    <?php 
                    // Only show the Login/Portal buttons if NO ONE is logged in.
                    // If anyone is logged in, the navbar stays empty on the right side.
                    if(!isset($_SESSION['user_id']) && !isset($_SESSION['operator_id']) && !isset($_SESSION['admin_id'])): 
                    ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/ocean_voyage/user/login.php"><i class="bi bi-person-fill me-1"></i> Passenger Login</a>
                        </li>
                        <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                            <a class="btn btn-outline-info btn-sm px-4 py-2 rounded-pill fw-bold text-white" href="/ocean_voyage/ship/login.php">
                                <i class="bi bi-compass me-1"></i> Operator Portal
                            </a>
                        </li>
                    <?php endif; ?>
                    
                </ul>
            </div>
            
        </div>
    </nav>
    
    <!-- This starts the content wrapper for all your other pages -->
    <div class="container-fluid mt-2">