<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once 'db_config.php';
$conn = getConnection();
$admin_name = $_SESSION['full_name'];

$tab = $_GET['tab'] ?? 'dashboard';
$msg = $_GET['msg'] ?? '';

// Post Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add_bus') {
        $bnum = $conn->real_escape_string($_POST['bus_number']);
        $cap = intval($_POST['capacity']);
        $conn->query("INSERT IGNORE INTO buses (bus_number, capacity) VALUES ('$bnum', $cap)");
        header("Location: admin.php?tab=buses&msg=success");
        exit;
    } elseif ($action === 'add_route') {
        $orig = $conn->real_escape_string($_POST['origin']);
        $dest = $conn->real_escape_string($_POST['destination']);
        $fare = floatval($_POST['base_fare']);
        $conn->query("INSERT IGNORE INTO routes (origin, destination, base_fare) VALUES ('$orig', '$dest', $fare)");
        header("Location: admin.php?tab=routes&msg=success");
        exit;
    } elseif ($action === 'add_schedule') {
        $bid = intval($_POST['bus_id']);
        $rid = intval($_POST['route_id']);
        $dtime = $conn->real_escape_string($_POST['departure_time']);
        $atime = $conn->real_escape_string($_POST['arrival_time']);
        $conn->query("INSERT IGNORE INTO schedules (bus_id, route_id, departure_time, arrival_time) VALUES ($bid, $rid, '$dtime', '$atime')");
        header("Location: admin.php?tab=schedules&msg=success");
        exit;
    } elseif ($action === 'cancel') {
        $id = intval($_POST['booking_id']);
        $conn->query("UPDATE bookings SET booking_status='cancelled' WHERE id=$id");
        header("Location: admin.php?tab=dashboard&msg=success");
        exit;
    } elseif ($action === 'delete_schedule') {
        $id = intval($_POST['id']);
        $conn->query("DELETE FROM schedules WHERE id=$id");
        header("Location: admin.php?tab=schedules&msg=success");
        exit;
    } elseif ($action === 'delete_route') {
        $id = intval($_POST['id']);
        $conn->query("DELETE FROM routes WHERE id=$id");
        header("Location: admin.php?tab=routes&msg=success");
        exit;
    } elseif ($action === 'delete_bus') {
        $id = intval($_POST['id']);
        $conn->query("DELETE FROM buses WHERE id=$id");
        header("Location: admin.php?tab=buses&msg=success");
        exit;
    }
}

// Queries for View
$buses = $conn->query("SELECT * FROM buses ORDER BY id DESC");
$routes = $conn->query("SELECT * FROM routes ORDER BY id DESC");
$schedules_list = $conn->query("
    SELECT s.*, b.bus_number, r.origin, r.destination 
    FROM schedules s 
    JOIN buses b ON s.bus_id = b.id 
    JOIN routes r ON s.route_id = r.id 
    ORDER BY s.departure_time DESC
");

$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status='confirmed'")->fetch_assoc()['count'];
$total_revenue = $conn->query("SELECT SUM(total_fare) as rev FROM bookings WHERE booking_status='confirmed'")->fetch_assoc()['rev'] ?? 0;
$total_customers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='customer'")->fetch_assoc()['count'];

// Booking Search & Navigation Logic
$where_clause = "b.booking_status='confirmed'";
$order_clause = "b.created_at DESC";
$limit_clause = "";

if (isset($_GET['search_q']) && !empty($_GET['search_q'])) {
    $q = $conn->real_escape_string($_GET['search_q']);
    $where_clause .= " AND (u.full_name LIKE '%$q%' OR u.email LIKE '%$q%' OR bus.bus_number LIKE '%$q%' OR r.origin LIKE '%$q%' OR r.destination LIKE '%$q%')";
}

if (isset($_GET['nav'])) {
    if ($_GET['nav'] === 'first') {
        $order_clause = "b.id ASC";
        $limit_clause = "LIMIT 1";
    } elseif ($_GET['nav'] === 'last') {
        $order_clause = "b.id DESC";
        $limit_clause = "LIMIT 1";
    }
}

$bookings_query = "
    SELECT b.id, b.seat_number, b.total_fare, b.booking_status, b.created_at,
           u.full_name as passenger_name, u.email,
           r.origin, r.destination, s.departure_time, bus.bus_number
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bus ON s.bus_id = bus.id
    WHERE $where_clause
    ORDER BY $order_clause
    $limit_clause
";
$bookings = $conn->query($bookings_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexBus Admin Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .form-panel { background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 2rem; display: flex; gap: 1rem; align-items: flex-end; }
        .form-panel .form-group { flex: 1; margin: 0; }
        .form-panel label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; }
        .form-panel input, .form-panel select { width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; }
    </style>
</head>
<body>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    
    <div class="dashboard">
        <aside class="sidebar">
            <div class="brand">
                <i class="ph-fill ph-bus"></i>
                <h2>NexBus</h2>
            </div>
            <p class="subtitle">Admin Portal</p>
            
            <div class="nav-menu">
                <a href="?tab=dashboard" class="nav-item <?php echo $tab === 'dashboard' ? 'active' : ''; ?>"><i class="ph ph-squares-four"></i> Dashboard</a>
                <a href="?tab=schedules" class="nav-item <?php echo $tab === 'schedules' ? 'active' : ''; ?>"><i class="ph ph-calendar-check"></i> Schedules</a>
                <a href="?tab=routes" class="nav-item <?php echo $tab === 'routes' ? 'active' : ''; ?>"><i class="ph ph-map-pin"></i> Routes</a>
                <a href="?tab=buses" class="nav-item <?php echo $tab === 'buses' ? 'active' : ''; ?>"><i class="ph ph-bus"></i> Fleet (Buses)</a>
                <a href="logout.php" class="nav-item" style="color: var(--danger); margin-top: auto;">
                    <i class="ph ph-sign-out"></i> Logout
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div>
                    <h1 class="page-title">Welcome, <?php echo htmlspecialchars($admin_name); ?></h1>
                    <p class="page-desc">Commercial Dashboard & System Management</p>
                </div>
            </header>
            
            <?php if ($msg === 'success'): ?>
                <div style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="ph-fill ph-check-circle"></i> Action completed successfully!
                </div>
            <?php endif; ?>

            <?php if ($tab === 'dashboard'): ?>
                <!-- Dashboard Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="ph ph-ticket"></i></div>
                        <div class="stat-info">
                            <h3>Total Bookings</h3>
                            <p><?php echo $total_bookings; ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="color: var(--success); background: #ecfdf5;"><i class="ph ph-currency-dollar"></i></div>
                        <div class="stat-info">
                            <h3>Total Revenue</h3>
                            <p>$<?php echo number_format($total_revenue, 2); ?></p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon" style="color: #8b5cf6; background: #ede9fe;"><i class="ph ph-users"></i></div>
                        <div class="stat-info">
                            <h3>Active Customers</h3>
                            <p><?php echo $total_customers; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="table-container">
                    <div class="table-header" style="flex-wrap: wrap; gap: 1rem;">
                        <h3>Recent Transactions</h3>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <form method="GET" style="display: flex; gap: 0.5rem;">
                                <input type="hidden" name="tab" value="dashboard">
                                <input type="text" name="search_q" placeholder="Search passenger, bus..." 
                                       value="<?php echo htmlspecialchars($_GET['search_q'] ?? ''); ?>"
                                       style="padding: 0.5rem; border: 1px solid var(--border); border-radius: 4px; font-size: 0.9rem;">
                                <button type="submit" class="btn btn-sm btn-primary">Search</button>
                            </form>
                            <div style="height: 24px; width: 1px; background: var(--border); margin: 0 0.5rem;"></div>
                            <a href="?tab=dashboard&nav=first" class="btn btn-sm btn-outline" title="Navigate to First Record"><i class="ph ph-skip-back"></i> First</a>
                            <a href="?tab=dashboard&nav=last" class="btn btn-sm btn-outline" title="Navigate to Last Record"><i class="ph ph-skip-forward"></i> Last</a>
                            <a href="?tab=dashboard" class="btn btn-sm btn-secondary" title="View All"><i class="ph ph-list-bullets"></i> All</a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ref ID</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Departure</th>
                                    <th>Seat / Fare</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($bookings->num_rows > 0): ?>
                                    <?php while($row = $bookings->fetch_assoc()): ?>
                                        <tr>
                                            <td class="font-mono text-muted">#<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <div class="font-medium"><?php echo htmlspecialchars($row['passenger_name']); ?></div>
                                                <div style="font-size:0.8rem; color:var(--text-muted);"><?php echo htmlspecialchars($row['email']); ?></div>
                                            </td>
                                            <td><div class="route-text text-muted"><?php echo htmlspecialchars($row['origin'] . ' ➔ ' . $row['destination']); ?></div></td>
                                            <td><?php echo date('M d, Y g:i A', strtotime($row['departure_time'])); ?></td>
                                            <td>
                                                <div class="flex-col">
                                                    <span class="seat-badge">Seat <?php echo $row['seat_number']; ?></span>
                                                    <span class="font-bold text-gradient">$<?php echo number_format($row['total_fare'], 2); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if($row['booking_status'] === 'confirmed'): ?>
                                                    <span style="color:var(--success); font-weight:600;"><i class="ph-fill ph-check-circle"></i> Confirmed</span>
                                                <?php else: ?>
                                                    <span style="color:var(--danger); font-weight:600;"><i class="ph-fill ph-x-circle"></i> Cancelled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($row['booking_status'] === 'confirmed'): ?>
                                                    <form method="POST" onsubmit="return confirm('Cancel this booking?');">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger); border-color:var(--danger);">Cancel</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center">No bookings found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'schedules'): ?>
                <!-- Schedules Management -->
                <form class="form-panel" method="POST">
                    <input type="hidden" name="action" value="add_schedule">
                    <div class="form-group">
                        <label>Assigned Route</label>
                        <select name="route_id" required>
                            <?php $routes->data_seek(0); while($r = $routes->fetch_assoc()): ?>
                                <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['origin'] . ' -> ' . $r['destination']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Assigned Bus</label>
                        <select name="bus_id" required>
                            <?php $buses->data_seek(0); while($b = $buses->fetch_assoc()): ?>
                                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['bus_number'] . ' (' . $b['capacity'] . ' seats)'); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Departure Time</label>
                        <input type="datetime-local" name="departure_time" required>
                    </div>
                    <div class="form-group">
                        <label>Arrival Time</label>
                        <input type="datetime-local" name="arrival_time" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="ph ph-plus"></i> Add Schedule</button>
                </form>

                <div class="table-container">
                    <div class="table-header"><h3>Active Schedules</h3></div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr><th>Route</th><th>Bus Assignment</th><th>Departure</th><th>Arrival</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php while($row = $schedules_list->fetch_assoc()): ?>
                                    <tr>
                                        <td class="font-bold"><?php echo htmlspecialchars($row['origin'] . ' ➔ ' . $row['destination']); ?></td>
                                        <td><div class="bus-badge"><?php echo htmlspecialchars($row['bus_number']); ?></div></td>
                                        <td><?php echo date('M d, Y g:i A', strtotime($row['departure_time'])); ?></td>
                                        <td><?php echo date('M d, Y g:i A', strtotime($row['arrival_time'])); ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Delete this schedule?');">
                                                <input type="hidden" name="action" value="delete_schedule">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger); border-color:var(--danger);">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'routes'): ?>
                <!-- Routes Management -->
                <form class="form-panel" method="POST">
                    <input type="hidden" name="action" value="add_route">
                    <div class="form-group">
                        <label>Origin City</label>
                        <input type="text" name="origin" required placeholder="e.g. Chicago">
                    </div>
                    <div class="form-group">
                        <label>Destination City</label>
                        <input type="text" name="destination" required placeholder="e.g. Detroit">
                    </div>
                    <div class="form-group">
                        <label>Base Fare ($)</label>
                        <input type="number" name="base_fare" step="0.01" min="0" required placeholder="50.00">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="ph ph-plus"></i> Create Route</button>
                </form>

                <div class="table-container">
                    <div class="table-header"><h3>Established Routes</h3></div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>ID</th><th>Origin</th><th>Destination</th><th>Pricing</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $routes->data_seek(0); while($row = $routes->fetch_assoc()): ?>
                                    <tr>
                                        <td class="font-mono text-muted">#<?php echo $row['id']; ?></td>
                                        <td class="font-medium"><?php echo htmlspecialchars($row['origin']); ?></td>
                                        <td class="font-medium"><?php echo htmlspecialchars($row['destination']); ?></td>
                                        <td class="font-bold text-gradient">$<?php echo number_format($row['base_fare'], 2); ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Delete this route? This will cascade delete linked schedules.');">
                                                <input type="hidden" name="action" value="delete_route">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger); border-color:var(--danger);">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'buses'): ?>
                <!-- Buses Management -->
                <form class="form-panel" method="POST">
                    <input type="hidden" name="action" value="add_bus">
                    <div class="form-group">
                        <label>Bus Registration Number</label>
                        <input type="text" name="bus_number" required placeholder="e.g. NX-999">
                    </div>
                    <div class="form-group">
                        <label>Total Physical Seats (Capacity)</label>
                        <input type="number" name="capacity" min="10" max="60" required placeholder="28">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="ph ph-plus"></i> Add Vehicle</button>
                </form>

                <div class="table-container">
                    <div class="table-header"><h3>Company Fleet</h3></div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>ID</th><th>Bus Reference</th><th>Seating Capacity</th><th>Hardware Config</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php $buses->data_seek(0); while($row = $buses->fetch_assoc()): ?>
                                    <tr>
                                        <td class="font-mono text-muted">#<?php echo $row['id']; ?></td>
                                        <td><div class="bus-badge" style="font-size:1rem; padding:0.4rem 0.8rem;"><?php echo htmlspecialchars($row['bus_number']); ?></div></td>
                                        <td class="font-bold"><?php echo $row['capacity']; ?> Seats</td>
                                        <td class="text-muted">Standard 2D Seat Map Layout</td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Delete this bus? This will cascade delete linked schedules.');">
                                                <input type="hidden" name="action" value="delete_bus">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger); border-color:var(--danger);">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            
        </main>
    </div>
</body>
</html>
