<?php
session_start();
require_once 'db_config.php';
$conn = getConnection();
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['full_name'] : '';

// Get all unique origins and destinations for the search dropdowns
$origins = $conn->query("SELECT DISTINCT origin FROM routes ORDER BY origin");
$destinations = $conn->query("SELECT DISTINCT destination FROM routes ORDER BY destination");

$schedules = null;
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $origin = $conn->real_escape_string($_GET['origin']);
    $dest = $conn->real_escape_string($_GET['destination']);
    
    $query = "
        SELECT s.id as schedule_id, s.departure_time, s.arrival_time,
               r.origin, r.destination, r.base_fare,
               b.bus_number, b.capacity,
               (b.capacity - (SELECT COUNT(*) FROM bookings WHERE schedule_id = s.id AND booking_status='confirmed')) as seats_left
        FROM schedules s
        JOIN routes r ON s.route_id = r.id
        JOIN buses b ON s.bus_id = b.id
        WHERE r.origin = '$origin' AND r.destination = '$dest'
        ORDER BY s.departure_time ASC
    ";
    $schedules = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexBus | Find a Ride</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .hero { text-align: center; padding: 4rem 2rem; background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end)); color: white; border-radius: 0 0 2rem 2rem; margin-bottom: 3rem; }
        .hero h1 { font-size: 3rem; margin-bottom: 1rem; }
        .hero p { font-size: 1.25rem; opacity: 0.9; }
        .search-box { background: var(--card-bg); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); max-width: 800px; margin: -4rem auto 2rem auto; position: relative; display: flex; gap: 1rem; }
        .search-box select, .search-box input { flex: 1; padding: 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; }
        .results { max-width: 1000px; margin: 0 auto; padding: 0 2rem 4rem 2rem; }
        .schedule-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; box-shadow: var(--shadow-sm); transition: transform 0.2s; }
        .schedule-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: var(--primary); }
        .time-info { font-size: 1.5rem; font-weight: 700; color: var(--text-main); }
        .top-nav { display: flex; justify-content: space-between; padding: 1rem 2rem; background: var(--sidebar-bg); border-bottom: 1px solid var(--border); }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="brand"><i class="ph-fill ph-bus"></i><h2>NexBus</h2></div>
        <div>
            <?php if($is_logged_in): ?>
                <span style="margin-right:1rem;">Hello, <?php echo htmlspecialchars($user_name); ?></span>
                <?php if($_SESSION['role'] === 'admin'): ?><a href="admin.php" class="btn btn-sm btn-outline">Dashboard</a><?php else: ?><a href="my_bookings.php" class="btn btn-sm btn-outline">My Bookings</a><?php endif; ?>
                <a href="logout.php" class="btn btn-sm btn-secondary">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-sm btn-primary">Login / Sign Up</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero">
        <h1>Where will you go next?</h1>
        <p>Book premium bus tickets across the country in seconds.</p>
    </div>

    <form class="search-box" method="GET">
        <input type="hidden" name="search" value="1">
        <select name="origin" required>
            <option value="">Leaving from...</option>
            <?php while($row = $origins->fetch_assoc()): ?>
                <option value="<?php echo htmlspecialchars($row['origin']); ?>"><?php echo htmlspecialchars($row['origin']); ?></option>
            <?php endwhile; ?>
        </select>
        <select name="destination" required>
            <option value="">Going to...</option>
            <?php while($row = $destinations->fetch_assoc()): ?>
                <option value="<?php echo htmlspecialchars($row['destination']); ?>"><?php echo htmlspecialchars($row['destination']); ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;"><i class="ph ph-magnifying-glass"></i> Search</button>
    </form>

    <div class="results">
        <?php if($schedules !== null): ?>
            <h2 style="margin-bottom: 1.5rem;">Available Rides</h2>
            <?php if($schedules->num_rows > 0): ?>
                <?php while($row = $schedules->fetch_assoc()): ?>
                    <div class="schedule-card">
                        <div>
                            <div class="time-info"><?php echo date('g:i A', strtotime($row['departure_time'])); ?> <i class="ph-bold ph-arrow-right" style="font-size:1rem; color:var(--text-muted); margin:0 10px;"></i> <?php echo date('g:i A', strtotime($row['arrival_time'])); ?></div>
                            <div style="color:var(--text-muted); margin-top:0.25rem;"><?php echo date('l, M jS, Y', strtotime($row['departure_time'])); ?></div>
                        </div>
                        <div style="text-align:center;">
                            <div class="bus-badge"><i class="ph-fill ph-bus"></i> <?php echo htmlspecialchars($row['bus_number']); ?></div>
                            <div style="margin-top:0.5rem; font-size:0.875rem; color: <?php echo $row['seats_left'] > 5 ? 'var(--success)' : 'var(--danger)'; ?>;">
                                <?php echo $row['seats_left']; ?> seats left
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div class="text-gradient" style="font-size:1.75rem; font-weight:700; margin-bottom:0.5rem;">$<?php echo number_format($row['base_fare'], 2); ?></div>
                            <?php if($row['seats_left'] > 0): ?>
                                <a href="book.php?schedule_id=<?php echo $row['schedule_id']; ?>" class="btn btn-primary">Select Seat</a>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>Sold Out</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="ph ph-calendar-x x-large"></i>
                    <p>No buses found for this route. Try another search.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
