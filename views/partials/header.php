<!-- views/partials/header.php -->
<?php
// Auto-detect BASE_URL if not defined
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];

    // Remove the filename and get the directory
    $path = dirname($script);

    // If we're in a subdirectory, include it in the BASE_URL
    if ($path !== '/') {
        $baseUrl = rtrim("$protocol://$host$path", '/') . '/';
    } else {
        $baseUrl = "$protocol://$host/";
    }

    define('BASE_URL', $baseUrl);
}

// Determine current page for active navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- views/partials/header.php -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? SITE_NAME); ?></title>


    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <!-- Your Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/styles.css">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>assets/images/warehouse.png">
</head>

<body>
    <!-- Navigation remains the same as before -->
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: rgb(27 50 84); color: white;">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="<?php echo BASE_URL; ?>">
                <i class="fas fa-sync me-2"></i>
                <span class="fw-bold">aBility</span>
            </a>

            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Main Navigation -->
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'index.php' || $current_page == 'dashboard.php') ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>index.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($current_page, 'items') !== false) ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>items/index.php">
                            <i class="fas fa-boxes me-1"></i> Equipment
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo (in_array($current_page, ['categories.php', 'departments.php', 'locations.php'])) ? 'active' : ''; ?>"
                            href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-cog me-1"></i> Settings
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdown">
                            <li><a class="dropdown-item <?php echo ($current_page == 'categories.php') ? 'active' : ''; ?>"
                                    href="<?php echo BASE_URL; ?>categories.php">
                                    <i class="fas fa-list me-2"></i> Categories
                                </a></li>
                            <li><a class="dropdown-item <?php echo ($current_page == 'departments.php') ? 'active' : ''; ?>"
                                    href="<?php echo BASE_URL; ?>departments.php">
                                    <i class="fas fa-building me-2"></i> Departments
                                </a></li>
                            <li><a class="dropdown-item <?php echo ($current_page == 'locations.php') ? 'active' : ''; ?>"
                                    href="<?php echo BASE_URL; ?>locations.php">
                                    <i class="fas fa-map-marker-alt me-2"></i> Locations
                                </a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'scan.php') ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>scan.php">
                            <i class="fas fa-qrcode me-1"></i> QR Scanner
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>"
                            href="<?php echo BASE_URL; ?>reports.php">
                            <i class="fas fa-chart-bar me-1"></i> Reports
                        </a>
                    </li>
                </ul>

                <!-- User Menu -->
                <ul class="navbar-nav ms-auto">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown"
                                role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle me-1"></i>
                                <span class="me-2"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">
                                        <i class="fas fa-user me-2"></i> Profile
                                    </a></li>
                                <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>settings.php">
                                        <i class="fas fa-cog me-2"></i> Account Settings
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                                    </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>login.php">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <div class="container-fluid mt-3">
        <!-- Breadcrumb -->
        <?php if (isset($showBreadcrumb) && $showBreadcrumb): ?>
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb bg-light p-2 rounded">
                    <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php"><i class="fas fa-home"></i></a></li>
                    <?php
                    if (isset($breadcrumbItems)) {
                        foreach ($breadcrumbItems as $text => $link) {
                            if ($link) {
                                echo '<li class="breadcrumb-item"><a href="' . BASE_URL . $link . '">' . htmlspecialchars($text) . '</a></li>';
                            } else {
                                echo '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars($text) . '</li>';
                            }
                        }
                    }
                    ?>
                </ol>
            </nav>
        <?php endif; ?>