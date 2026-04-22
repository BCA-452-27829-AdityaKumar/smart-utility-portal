<?php
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <i class="fas fa-graduation-cap me-2"></i>
                <?php echo APP_NAME; ?>
            </div>
            <ul class="navbar-nav">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="about.php" class="nav-link active">About</a></li>
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                <li><a href="login.php" class="nav-link btn btn-primary text-white">Login</a></li>
            </ul>
            <button class="mobile-menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="py-5 bg-primary text-white">
        <div class="container text-center">
            <h1 class="fw-bold mb-3">About Smart Student Utility Portal</h1>
            <p class="lead">Empowering Education Through Technology</p>
        </div>
    </section>

    <!-- About Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card mb-4">
                        <div class="card-body p-5">
                            <h2 class="fw-bold mb-4">Our Mission</h2>
                            <p class="lead">To provide schools with a comprehensive, easy-to-use management system that enhances communication between teachers, students, and parents while streamlining administrative processes.</p>
                            
                            <h3 class="fw-bold mb-3 mt-5">What We Do</h3>
                            <p>Smart Student Utility Portal is a modern school management system designed to make educational institutions more efficient and connected. Our platform bridges the gap between traditional education and digital innovation, providing tools that help schools operate smoothly in the digital age.</p>
                            
                            <h3 class="fw-bold mb-3 mt-5">Key Features</h3>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex">
                                        <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                        <div>
                                            <h5>Role-Based Access</h5>
                                            <p class="text-muted">Separate interfaces for Admin, Teachers, and Parents</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex">
                                        <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                        <div>
                                            <h5>Real-Time Updates</h5>
                                            <p class="text-muted">Instant notifications for attendance, homework, and activities</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex">
                                        <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                        <div>
                                            <h5>Daily Activity Sharing</h5>
                                            <p class="text-muted">Upload and share photos/videos of student activities</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex">
                                        <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                        <div>
                                            <h5>Fee Management</h5>
                                            <p class="text-muted">Track fees, send reminders, and manage payments</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Our Team</h2>
                <p class="text-muted">Dedicated professionals committed to educational excellence</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user fa-2x"></i>
                            </div>
                            <h5>John Developer</h5>
                            <p class="text-muted">Lead Developer</p>
                            <p class="small">Full-stack developer with expertise in educational technology solutions.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user fa-2x"></i>
                            </div>
                            <h5>Jane Designer</h5>
                            <p class="text-muted">UI/UX Designer</p>
                            <p class="small">Creating intuitive and beautiful interfaces for better user experience.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <div class="rounded-circle bg-info text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                                <i class="fas fa-user fa-2x"></i>
                            </div>
                            <h5>Mike Manager</h5>
                            <p class="text-muted">Project Manager</p>
                            <p class="small">Ensuring smooth delivery and continuous improvement of our platform.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Technology Stack -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Technology Stack</h2>
                <p class="text-muted">Built with modern, reliable technologies</p>
            </div>
            
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fab fa-html5 fa-3x text-danger mb-2"></i>
                                        <h6>HTML5</h6>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fab fa-css3-alt fa-3x text-primary mb-2"></i>
                                        <h6>CSS3</h6>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fab fa-js fa-3x text-warning mb-2"></i>
                                        <h6>JavaScript</h6>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fab fa-php fa-3x text-info mb-2"></i>
                                        <h6>PHP</h6>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fas fa-database fa-3x text-success mb-2"></i>
                                        <h6>MySQL</h6>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 mb-4">
                                    <div class="p-3">
                                        <i class="fab fa-bootstrap fa-3x text-purple mb-2"></i>
                                        <h6>Bootstrap</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo APP_NAME; ?></h5>
                    <p class="text-muted">Modern School Management System</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <a href="index.php" class="text-white me-3">Home</a>
                        <a href="about.php" class="text-white me-3">About</a>
                        <a href="contact.php" class="text-white me-3">Contact</a>
                        <a href="login.php" class="text-white">Login</a>
                    </p>
                </div>
            </div>
            <hr class="my-3 bg-secondary">
            <div class="text-center">
                <p class="mb-0 text-muted">&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script src="assets/js/script.js"></script>
</body>
</html>
