# Final Project Report: Bus Reservation System

---

## 1. Project Description
The **NexBus Reservation System** is a professional-grade database application designed for commercial bus fleet management. It provides a seamless interface for customers to book rides and for admins to manage the fleet, routes, and schedules. The system is built with a focus on visual excellence, data integrity, and complex business logic.

## 2. Technology Requirements

| Component | Technology |
| :--- | :--- |
| **Front-End** | **HTML5, CSS3, JavaScript (Vanilla)** |
| **Back-End** | **PHP 8.x** |
| **Database** | **MySQL (Relational)** |

---

## 3. Minimum Functional Requirements

### Record Viewing Operations
- **View All Records**: Accessible via the Admin Dashboard's "Recent Transactions" table and the "My Bookings" page for customers.
- **Navigate to First Record**: Dedicated button in the Admin Dashboard to immediately retrieve the oldest record in the database.
- **Navigate to Last Record**: Dedicated button in the Admin Dashboard to immediately retrieve the most recent record.
- **Search Functionality**: A live search bar on the dashboard allows filtering by passenger name, bus number, or route.

### DML Operations (From Front-End)
- **Insert**: Admins can add new buses, routes, and schedules. Customers generate new booking records via the checkout process.
- **Update**: Admins and customers can update booking statuses (e.g., cancelling a trip).
- **Delete**: Admins have full authority to remove buses, routes, or schedules from the system (with cascade safety).

### Application-Based Processing (Logical Feature)
- **Bill Generation & Discount Logic**: 
  - The system features a real-time **Fare Calculator**.
  - **10% Group Discount**: Automatically applied when 5 or more seats are selected.
  - **Dynamic Bill Breakdown**: Displays Subtotal, Discount, and Total Payable on the E-Ticket.

---

## 4. Schema Design (Table Structure)

The database utilizes a normalized relational structure:

### Table: `users`
Stores user credentials and roles (`admin`/`customer`).
### Table: `buses`
Stores the fleet registration numbers and physical seat capacities.
### Table: `routes`
Stores geographic paths (Origin/Destination) and base pricing.
### Table: `schedules`
Links a Bus and a Route to specific departure/arrival timestamps.
### Table: `bookings`
Stores individual seat reservations, transaction IDs, and status.

---

## 5. Front-End Design (Unique UI)

- **Aesthetics**: Glassmorphic panels, smooth CSS gradients, and Outfit typography.
- **Interactivity**: Dynamic 2D seat map selection and real-time JavaScript price updates.
- **Response**: Fully mobile-responsive layout using CSS Grid and Flexbox.

---

## 6. Source Code

*The complete source code is modularized as follows:*
- **Core Logic**: `index.php`, `book.php`, `checkout.php`
- **Admin Portal**: `admin.php`
- **Database Config**: `db_config.php`, `schema.sql`
- **Global Styles**: `style.css`

---

## 7. Output Screenshots

### A. Dashboard View (View All Records)
> [Insert Screenshot of the Admin Dashboard Table]

### B. Search & Navigation (First/Last Record)
> [Insert Screenshot of the Search Bar & Navigation Buttons in Action]

### C. Bill Generation (10% Discount Applied)
> [Insert Screenshot of the E-Ticket showing the price breakdown for 5 seats]

### D. Seat Selection Map
> [Insert Screenshot of the interactive bus seat selection grid]
