# Bus Reservation System (Database Application)

## Project Overview
A web-based bus reservation system implemented with PHP + MySQL (backend) and HTML/CSS/JavaScript (frontend). It includes full CRUD operations, search, record navigation (first/last), and fare processing logic.

## Technology Stack
- Front-End: HTML, CSS, JavaScript
- Back-End: PHP
- Database: MySQL

## Functional Requirements Implemented
1. View all records
2. Navigate to first record
3. Navigate to last record
4. Search records (passenger name, bus number, route)
5. Insert record
6. Update record
7. Delete record
8. Application logic: fare calculation with discount
   - If seats >= 5 then apply 10% discount on subtotal
   - `total_fare` = `seats * fare_per_seat` - discount

## Setup Instructions
1. Import database script:
   - `mysql -u root -p < schema.sql`
2. Copy `db_config.example.php` to `db_config.php`.
3. Update `db_config.php` with your MySQL credentials.
4. Copy project files to your web server root (e.g., `htdocs/bus_reservation`).
5. Open browser: `http://localhost/bus_reservation/index.php`

## File Structure
- `schema.sql` - MySQL schema and sample data
- `db_config.example.php` - sample database connection settings
- `index.php` - main app with CRUD + search + calculation
- `style.css` - UI styling
- `README.md` - this documentation

## Schema and ER
`bus_reservations` table fields:
- `id` INT PK
- `passenger_name` VARCHAR(100)
- `bus_number` VARCHAR(20)
- `route` VARCHAR(100)
- `travel_date` DATE
- `seats` INT
- `fare_per_seat` DECIMAL(10,2)
- `discount` DECIMAL(10,2)
- `total_fare` DECIMAL(10,2)
- `created_at` TIMESTAMP

## Front-End Design
Unique responsive UI with controls for:
- Search bar
- First/Last record buttons
- Add/Edit form and action buttons
- Real-time fare calculations using JS

## Verification / Output Screenshots
Take screenshots of the following screens to include in your report:
- Main listing with sample data
- Search result
- First record / Last record navigation
- Add new reservation
- Update reservation
- Delete confirmation

## Notes
- Make sure `display_errors` is on for easier debugging in development environment.
- For production, protect database credentials and apply secure authentication.
