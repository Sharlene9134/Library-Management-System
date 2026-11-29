# 📚 Evergreen Library Management System

> **⚠️ PROJECT DISCLAIMER: VIBE CODED**  
> This project was "vibe coded" — meaning it was built rapidly with a heavy focus on aesthetics, UI/UX flow, and immediate functionality. While it includes proper security measures (like prepared statements and CSRF protection), it may not follow strict enterprise architectural patterns. It is intended for educational purposes, small-scale use, or as a foundation for future development. 

A modern, sleek, and fully functional Library Management System built with PHP and MySQL. It features a beautiful frosted-glass UI, deep emerald color palette, and a seamless user experience for tracking books, borrowers, staff, and transactions.

## ✨ Features

* **Dashboard:** Real-time statistics for total books, available books, borrowed books, overdue items, and total staff/borrowers. Includes a quick view of recent transactions and recently added books (last 7 days).
* **Transactions:** Create, edit, submit (complete), and cancel book borrowing transactions. Automatically calculates due dates and flags overdue books.
* **Book Management:** Add, edit, and delete books. Track book status (Available, Borrowed, Lost, Damaged) and dates added.
* **Borrower Management:** Manage borrower profiles (Name, Course, Section, Contact). Protects against deleting borrowers with active transactions.
* **Staff Management:** Manage staff accounts and designations. Protects against deleting staff tied to transaction history.
* **Reports & Archives:** Filter transactions by date range and status. Features a "Print/Export to PDF" mode. Archived (Completed/Cancelled) transactions can be restored if mistakes were made.
* **User Authentication:** Role-based access control (Admin vs. Staff), secure login, and an admin panel to manage system users.

## 🎨 Design System

The UI uses a custom design system based on CSS Variables:
* **Primary Color:** Deep Emerald Green (`#064e3b`)
* **Accent Color:** Mint Green (`#10b981`)
* **Surfaces:** Clean white cards with floating shadows and a "glassmorphism" login screen.
* **Typography:** Segoe UI / Roboto.

## 🛠️ Built With

* **Backend:** PHP (Vanilla)
* **Database:** MySQL / MariaDB
* **Frontend:** HTML5, CSS3 (Custom Grid & Flexbox), Vanilla JavaScript
* **Icons:** Unicode / Emojis

## 🚀 Installation & Setup

1. **Move the folder** to your local server directory (e.g., `C:\xampp\htdocs\Library`).
2. **Set up the Database:**
   * Open phpMyAdmin.
   * Create a new database named `library_management_system`.
   * Import the provided `.sql` file (or copy/paste the SQL schema provided in the setup guide).
3. **Configure Database Connection:**
   * Open `conn.php`.
   * Update the `$username`, `$password`, and `$dbname` variables to match your local setup.
4. **Run the System:**
   * Open your browser and go to `http://localhost/Library/login2.php`.
   * **Default Admin Login:** Username: `admin` | Password: `admin123`

## 📂 Project Structure

```text
Library/
│
├── css/
│   └── style.css         # Main stylesheet & design tokens
├── image/
│   └── bg.png            # Login background image
├── js/
│   └── script.js         # (Optional) Global scripts
│
├── conn.php              # Database connection
├── login2.php            # Login page (Glassmorphism UI)
├── dashboard.php         # Main overview
├── transaction.php       # Active borrow/return tracking
├── books.php             # Book inventory
├── borrower.php          # Borrower directory
├── staff.php             # Staff directory
├── reports.php           # Filterable transaction reports
├── archives.php          # Historical transactions
└── admindisplay.php      # User Management (Admin only)
