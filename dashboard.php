<?php
// dashboard.php or index.php

// Include bootstrap first
require_once 'bootstrap.php';

// Check if redirect function exists before using it
if (!function_exists('redirect')) {
    function redirect($url, $statusCode = 303)
    {
        header('Location: ' . $url, true, $statusCode);
        exit();
    }
}

// Check authentication
if (!isLoggedIn()) {
    $_SESSION['redirect_to'] = $_SERVER['REQUEST_URI'];
    redirect('login.php');
}

// Include other required files
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Get database connection
$db = new Database();
$conn = $db->getConnection();

// Get dashboard stats
$stats = getDashboardStats($conn);

// Get detailed category statistics
$category_stats = $conn->query("
    SELECT 
        COALESCE(category, 'Uncategorized') as category_name,
        COUNT(*) as item_count,
        SUM(quantity) as total_quantity,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM items)), 2) as percentage
    FROM items
    GROUP BY category
    ORDER BY item_count DESC
")->fetch_all(MYSQLI_ASSOC);

// Get aggregated item totals
$itemTotals = $conn->query("
    SELECT 
        item_name,
        category,
        COUNT(*) as serial_count,
        SUM(quantity) as total_quantity,
        GROUP_CONCAT(DISTINCT serial_number ORDER BY serial_number SEPARATOR ', ') as serials
    FROM items 
    GROUP BY item_name, category
    HAVING COUNT(*) > 1 OR SUM(quantity) > 1
    ORDER BY total_quantity DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Get recent items - get more items for DataTables
$recentItems = getRecentItems($conn, 100); // Get more items for DataTables pagination

// Set page variables
$pageTitle = "Dashboard - aBility";
$showBreadcrumb = true;
$breadcrumbItems = [
    'Dashboard' => ''
];

// Include header
require_once 'views/partials/header.php';
?>

<!-- Dashboard Content -->
<div class="container-fluid">

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4 text-white">
            <div class="card border-left-primary shadow h-100 py-2 text-white" style="background-color: #44444E; border-radius: 5px;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-white text-uppercase mb-1">
                                Total Equipment
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_items']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tools fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2 text-white" style="background-color: #715A5A; border-radius: 5px;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-white text-uppercase mb-1">
                                Available
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['available']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text--300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2 text-white" style="background-color: #234C6A; border-radius: 5px;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-white text-uppercase mb-1">
                                In Use
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['in_use']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-wrench fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2 text-white" style="background-color: #456882; border-radius: 5px;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-white text-uppercase mb-1">
                                Categories
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['categories']; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Add this section to your dashboard -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-boxes"></i> Item Quantities Summary</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="itemQuantitiesTable">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Unique Serials</th>
                                <th>Total Units</th>
                                <th>Serials</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($itemTotals)): ?>
                                <?php foreach ($itemTotals as $total): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($total['item_name']); ?></td>
                                        <td><?php echo getCategoryBadge($total['category']); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-primary"><?php echo $total['serial_count']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success fs-6"><?php echo $total['total_quantity']; ?></span>
                                        </td>
                                        <td>
                                            <small class="text-muted" title="<?php echo htmlspecialchars($total['serials']); ?>">
                                                <?php
                                                $serials = explode(', ', $total['serials']);
                                                if (count($serials) > 3) {
                                                    echo htmlspecialchars($serials[0]) . ', ' . htmlspecialchars($serials[1]) . '... (+' . (count($serials) - 2) . ' more)';
                                                } else {
                                                    echo htmlspecialchars(substr($total['serials'], 0, 50));
                                                    if (strlen($total['serials']) > 50) echo '...';
                                                }
                                                ?>
                                            </small>
                                        </td>
                                        <td>
                                            <a href="items.php?search=<?php echo urlencode($total['item_name']); ?>"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-search"></i> View All
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No items with multiple units found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
            <div class="btn-group">
                <a href="items/create.php" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="fas fa-plus me-1"></i> Add Equipment
                </a>
                <a href="scan.php" class="btn btn-sm btn-success">
                    <i class="fas fa-qrcode me-1"></i> Scan QR
                </a>
            </div>
        </div>

        <div class="col-lg-12">
            <!-- Recent Items Table -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center text-white" style="background-color: rgba(35, 54, 67, 1);">
                    <h6 class="m-0 font-weight-bold titillium-web-extralight">
                        <i class="fas fa-list me-2"></i>Recently Added Equipment
                    </h6>
                    <button class="btn btn-sm btn- text-white titillium-web-extralight" id="refreshItemsBtn" style="background-color: rgba(36, 111, 161, 1);">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <!-- Display Items Table -->
                        <table class="table table-bordered table-hover" id="recentItemsTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="3%">ID</th>
                                    <th>Item Name</th>
                                    <th>Serial #</th>
                                    <th>Category</th>
                                    <th>Brand</th>
                                    <th>Model</th>
                                    <th>Department</th>
                                    <th>Location</th>
                                    <!-- Quantity Column REMOVED -->
                                    <th>Condition</th>
                                    <th>Status</th>
                                    <th width="15%">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="titillium-web-extralight">
                                <?php if (!empty($recentItems)): ?>
                                    <?php foreach ($recentItems as $item): ?>
                                        <tr>
                                            <td><?php echo $item['id']; ?></td>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                                <?php if (!empty($item['description'])): ?>
                                                    <small class="text-muted"><?php echo substr(htmlspecialchars($item['description']), 0, 50); ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($item['serial_number']); ?></code>
                                            </td>
                                            <td><?php echo getCategoryBadge($item['category'] ?? 'Uncategorized'); ?></td>
                                            <td>
                                                <?php echo !empty($item['brand']) ? htmlspecialchars($item['brand']) : '<span class="text-muted">N/A</span>'; ?>
                                            </td>
                                            <td>
                                                <?php echo !empty($item['model']) ? htmlspecialchars($item['model']) : '<span class="text-muted">N/A</span>'; ?>
                                            </td>
                                            <td><?php echo !empty($item['department']) ? htmlspecialchars($item['department']) : '<span class="text-muted">N/A</span>'; ?></td>
                                            <td><?php echo !empty($item['stock_location']) ? htmlspecialchars($item['stock_location']) : '<span class="text-muted">N/A</span>'; ?></td>
                                            <!-- Quantity Cell REMOVED -->
                                            <td><?php echo getConditionBadge($item['condition'] ?? 'good'); ?></td>
                                            <td><?php echo getStatusBadge($item['status'] ?? 'available'); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="items/view.php?id=<?php echo $item['id']; ?>"
                                                        class="btn btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="items/edit.php?id=<?php echo $item['id']; ?>"
                                                        class="btn btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if (!empty($item['image'])): ?>
                                                        <a href="<?php echo htmlspecialchars($item['image']); ?>"
                                                            class="btn btn-light" title="View Image" target="_blank" data-bs-toggle="tooltip">
                                                            <i class="fas fa-image"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center">No equipment found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ... Modal content ... -->
<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addItemModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Add New Equipment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addItemForm" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info d-flex align-items-center mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <div>Fields marked with <span class="text-danger">*</span> are required</div>
                    </div>

                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <!-- Item Name -->
                            <div class="mb-3">
                                <label for="item_name" class="form-label">
                                    Equipment Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="item_name" name="item_name" required
                                    placeholder="e.g., SDI-HDMI Mini Converter">
                                <div class="form-text">Descriptive name for identification</div>
                            </div>

                            <!-- Serial Number -->
                            <div class="mb-3">
                                <label for="serial_number" class="form-label">
                                    Serial Number <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="serial_number" name="serial_number" required
                                        placeholder="Enter unique serial number">
                                    <button class="btn btn-outline-secondary" type="button" id="generateSerialBtn" title="Generate Serial">
                                        <i class="fas fa-bolt"></i> Auto
                                    </button>
                                </div>
                                <div class="form-text">Each serial number must be unique</div>
                            </div>

                            <!-- Quantity - KEPT in modal but removed from display table -->
                            <div class="mb-3">
                                <label for="quantity" class="form-label">Quantity</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1">
                                    <span class="input-group-text">units</span>
                                </div>
                                <div class="form-text">Number of units for this serial number</div>
                            </div>

                            <!-- Brand/Model -->
                            <div class="mb-3">
                                <label for="brand_model" class="form-label">Brand/Model</label>
                                <input type="text" class="form-control" id="brand_model" name="brand_model"
                                    placeholder="e.g., Blackmagic Design, AJA ROI-FR2">
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-6">
                            <!-- Category -->
                            <div class="mb-3">
                                <label for="category" class="form-label required">Category</label>
                                <div class="input-group">
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Select Category</option>
                                        <?php
                                        $categories = getCategories();
                                        foreach ($categories as $key => $value):
                                        ?>
                                            <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Department -->
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <div class="input-group">
                                    <select class="form-select" id="department" name="department">
                                        <option value="">Select Department</option>
                                        <?php
                                        $departments = getDepartments();
                                        foreach ($departments as $key => $value):
                                        ?>
                                            <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <?php
                                    $statuses = getStatuses();
                                    foreach ($statuses as $key => $value):
                                    ?>
                                        <option value="<?php echo $key; ?>" <?php echo $key === 'available' ? 'selected' : ''; ?>>
                                            <?php echo $value; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Condition -->
                            <div class="mb-3">
                                <label for="condition" class="form-label">Condition</label>
                                <select class="form-select" id="condition" name="condition">
                                    <?php
                                    $conditions = getConditions();
                                    foreach ($conditions as $key => $value):
                                    ?>
                                        <option value="<?php echo $key; ?>" <?php echo $key === 'good' ? 'selected' : ''; ?>>
                                            <?php echo $value; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Second Row -->
                    <div class="row">
                        <div class="col-md-6">
                            <!-- Location -->
                            <div class="mb-3">
                                <label for="stock_location" class="form-label">Location</label>
                                <div class="input-group">
                                    <select class="form-select" id="stock_location" name="stock_location">
                                        <option value="">Select Location</option>
                                        <?php
                                        $locations = getLocations();
                                        foreach ($locations as $key => $value):
                                        ?>
                                            <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-text">Where the equipment is stored</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <!-- Image Upload -->
                            <div class="mb-3">
                                <label for="item_image" class="form-label">Equipment Image</label>
                                <input type="file" class="form-control" id="item_image" name="item_image" accept="image/*">
                                <div class="form-text">JPG, PNG, GIF, WebP (Max 5MB)</div>
                                <div class="mt-2" id="imagePreview" style="display: none;">
                                    <img src="" alt="Preview" class="img-thumbnail" style="max-height: 120px;">
                                    <button type="button" class="btn btn-sm btn-danger mt-1" onclick="clearImagePreview()">
                                        <i class="fas fa-times"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"
                            placeholder="Detailed specifications, features, or technical details..."></textarea>
                        <div class="form-text">Provide detailed information about this equipment</div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"
                            placeholder="Maintenance history, issues, special handling instructions..."></textarea>
                        <div class="form-text">Internal notes for reference</div>
                    </div>

                    <!-- QR Code Generator (Optional Feature) -->
                    <div class="card border-info mb-3">
                        <div class="card-header bg-info text-white py-2">
                            <i class="fas fa-qrcode me-2"></i>QR Code Settings
                        </div>
                        <div class="card-body py-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="generate_qr" name="generate_qr" checked>
                                <label class="form-check-label" for="generate_qr">
                                    Generate QR Code for this equipment
                                </label>
                            </div>
                            <div class="form-text">QR codes make inventory scanning easier</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="reset" class="btn btn-outline-secondary" id="resetBtn">
                        <i class="fas fa-redo me-1"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save me-1"></i> Save Equipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Load DataTables CSS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap5.min.css">

<?php
// Include footer (which loads jQuery)
require_once 'views/partials/footer.php';
$db->close();
?>

<!-- Load DataTables JS -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/responsive.bootstrap5.min.js"></script>

<script>
    // Dashboard App - Server-side Version (No AJAX)
    window.dashboardApp = (function() {
        'use strict';

        let dataTable = null;
        let statusChart = null;
        let refreshTimeout = null;

        return {
            // Initialize dashboard
            init: function() {
                console.log('Initializing dashboard...');

                // Initialize with a small delay
                setTimeout(() => {
                    this.initDataTable();
                    this.initStatusChart();
                    this.bindEvents();
                    console.log('Dashboard initialized successfully');
                }, 100);
            },

            // Initialize DataTable with ascending order and 5 items per page (Quantity column removed)
            initDataTable: function() {
                const $table = $('#recentItemsTable');

                if (!$table.length) {
                    console.warn('Table #recentItemsTable not found');
                    return;
                }

                // Check if table has data
                const hasData = $table.find('tbody tr').length > 1 ||
                    ($table.find('tbody tr').length === 1 &&
                        !$table.find('tbody tr td').text().includes('No equipment'));

                if (!hasData) {
                    console.log('Table has no data, skipping DataTable initialization');
                    return;
                }

                // Destroy existing instance if any
                if ($.fn.DataTable.isDataTable($table)) {
                    dataTable.destroy();
                    $table.removeAttr('style');
                }

                try {
                    dataTable = $table.DataTable({
                        pageLength: 5, // Show 5 items per page
                        lengthChange: false, // Hide page length selector
                        lengthMenu: [5, 10, 25, 50, 100], // Available page lengths
                        order: [
                            [0, 'asc']
                        ], // Order by ID column (first column) ascending
                        responsive: true, // Enable responsive mode
                        searching: true, // Enable search
                        paging: true, // Enable pagination
                        info: true, // Show info
                        autoWidth: false, // Disable auto width
                        columnDefs: [{
                                orderable: false,
                                targets: [10] // Actions column not sortable (11th column, index 10 after removing Quantity)
                            },
                            {
                                responsivePriority: 1,
                                targets: [0, 1, 2] // ID, Item Name, Serial # are high priority
                            },
                            {
                                responsivePriority: 2,
                                targets: [3, 4, 5] // Category, Brand, Model are medium priority
                            },
                            {
                                responsivePriority: 3,
                                targets: [6, 7, 8, 9] // Department, Location, Condition, Status are lower priority
                            },
                            {
                                // Hide the quantity column from DataTable (removed from HTML)
                                targets: '_all', // All columns
                                createdCell: function(td, cellData, rowData, row, col) {
                                    // No specific column to hide since we removed it from HTML
                                }
                            }
                        ],
                        language: {
                            emptyTable: "No equipment found",
                            info: "Showing _START_ to _END_ of _TOTAL_ items",
                            infoEmpty: "Showing 0 to 0 of 0 items",
                            infoFiltered: "(filtered from _MAX_ total items)",
                            search: "Search:",
                            paginate: {
                                first: "First",
                                last: "Last",
                                next: "Next",
                                previous: "Previous"
                            }
                        },
                        dom: '<"d-flex justify-content-between align-items-center mb-3"<"d-flex align-items-center"f><"d-flex align-items-center"l>>rt<"d-flex justify-content-between align-items-center mt-3"<"d-flex align-items-center"i><"d-flex align-items-center"p>>',
                        initComplete: function() {
                            console.log('DataTable initialized successfully with 5 items per page, ascending order, and Quantity column removed');
                        },
                        drawCallback: function() {
                            // Update tooltips after table redraw
                            $('[data-bs-toggle="tooltip"]').tooltip();
                        }
                    });
                } catch (error) {
                    console.error('DataTable initialization failed:', error);
                }
            },

            // Initialize status chart
            initStatusChart: function() {
                const canvas = document.getElementById('statusChart');
                if (!canvas) {
                    console.warn('Status chart canvas not found');
                    return;
                }

                // Destroy existing chart
                if (statusChart) {
                    statusChart.destroy();
                }

                try {
                    statusChart = new Chart(canvas, {
                        type: 'doughnut',
                        data: {
                            labels: ['Available', 'In Use', 'Maintenance', 'Reserved', 'Disposed', 'Lost'],
                            datasets: [{
                                data: [
                                    <?php echo $stats['available']; ?>,
                                    <?php echo $stats['in_use']; ?>,
                                    <?php echo $stats['maintenance']; ?>,
                                    <?php echo $stats['reserved'] ?? 0; ?>,
                                    <?php echo $stats['disposed'] ?? 0; ?>,
                                    <?php echo $stats['lost'] ?? 0; ?>
                                ],
                                backgroundColor: [
                                    '#28a745', '#007bff', '#ffc107',
                                    '#17a2b8', '#dc3545', '#343a40'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 10,
                                        usePointStyle: true,
                                        boxWidth: 8
                                    }
                                }
                            }
                        }
                    });
                } catch (error) {
                    console.error('Chart initialization failed:', error);
                }
            },

            // Bind event listeners
            bindEvents: function() {
                const $refreshBtn = $('#refreshItemsBtn');

                if ($refreshBtn.length) {
                    // Remove any existing handlers
                    $refreshBtn.off('click.dashboard');

                    // Add click handler
                    $refreshBtn.on('click.dashboard', () => {
                        this.handleRefresh();
                    });
                }

                // Export buttons
                $('.export-btn').off('click.dashboard').on('click.dashboard', function(e) {
                    e.preventDefault();
                    const format = $(this).data('format');
                    if (format) {
                        window.location.href = `export.php?format=${format}`;
                    }
                });
            },

            // Handle refresh button click
            handleRefresh: function() {
                const $btn = $('#refreshItemsBtn');
                const originalHtml = $btn.html();

                // Clear any existing timeout
                if (refreshTimeout) {
                    clearTimeout(refreshTimeout);
                }

                // Show loading state
                $btn.prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin"></i>');

                // Simple page reload (for server-side rendering)
                refreshTimeout = setTimeout(() => {
                    window.location.reload();
                }, 500);
            },

            // Clean up
            destroy: function() {
                if (refreshTimeout) {
                    clearTimeout(refreshTimeout);
                }

                if (dataTable) {
                    try {
                        dataTable.destroy();
                    } catch (error) {
                        console.warn('Error destroying DataTable:', error);
                    }
                    dataTable = null;
                }

                if (statusChart) {
                    try {
                        statusChart.destroy();
                    } catch (error) {
                        console.warn('Error destroying chart:', error);
                    }
                    statusChart = null;
                }

                // Remove event listeners
                $('#refreshItemsBtn').off('click.dashboard');
                $('.export-btn').off('click.dashboard');
            }
        };
    })();

    // Initialize when DOM is ready
    $(document).ready(function() {
        // Initialize Bootstrap tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();

        // Check if we're on the dashboard
        if ($('#recentItemsTable').length || $('#statusChart').length) {
            // Initialize with a delay to ensure everything is loaded
            setTimeout(() => {
                try {
                    window.dashboardApp.init();
                } catch (error) {
                    console.error('Dashboard initialization error:', error);
                }
            }, 200);
        }
    });

    // Add Item Modal Functionality
    $(document).ready(function() {
        // Generate serial number
        $('#generateSerialBtn').on('click', function() {
            const name = $('#item_name').val().trim();
            const prefix = name ? name.substring(0, 3).toUpperCase().replace(/\s/g, '') : 'EQP';
            const timestamp = Date.now().toString().substr(-8);
            const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
            $('#serial_number').val(`${prefix}-${timestamp}-${random}`);
        });

        // Auto-generate serial when name is entered
        $('#item_name').on('blur', function() {
            if ($(this).val().trim() && !$('#serial_number').val()) {
                $('#generateSerialBtn').click();
            }
        });

        // Image preview
        $('#item_image').on('change', function(e) {
            const preview = $('#imagePreview');
            const img = preview.find('img');

            if (this.files && this.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    img.attr('src', e.target.result);
                    preview.show();
                }

                reader.readAsDataURL(this.files[0]);
            } else {
                preview.hide();
                img.attr('src', '');
            }
        });

        // Form submission with better error handling
        $('#addItemForm').on('submit', function(e) {
            e.preventDefault();

            const form = this;
            const formData = new FormData(form);
            const submitBtn = $('#submitBtn');
            const originalBtnText = submitBtn.html();

            // Show loading state
            submitBtn.prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            console.log('Submitting to api/items/create.php...');

            // Submit via AJAX
            $.ajax({
                url: 'api/items/create.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    console.log('API Response:', response);

                    if (response.success) {
                        // Show success message
                        toastr.success(response.message);

                        // Close modal after delay
                        setTimeout(() => {
                            $('#addItemModal').modal('hide');

                            // Reset form
                            form.reset();
                            $('#imagePreview').hide();

                            // Refresh dashboard
                            setTimeout(() => {
                                location.reload();
                            }, 500);

                        }, 1000);

                    } else {
                        // Show error message
                        toastr.error(response.message || 'Failed to save equipment');

                        // Display field errors
                        if (response.errors) {
                            Object.keys(response.errors).forEach(field => {
                                const input = $(`[name="${field}"]`);
                                const error = response.errors[field];

                                input.addClass('is-invalid');
                                input.after(`<div class="invalid-feedback">${error}</div>`);
                            });
                        }

                        submitBtn.prop('disabled', false).html(originalBtnText);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error Details:');
                    console.error('Status:', status);
                    console.error('Error:', error);
                    console.error('Response Text:', xhr.responseText.substring(0, 200) + '...');

                    let errorMsg = 'Network error. Please try again.';

                    // Try to parse the response as JSON
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMsg = response.message;
                        }
                    } catch (e) {
                        // If not JSON, show generic error
                        console.error('Response is not valid JSON');
                    }

                    toastr.error(errorMsg);
                    submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
        });

        // Reset form when modal is closed
        $('#addItemModal').on('hidden.bs.modal', function() {
            const form = document.getElementById('addItemForm');
            form.reset();
            $('#imagePreview').hide();
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();
            $('#submitBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save Equipment');
        });
    });

    function clearImagePreview() {
        document.getElementById('item_image').value = '';
        document.getElementById('imagePreview').style.display = 'none';
    }

    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl+Enter to submit form when modal is open
        if (e.ctrlKey && e.key === 'Enter' && document.getElementById('addItemModal').classList.contains('show')) {
            document.getElementById('submitBtn').click();
        }

        // Escape to close modal
        if (e.key === 'Escape' && document.getElementById('addItemModal').classList.contains('show')) {
            const closeBtn = document.querySelector('#addItemModal .btn-close');
            if (closeBtn) closeBtn.click();
        }
    });

    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        if (window.dashboardApp && typeof window.dashboardApp.destroy === 'function') {
            window.dashboardApp.destroy();
        }
    });
</script>