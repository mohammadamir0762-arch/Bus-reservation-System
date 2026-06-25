<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['schedule_id']) || !isset($_POST['seat_numbers'])) {
    header("Location: index.php");
    exit;
}

$conn = getConnection();
$schedule_id = intval($_POST['schedule_id']);
$seat_numbers_raw = $_POST['seat_numbers'];
$seat_array = explode(',', $seat_numbers_raw);
$total_fare = floatval($_POST['total_fare']);
$user_id = $_SESSION['user_id'];

// Calculate per-seat fare (preserving the total correctly)
$seat_count = count($seat_array);
$base_fare_query = $conn->query("SELECT r.base_fare FROM schedules s JOIN routes r ON s.route_id = r.id WHERE s.id = $schedule_id");
$base_fare = $base_fare_query->fetch_assoc()['base_fare'];

$subtotal = $base_fare * $seat_count;
$discount = $subtotal - $total_fare;
$fare_per_seat = $total_fare / $seat_count;

// Mock Payment processing logic
$success = true;
$error = '';
$booking_ids = [];

$conn->begin_transaction();
try {
    $stmt = $conn->prepare("INSERT INTO bookings (user_id, schedule_id, seat_number, total_fare, booking_status) VALUES (?, ?, ?, ?, 'confirmed')");
    foreach ($seat_array as $sn) {
        $sn_val = intval($sn);
        $stmt->bind_param("iiid", $user_id, $schedule_id, $sn_val, $fare_per_seat);
        if (!$stmt->execute()) {
            throw new Exception("Seat $sn_val is already taken!");
        }
        $booking_ids[] = $conn->insert_id;
    }
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $success = false;
    $error = $e->getMessage();
}
if(isset($stmt)) $stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | NexBus</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .checkout-container { max-width: 600px; margin: 4rem auto; background: var(--card-bg); padding: 3rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); text-align: center; }
        .success-icon { font-size: 5rem; color: var(--success); margin-bottom: 1rem; animation: popIn 0.5s ease-out forwards; }
        .error-icon { font-size: 5rem; color: var(--danger); margin-bottom: 1rem; }
        @keyframes popIn { 0% { transform: scale(0); } 80% { transform: scale(1.1); } 100% { transform: scale(1); } }
        .ticket-box { border: 2px dashed var(--border); border-radius: var(--radius-md); padding: 2rem; margin: 2rem 0; background: #f8fafc; text-align: left; position: relative; }
        .ticket-box::before, .ticket-box::after { content:''; position:absolute; top:50%; width:20px; height:20px; background:var(--bg-color); border-radius:50%; transform:translateY(-50%); }
        .ticket-box::before { left:-10px; border-right:2px dashed var(--border); }
        .ticket-box::after { right:-10px; border-left:2px dashed var(--border); }
        .t-row { display: flex; justify-content: space-between; margin-bottom: 1rem; }
        .t-label { color: var(--text-muted); font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .t-val { font-weight: 700; font-size: 1.125rem; }
    </style>
</head>
<body>
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <div class="checkout-container">
        <?php if($success): ?>
            <i class="ph-fill ph-check-circle success-icon"></i>
            <h1>Payment Successful!</h1>
            <p class="text-muted">Your seat has been secured. We've sent a copy of your E-Ticket to your email.</p>
            
            <div class="ticket-box">
                <div class="t-row">
                    <div>
                        <div class="t-label">Passenger</div>
                        <div class="t-val"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="t-label">Booking Refs</div>
                        <div class="t-val text-gradient">#NX-<?php echo implode(', #NX-', array_map(function($id){ return str_pad($id, 4, '0', STR_PAD_LEFT); }, $booking_ids)); ?></div>
                    </div>
                </div>
                <div class="t-row" style="margin-top:1.5rem; border-top:1px solid var(--border); padding-top:1.5rem;">
                    <div>
                        <div class="t-label">Subtotal (<?php echo $seat_count; ?> Seats)</div>
                        <div class="t-val">$<?php echo number_format($subtotal, 2); ?></div>
                    </div>
                    <?php if($discount > 0): ?>
                    <div style="text-align:right;">
                        <div class="t-label">Group Discount (10%)</div>
                        <div class="t-val" style="color:var(--success);">- $<?php echo number_format($discount, 2); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="t-row" style="margin-top:1rem; border-top:2px solid var(--text-main); padding-top:1rem;">
                    <div>
                        <div class="t-label" style="color:var(--text-main); font-weight:700;">Total Payable</div>
                        <div class="t-val" style="font-size:1.5rem; color:var(--primary);">$<?php echo number_format($total_fare, 2); ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="t-label">Seats</div>
                        <div class="t-val"><?php echo implode(', ', $seat_array); ?></div>
                    </div>
                </div>
            </div>
            
            <button class="btn btn-primary" onclick="window.print()" style="margin-right:1rem;"><i class="ph ph-printer"></i> Print / Download PDF</button>
            <a href="index.php" class="btn btn-outline">Back to Home</a>
            
        <?php else: ?>
            <i class="ph-fill ph-x-circle error-icon"></i>
            <h1>Booking Failed</h1>
            <p style="color:var(--danger); margin: 1rem 0;"><?php echo htmlspecialchars($error); ?></p>
            <a href="index.php" class="btn btn-primary">Search Again</a>
        <?php endif; ?>
    </div>
</body>
</html>
