<?php
// Template for adding back buttons to admin pages
// Copy this pattern to any admin page header section

// Add this in the page header section (after the page title):
?>

<!-- Back Navigation -->
<div class="d-flex gap-2 align-items-center mb-3">
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Dashboard
    </a>
    <a href="home.php" class="btn btn-outline-primary">
        <i class="fas fa-home me-2"></i>
        Admin Home
    </a>
</div>

<!-- Alternative: Breadcrumb Navigation -->
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item">
            <a href="home.php">
                <i class="fas fa-home"></i>
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="dashboard.php">Dashboard</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Current Page</li>
    </ol>
</nav>

<!-- Alternative: Quick Actions Bar -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex gap-2">
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Back
                </a>
                <a href="home.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-home me-1"></i>Home
                </a>
            </div>
            <div class="d-flex gap-2">
                <a href="students.php" class="btn btn-sm btn-outline-info">
                    <i class="fas fa-user-graduate me-1"></i>Students
                </a>
                <a href="teachers.php" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-chalkboard-teacher me-1"></i>Teachers
                </a>
                <a href="attendance.php" class="btn btn-sm btn-outline-warning">
                    <i class="fas fa-calendar-check me-1"></i>Attendance
                </a>
            </div>
        </div>
    </div>
</div>

<?php
// Usage Examples:

// 1. Simple Back Button (for most pages):
/*
<div class="mb-3">
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Dashboard
    </a>
</div>
*/

// 2. Back + Home Button (for detailed pages):
/*
<div class="d-flex gap-2 mb-3">
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Dashboard
    </a>
    <a href="home.php" class="btn btn-outline-primary">
        <i class="fas fa-home me-2"></i>
        Admin Home
    </a>
</div>
*/

// 3. Full Navigation Bar (for important pages):
/*
<nav class="navbar navbar-expand-lg navbar-light bg-light mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="home.php">
            <i class="fas fa-home"></i> Admin Home
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="students.php">
                        <i class="fas fa-user-graduate"></i> Students
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="teachers.php">
                        <i class="fas fa-chalkboard-teacher"></i> Teachers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="attendance.php">
                        <i class="fas fa-calendar-check"></i> Attendance
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
*/

// 4. Quick Access Dropdown (for space-saving):
/*
<div class="dropdown mb-3">
    <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
        <i class="fas fa-arrow-left me-2"></i>
        Navigate
    </button>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="home.php">
            <i class="fas fa-home me-2"></i>Admin Home
        </a></li>
        <li><a class="dropdown-item" href="dashboard.php">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="students.php">
            <i class="fas fa-user-graduate me-2"></i>Students
        </a></li>
        <li><a class="dropdown-item" href="teachers.php">
            <i class="fas fa-chalkboard-teacher me-2"></i>Teachers
        </a></li>
        <li><a class="dropdown-item" href="attendance.php">
            <i class="fas fa-calendar-check me-2"></i>Attendance
        </a></li>
    </ul>
</div>
*/
?>
