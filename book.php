<?php
session_start();
require_once 'db_config.php';

if (!isset($_GET['schedule_id'])) {
    header("Location: index.php");
    exit;
}

$schedule_id = intval($_GET['schedule_id']);
$conn = getConnection();

$query = "
    SELECT s.id, s.departure_time, r.origin, r.destination, r.base_fare,
           b.bus_number, b.capacity
    FROM schedules s
    JOIN routes r ON s.route_id = r.id
    JOIN buses b ON s.bus_id = b.id
    WHERE s.id = $schedule_id
";
$sched = $conn->query($query)->fetch_assoc();

if (!$sched) die("Schedule not found.");

// Fetch occupied seats
$occupied = [];
$res = $conn->query("SELECT seat_number FROM bookings WHERE schedule_id = $schedule_id AND booking_status='confirmed'");
while($r = $res->fetch_assoc()) {
    $occupied[] = $r['seat_number'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Seat | NexBus</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="style.css" />
    <style>
        .page-wrapper { max-width: 1000px; margin: 3rem auto; padding: 0 2rem; display: grid; grid-template-columns: 1fr 350px; gap: 2rem; }
        .seat-map-container { background: var(--card-bg); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-small); text-align: center; }
        .bus-layout { display: grid; grid-template-columns: 1fr 1fr 40px 1fr 1fr; gap: 1rem; justify-content: center; max-width: 400px; margin: 2rem auto; align-items: center; }
        .seat { width: 50px; height: 50px; border-radius: 8px; border: 2px solid var(--border); display: flex; align-items: center; justify-content: center; font-weight: 600; cursor: pointer; transition: all 0.2s; color: var(--text-muted); font-size: 0.9rem; }
        .seat:not(.occupied):hover { border-color: var(--primary); color: var(--primary); }
        .seat.selected { background: var(--primary); color: white; border-color: var(--primary); }
        .seat.occupied { background: #fee2e2; border-color: #fca5a5; color: var(--danger); cursor: not-allowed; opacity: 0.7; }
        .driver { grid-column: 1 / -1; background: #e2e8f0; height: 40px; border-radius: 8px; margin-bottom: 2rem; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; letter-spacing: 0.1em; text-transform: uppercase; }
        .summary-card { background: var(--card-bg); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); height: fit-content; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px dashed var(--border); }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="brand"><i class="ph-fill ph-bus"></i><h2>NexBus</h2></div>
        <a href="index.php" class="btn btn-sm btn-outline">Back to Search</a>
    </div>

    <div class="page-wrapper">
        <div class="seat-map-container">
            <h2>Select Your Seat</h2>
            <p class="text-muted">Click on an available seat to select it.</p>
            
            <div class="bus-layout">
                <div class="driver">Front of Bus / Driver</div>
                <?php 
                for($i = 1; $i <= $sched['capacity']; $i++): 
                    $is_occ = in_array($i, $occupied);
                ?>
                    <div class="seat <?php echo $is_occ ? 'occupied' : ''; ?>" 
                         onclick="<?php echo $is_occ ? '' : "selectSeat($i)"; ?>" 
                         id="seat-<?php echo $i; ?>">
                        <?php echo $i; ?>
                    </div>
                    <?php 
                    // Add an empty div for the aisle after every 2nd seat in a row of 4
                    if($i % 2 == 0 && $i % 4 != 0) echo '<div class="aisle"></div>'; 
                endfor; 
                ?>
            </div>
            
            <div style="display:flex; justify-content:center; gap:2rem; margin-top:2rem; font-size:0.875rem;">
                <span style="display:flex; align-items:center; gap:0.5rem;"><div style="width:16px; height:16px; border:2px solid var(--border); border-radius:4px;"></div> Available</span>
                <span style="display:flex; align-items:center; gap:0.5rem;"><div style="width:16px; height:16px; background:var(--primary); border-radius:4px;"></div> Selected</span>
                <span style="display:flex; align-items:center; gap:0.5rem;"><div style="width:16px; height:16px; background:#fee2e2; border:2px solid #fca5a5; border-radius:4px;"></div> Occupied</span>
            </div>
        </div>
        
        <div class="summary-card">
            <h3 style="margin-bottom: 1.5rem;">Booking Summary</h3>
            <div class="summary-row">
                <span class="text-muted">Route</span>
                <span class="font-bold"><?php echo htmlspecialchars($sched['origin'] . ' to ' . $sched['destination']); ?></span>
            </div>
            <div class="summary-row">
                <span class="text-muted">Departure</span>
                <span class="font-bold"><?php echo date('M d, g:i A', strtotime($sched['departure_time'])); ?></span>
            </div>
            <div class="summary-row">
                <span class="text-muted">Selected Seats</span>
                <span class="font-bold text-gradient" id="display-seat">None</span>
            </div>
            <div id="discount-note" style="display:none; padding:0.5rem; background:#ecfdf5; color:#047857; border-radius:4px; font-size:0.8rem; margin-bottom:1rem;">
                <i class="ph-fill ph-tag"></i> 10% Group Discount Applied!
            </div>
            <div class="summary-row" style="border:none; margin-bottom:0; align-items:center;">
                <span style="font-size:1.25rem;">Total Fare</span>
                <span class="font-bold text-gradient" style="font-size:1.75rem;" id="display-fare">$0.00</span>
            </div>
            
            <form action="checkout.php" method="POST" style="margin-top: 2rem;">
                <input type="hidden" name="schedule_id" value="<?php echo $schedule_id; ?>">
                <input type="hidden" name="seat_numbers" id="input-seats" value="" required>
                <input type="hidden" name="total_fare" id="input-fare" value="0">
                
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <div style="padding:1rem; background:#fffbeb; color:#b45309; border:1px solid #fde68a; border-radius:8px; margin-bottom:1rem; font-size:0.875rem;">
                        <i class="ph-fill ph-warning-circle"></i> You must be logged in to book.
                    </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary" style="width:100%; padding:1rem; font-size:1.1rem;" id="checkout-btn" disabled>
                    Proceed to Checkout <i class="ph-bold ph-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        let selectedSeats = [];
        const baseFare = <?php echo $sched['base_fare']; ?>;
        const loggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        
        function selectSeat(seatNum) {
            const index = selectedSeats.indexOf(seatNum);
            if (index > -1) {
                selectedSeats.splice(index, 1);
                document.getElementById('seat-' + seatNum).classList.remove('selected');
            } else {
                if (selectedSeats.length >= 5) {
                    alert("Maximum 5 seats per booking for this demo.");
                    return;
                }
                selectedSeats.push(seatNum);
                document.getElementById('seat-' + seatNum).classList.add('selected');
            }
            
            updateSummary();
        }

        function updateSummary() {
            const count = selectedSeats.length;
            let total = count * baseFare;
            let hasDiscount = count >= 5;
            
            if (hasDiscount) {
                total = total * 0.9;
                document.getElementById('discount-note').style.display = 'block';
            } else {
                document.getElementById('discount-note').style.display = 'none';
            }
            
            document.getElementById('display-seat').innerText = count > 0 ? selectedSeats.join(', ') : 'None';
            document.getElementById('display-fare').innerText = '$' + total.toFixed(2);
            document.getElementById('input-seats').value = selectedSeats.join(',');
            document.getElementById('input-fare').value = total.toFixed(2);
            
            const btn = document.getElementById('checkout-btn');
            if (count > 0) {
                if (loggedIn) {
                    btn.removeAttribute('disabled');
                    btn.innerHTML = 'Proceed to Checkout <i class="ph-bold ph-arrow-right"></i>';
                } else {
                    btn.innerText = "Please Login to Continue";
                }
            } else {
                btn.setAttribute('disabled', 'true');
                btn.innerHTML = 'Select a Seat';
            }
        }
    </script>
</body>
</html>
