<?php
require_once 'db_config.php';
$conn = getConnection();

// 1. Seed Admin User
$adminPass = password_hash('admin123', PASSWORD_BCRYPT);
$conn->query("INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES ('System Admin', 'admin@nexbus.com', '$adminPass', 'admin')");

// Seed Customer
$custPass = password_hash('cust123', PASSWORD_BCRYPT);
$conn->query("INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES ('John Doe', 'john@example.com', '$custPass', 'customer')");

// 2. Seed Buses
$conn->query("INSERT IGNORE INTO buses (bus_number, capacity) VALUES ('NX-100', 28)");
$conn->query("INSERT IGNORE INTO buses (bus_number, capacity) VALUES ('NX-200', 40)");

// 3. Seed Routes
$conn->query("INSERT IGNORE INTO routes (origin, destination, base_fare) VALUES ('New York', 'Boston', 45.00)");
$conn->query("INSERT IGNORE INTO routes (origin, destination, base_fare) VALUES ('Los Angeles', 'San Francisco', 60.00)");

// 4. Seed Schedules (Assuming the IDs match 1 and 2 for simplicity of seeding)
$conn->query("INSERT IGNORE INTO schedules (bus_id, route_id, departure_time, arrival_time) VALUES (1, 1, '2026-05-01 08:00:00', '2026-05-01 12:30:00')");
$conn->query("INSERT IGNORE INTO schedules (bus_id, route_id, departure_time, arrival_time) VALUES (2, 2, '2026-05-02 09:00:00', '2026-05-02 15:00:00')");

echo "Database seeded successfully. You can login with admin@nexbus.com / admin123";
?>
