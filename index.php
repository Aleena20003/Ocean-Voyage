<?php
// File: index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ocean Voyage | Premium Cruise Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root {
            --primary-blue: #0d6efd;
            --deep-blue: #021a40;
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --modal-dark-bg: rgba(15, 23, 42, 0.95);
            --text-dark: #1e293b;
        }
        
        body, html {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            overflow-x: hidden;
            color: var(--text-dark);
        }

        /* 3D Navbar */
        .navbar-3d {
            background: rgba(2, 26, 64, 0.85);
            backdrop-filter: blur(15px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-bottom: 1px solid var(--glass-border);
            transition: all 0.3s ease;
        }

        /* Responsive 3D Hero Section */
        .hero-section {
            position: relative;
            height: 100vh;
            min-height: 600px;
            background: linear-gradient(to bottom, rgba(2, 26, 64, 0.4), rgba(2, 26, 64, 0.9)), 
                        url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center/cover;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 1200px;
            overflow: hidden;
        }

        .hero-content {
            text-align: center;
            color: white;
            z-index: 2;
            transform-style: preserve-3d;
            animation: floatUp 1.5s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
            padding: 0 20px;
            /* Default transform for mobile */
            transform: translateZ(50px);
            transition: transform 0.1s ease-out;
        }

        .hero-title {
            /* Responsive font sizing: scales smoothly between 3rem and 6rem */
            font-size: clamp(3rem, 8vw, 6rem);
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 0 15px 30px rgba(0,0,0,0.6);
            margin-bottom: 20px;
            line-height: 1.1;
        }

        .hero-subtitle {
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            font-weight: 300;
            text-shadow: 0 5px 15px rgba(0,0,0,0.5);
            margin-bottom: 40px;
        }

        /* 3D Glowing Buttons */
        .btn-3d {
            background: linear-gradient(135deg, #0d6efd, #0043a8);
            border: none;
            color: white;
            padding: 15px 35px;
            border-radius: 50rem;
            font-weight: 700;
            font-size: clamp(1rem, 2vw, 1.1rem);
            text-transform: uppercase;
            box-shadow: 0 10px 20px rgba(13, 110, 253, 0.4), inset 0 -3px 0 rgba(0,0,0,0.2);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        .btn-3d:hover { 
            transform: translateY(-4px) scale(1.02); 
            color: white; 
            box-shadow: 0 20px 35px rgba(13, 110, 253, 0.6), inset 0 -3px 0 rgba(0,0,0,0.2); 
        }

        /* 3D Perspective Containers & Responsive Cards */
        .perspective-container { perspective: 1200px; padding: 80px 0; }
        
        .card-3d {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.5s ease;
            box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            border: 1px solid #eaeaea;
            height: 100%;
        }
        
        /* Disable heavy 3D hover on touch devices for better UX */
        @media (hover: hover) and (pointer: fine) {
            .card-3d:hover {
                transform: rotateY(-5deg) rotateX(5deg) translateZ(30px) translateY(-10px);
                box-shadow: -20px 30px 50px rgba(0,0,0,0.15);
            }
        }

        .card-3d-img { height: 240px; width: 100%; object-fit: cover; transform: translateZ(20px); }
        .card-3d-body { padding: 30px; transform: translateZ(30px); }

        /* Feature Boxes */
        .feature-box {
            padding: 30px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid #f1f5f9;
            transition: 0.3s;
            height: 100%;
            text-align: center;
        }
        .feature-box:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            border-color: #cbd5e1;
        }
        .feature-icon {
            width: 70px; height: 70px;
            border-radius: 16px;
            background: rgba(13, 110, 253, 0.1);
            color: var(--primary-blue);
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            margin: 0 auto 20px auto;
        }

        /* Testimonials */
        .testimonial-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            border: 1px solid #eaeaea;
            position: relative;
            height: 100%;
        }
        .quote-icon {
            position: absolute;
            top: -20px; right: 20px;
            font-size: 3rem;
            color: rgba(13, 110, 253, 0.15);
        }

        /* Section Titles (Responsive) */
        .section-title { font-size: clamp(2rem, 5vw, 2.75rem); font-weight: 900; margin-bottom: 15px; }
        .section-divider { width: 80px; height: 5px; background: var(--primary-blue); border-radius: 5px; margin-bottom: 40px; margin-left: auto; margin-right: auto; }

        /* System Access Modal */
        .modal-backdrop.show { opacity: 0.8; backdrop-filter: blur(8px); }
        .access-modal-content { background: var(--modal-dark-bg); border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.5); color: white; }
        .access-btn { display: flex; align-items: center; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 15px 20px; color: white; text-decoration: none; transition: 0.2s; margin-bottom: 12px; }
        .access-btn:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); transform: translateX(5px); color: white; }
        .access-icon { width: 40px; height: 40px; border-radius: 10px; background: rgba(13, 110, 253, 0.2); display: flex; align-items: center; justify-content: center; margin-right: 15px; color: #0d6efd; font-size: 1.2rem; }

        /* Footer */
        .footer-dark { background: var(--deep-blue); color: #cbd5e1; padding: 60px 0 30px; }
        .footer-link { color: #94a3b8; text-decoration: none; transition: 0.2s; display: block; margin-bottom: 10px; }
        .footer-link:hover { color: white; padding-left: 5px; }
        .social-icon { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); color: white; transition: 0.3s; text-decoration: none; margin-right: 10px; }
        .social-icon:hover { background: var(--primary-blue); transform: translateY(-3px); }

        @keyframes floatUp {
            from { opacity: 0; transform: translateY(50px) translateZ(0); }
            to { opacity: 1; transform: translateY(0) translateZ(50px); }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-3d fixed-top py-2">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.php"><i class="bi bi-water me-2 text-primary"></i>OCEAN VOYAGE</a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center mt-3 mt-lg-0 text-center text-lg-start">
                    <li class="nav-item"><a class="nav-link fw-bold text-white px-3" href="#features">Why Us</a></li>
                    <li class="nav-item"><a class="nav-link fw-bold text-white px-3" href="#destinations">Voyages</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-3d ms-lg-3 w-100" href="user/dashboard.php">My Dashboard</a></li>
                    <?php elseif(isset($_SESSION['operator_id'])): ?>
                        <li class="nav-item mt-2 mt-lg-0"><a class="btn btn-3d ms-lg-3 w-100" href="ship/manage_ships.php">Operator Panel</a></li>
                    <?php else: ?>
                        <li class="nav-item mt-2 mt-lg-0"><button class="btn btn-3d ms-lg-3 w-100" data-bs-toggle="modal" data-bs-target="#accessModal">Login Portal</button></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container hero-content" id="hero3D">
            <h1 class="hero-title">Sail Beyond<br>The Horizon</h1>
            <p class="hero-subtitle text-light">Experience world-class luxury cruises across the seven seas.</p>
            <button class="btn btn-3d" data-bs-toggle="modal" data-bs-target="#accessModal">Access System <i class="bi bi-arrow-right ms-2"></i></button>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section id="features" class="py-5 mt-4">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title text-dark">Redefining Ocean Travel</h2>
                <div class="section-divider"></div>
                <p class="text-muted fs-5 mx-auto" style="max-width: 700px;">From award-winning fleets to unparalleled customer service, discover why thousands of passengers choose Ocean Voyage for their getaways.</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-box">
                        <div class="feature-icon"><i class="bi bi-star-fill"></i></div>
                        <h4 class="fw-bold mb-3">Luxury Accommodations</h4>
                        <p class="text-muted mb-0">Our cabins are designed with world-class aesthetics, offering private balconies, premium bedding, and 24-hour room service.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-box">
                        <div class="feature-icon"><i class="bi bi-globe-americas"></i></div>
                        <h4 class="fw-bold mb-3">Global Destinations</h4>
                        <p class="text-muted mb-0">From the icy fjords of Alaska to the sun-kissed beaches of the Caribbean, our fleet reaches over 150 destinations worldwide.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4 mx-auto">
                    <div class="feature-box">
                        <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                        <h4 class="fw-bold mb-3">Seamless & Secure</h4>
                        <p class="text-muted mb-0">Our state-of-the-art reservation system provides instant e-tickets, transparent pricing, and secure payment gateways.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Voyages Section -->
    <section id="destinations" class="perspective-container bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title text-dark">Featured Voyages</h2>
                <div class="section-divider"></div>
            </div>

            <div class="row g-4 justify-content-center">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card-3d">
                        <img src="https://images.unsplash.com/photo-1548574505-12caf0050b5b?q=80&w=800&auto=format&fit=crop" class="card-3d-img" alt="Luxury Cruise">
                        <div class="card-3d-body text-center text-md-start">
                            <h4 class="fw-bold text-dark">Tropical Paradise</h4>
                            <p class="text-muted mb-4">Sail through crystal clear waters and explore hidden islands in ultimate luxury.</p>
                            <a href="user/search_cruises.php" class="btn btn-outline-primary fw-bold rounded-pill px-4 w-100">View Departures</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card-3d">
                        <img src="https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=800&auto=format&fit=crop" class="card-3d-img" alt="Coastal Explorer">
                        <div class="card-3d-body text-center text-md-start">
                            <h4 class="fw-bold text-dark">Coastal Explorer</h4>
                            <p class="text-muted mb-4">Discover historical port cities and breathtaking coastal scenery on this premium voyage.</p>
                            <a href="user/search_cruises.php" class="btn btn-outline-primary fw-bold rounded-pill px-4 w-100">View Departures</a>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card-3d">
                        <img src="https://images.unsplash.com/photo-1605281317010-fe5ffe798166?q=80&w=800&auto=format&fit=crop" class="card-3d-img" alt="Ocean Bliss">
                        <div class="card-3d-body text-center text-md-start">
                            <h4 class="fw-bold text-dark">Deep Ocean Bliss</h4>
                            <p class="text-muted mb-4">A fully immersive 7-day cruise into the open ocean featuring VIP cabin experiences.</p>
                            <a href="user/search_cruises.php" class="btn btn-outline-primary fw-bold rounded-pill px-4 w-100">View Departures</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-5 my-4">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2 class="section-title text-dark">Passenger Stories</h2>
                <div class="section-divider"></div>
            </div>
            
            <div class="row g-4 justify-content-center">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="testimonial-card">
                        <i class="bi bi-quote quote-icon"></i>
                        <div class="d-flex justify-content-center justify-content-md-start text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <p class="text-muted fs-6 mb-4 text-center text-md-start">"The booking process was seamless, and the onboard experience exceeded all expectations. The staff went above and beyond to make our anniversary perfect."</p>
                        <div class="text-center text-md-start">
                            <h6 class="fw-bold text-dark mb-0">Sarah Jenkins</h6>
                            <small class="text-muted">Traveled on Ocean Explorer</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="testimonial-card">
                        <i class="bi bi-quote quote-icon"></i>
                        <div class="d-flex justify-content-center justify-content-md-start text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <p class="text-muted fs-6 mb-4 text-center text-md-start">"From the digital check-in to the stunning coastal views, everything was perfectly organized. I highly recommend Ocean Voyage to anyone looking to relax."</p>
                        <div class="text-center text-md-start">
                            <h6 class="fw-bold text-dark mb-0">Michael Chen</h6>
                            <small class="text-muted">Traveled on Ocean Bliss</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="testimonial-card">
                        <i class="bi bi-quote quote-icon"></i>
                        <div class="d-flex justify-content-center justify-content-md-start text-warning mb-3">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i>
                        </div>
                        <p class="text-muted fs-6 mb-4 text-center text-md-start">"Incredible value for the premium experience. The dining was fantastic and the e-ticket system made boarding an absolute breeze."</p>
                        <div class="text-center text-md-start">
                            <h6 class="fw-bold text-dark mb-0">Elena Rodriguez</h6>
                            <small class="text-muted">Traveled on Ocean Liberty</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- System Access Modal -->
    <div class="modal fade" id="accessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content access-modal-content">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h4 class="modal-title fw-bold">System Access</h4>
                        <small class="text-muted">Select your workspace below</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <a href="user/login.php" class="access-btn">
                        <div class="access-icon"><i class="bi bi-person-fill"></i></div>
                        <div><h6 class="fw-bold mb-0">Passenger Portal</h6></div>
                    </a>
                    <div class="text-center mb-3 mt-1">
                        <a href="user/register.php" class="text-info text-decoration-none small"><i class="bi bi-person-plus-fill me-1"></i> New here? Create an account</a>
                    </div>
                    <a href="ship/login.php" class="access-btn">
                        <div class="access-icon text-success" style="background: rgba(25, 135, 84, 0.2);"><i class="bi bi-compass-fill"></i></div>
                        <div><h6 class="fw-bold mb-0">Operator Portal</h6></div>
                    </a>
                    <a href="admin/login.php" class="access-btn mb-0">
                        <div class="access-icon text-warning" style="background: rgba(255, 193, 7, 0.2);"><i class="bi bi-shield-lock-fill"></i></div>
                        <div><h6 class="fw-bold mb-0">Master Admin</h6></div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Expanded Footer -->
    <footer class="footer-dark text-center text-md-start">
        <div class="container">
            <div class="row mb-4">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h3 class="fw-bold text-white tracking-wider mb-3"><i class="bi bi-water text-primary me-2"></i>OCEAN VOYAGE</h3>
                    <p class="text-muted mx-auto mx-md-0" style="max-width: 350px;">Providing world-class luxury cruises, cutting-edge booking technology, and unforgettable oceanic adventures since 2026.</p>
                    <div class="mt-4">
                        <a href="#" class="social-icon"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-linkedin"></i></a>
                    </div>
                </div>
                <div class="col-6 col-lg-2 col-md-4 mb-4 mb-md-0">
                    <h5 class="text-white fw-bold mb-3">Quick Links</h5>
                    <a href="index.php" class="footer-link">Home</a>
                    <a href="#destinations" class="footer-link">Destinations</a>
                    <a href="#features" class="footer-link">Why Choose Us</a>
                </div>
                <div class="col-6 col-lg-2 col-md-4 mb-4 mb-md-0">
                    <h5 class="text-white fw-bold mb-3">Support</h5>
                    <a href="#" class="footer-link">Help Center</a>
                    <a href="#" class="footer-link">Contact Us</a>
                    <a href="#" class="footer-link">Lost & Found</a>
                    <a href="#" class="footer-link">Policies</a>
                </div>
                <div class="col-lg-4 col-md-12 mt-4 mt-lg-0">
                    <h5 class="text-white fw-bold mb-3">Newsletter</h5>
                    <p class="text-muted">Subscribe to receive exclusive offers and updates.</p>
                    <div class="input-group mt-3 mx-auto mx-lg-0" style="max-width: 400px;">
                        <input type="email" class="form-control bg-dark border-secondary text-white shadow-none" placeholder="Email address">
                        <button class="btn btn-primary" type="button">Subscribe</button>
                    </div>
                </div>
            </div>
            
            <div class="border-top border-secondary pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center">
                <p class="text-muted mb-3 mb-md-0">&copy; <?php echo date('Y'); ?> Ocean Voyage. All Rights Reserved.</p>
                <div>
                    <a href="#" class="text-muted text-decoration-none me-3 small hover-white">Privacy Policy</a>
                    <a href="#" class="text-muted text-decoration-none small hover-white">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- JavaScript for 3D Hero Mouse Parallax Effect (Only runs on desktop) -->
    <script>
        document.addEventListener('mousemove', function(e) {
            // Only apply 3D movement if screen width is greater than 768px (tablets/desktops)
            if (window.innerWidth > 768) {
                const hero = document.getElementById('hero3D');
                if (hero) {
                    let xAxis = (window.innerWidth / 2 - e.pageX) / 40; // Adjust divisor to change sensitivity
                    let yAxis = (window.innerHeight / 2 - e.pageY) / 40;
                    hero.style.transform = `translateZ(50px) rotateY(${xAxis}deg) rotateX(${yAxis}deg)`;
                }
            }
        });

        // Reset transform if mouse leaves window
        document.addEventListener('mouseleave', function() {
            const hero = document.getElementById('hero3D');
            if (hero) hero.style.transform = `translateZ(50px) rotateY(0deg) rotateX(0deg)`;
        });
    </script>
</body>
</html>