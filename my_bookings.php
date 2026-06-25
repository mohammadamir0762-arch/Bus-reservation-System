<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db_config.php';
$conn = getConnection();
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'];

// Allow cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $id = intval($_POST['booking_id']);
    // Ensure the booking belongs to the current user for security
    $check = $conn->query("SELECT user_id FROM bookings WHERE id=$id")->fetch_assoc();
    if($check && $check['user_id'] == $user_id) {
        $conn->query("UPDATE bookings SET booking_status='cancelled' WHERE id=$id");
    }
    header("Location: my_bookings.php?msg=cancelled");
    exit;
}

$query = "
    SELECT b.id, b.seat_number, b.total_fare, b.booking_status, b.created_at,
           r.origin, r.destination, s.departure_time, bus.bus_number
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN routes r ON s.route_id = r.id
    JOIN buses bus ON s.bus_id = bus.id
    WHERE b.user_id = $user_id AND b.booking_status = 'confirmed'
    ORDER BY b.created_at DESC
";
$bookings = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | NexBus</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .page-wrapper { max-width: 1000px; margin: 3rem auto; padding: 0 2rem; }
        .b-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; box-shadow: var(--shadow-sm); }
        .b-time { font-size: 1.25rem; font-weight: 700; color: var(--text-main); }
        .status-badge { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem 0.75rem; border-radius: 999px; font-size: 0.875rem; font-weight: 600; }
        .status-confirmed { background: #ecfdf5; color: var(--success); }
        .status-cancelled { background: #fef2f2; color: var(--danger); }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="brand"><i class="ph-fill ph-bus"></i><h2>NexBus</h2></div>
        <div>
            <span style="margin-right:1rem;">Hello, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="index.php" class="btn btn-sm btn-outline">Search Rides</a>
            <a href="logout.php" class="btn btn-sm btn-secondary" style="margin-left: 0.5rem;">Logout</a>
        </div>
    </div>

    <div class="page-wrapper">
        <h2 style="margin-bottom: 2rem;">My Travel Itineraries</h2>
        
        <?php if(isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
            <div style="background:var(--card-bg); color:var(--danger); padding:1rem; border-radius:8px; border:1px solid #fca5a5; margin-bottom:1.5rem; display:flex; align-items:center; gap:0.5rem;">
                <i class="ph-fill ph-check-circle"></i> Booking successfully cancelled.
            </div>
        <?php endif; ?>

        <?php if($bookings->num_rows > 0): ?>
            <?php while($row = $bookings->fetch_assoc()): ?>
                <div class="b-card">
                    <div>
                        <div style="font-size:0.875rem; color:var(--text-muted); margin-bottom:0.25rem;">Ref: #NX-<?php echo str_pad($row['id'], 6, '0', STR_PAD_LEFT); ?></div>
                        <div class="b-time"><?php echo htmlspecialchars($row['origin'] . ' ➔ ' . $row['destination']); ?></div>
                        <div style="color:var(--text-muted); margin-top:0.25rem;"><i class="ph ph-calendar"></i> <?php echo date('D, M jS, Y \a\t g:i A', strtotime($row['departure_time'])); ?></div>
                    </div>
                    
                    <div style="text-align:center;">
                        <span class="seat-badge" style="font-size:1rem; padding:0.5rem 1rem;">Seat <?php echo $row['seat_number']; ?></span>
                        <div style="margin-top:0.5rem; font-weight:600;">$<?php echo number_format($row['total_fare'], 2); ?></div>
                    </div>
                    
                    <div style="text-align:right;">
                        <?php if($row['booking_status'] === 'confirmed'): ?>
                            <div class="status-badge status-confirmed" style="margin-bottom:0.5rem;"><i class="ph-fill ph-check-circle"></i> Confirmed</div>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this trip?');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger); border-color:var(--danger); width:100%; margin-top:0.5rem;">Cancel Trip</button>
                            </form>
                        <?php else: ?>
                            <div class="status-badge status-cancelled"><i class="ph-fill ph-x-circle"></i> Cancelled</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="ph ph-ticket x-large"></i>
                <p>You haven't booked any trips yet.</p>
                <a href="index.php" class="btn btn-primary" style="margin-top:1rem;">Find a Ride</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
