# Library Management System — LibraryMS

A full-stack library management web application built with **PHP**, **MySQL**, **Bootstrap 5**, and **Vanilla JavaScript**.

---

## Features

| Module | What it does |
|--------|-------------|
| **Auth** | Login, register, forgot/reset password, role-based redirect |
| **Admin Dashboard** | Stats overview, monthly transaction charts, books by category chart, recent transactions |
| **Books** | Add, edit, delete books — ISBN, author, category, copies tracking |
| **Members** | Add, edit, delete members — membership type, status, expiry |
| **Transactions** | Issue books, return books, automatic fine calculation (10 ETB/day overdue) |
| **Borrow Requests** | Members request books, admin approves or rejects with notes |
| **Purchase Requests** | Users request to buy books, admin responds |
| **Fines** | Track unpaid fines, mark as paid |
| **Reports** | Monthly trends chart, top borrowed books, most active members, overdue list, **CSV export** |
| **User Management** | Add/edit/delete librarian accounts |
| **Profile** | Edit name, email, change password |

---

## Security

- Passwords hashed with **bcrypt** (`password_hash` / `password_verify`)
- PDO with prepared statements (no SQL injection)
- Role-based access control (`admin` / `librarian`)
- Session cookie hardening (`httponly`, `samesite=Strict`)
- Password reset via secure email token

---

## Setup

### Requirements
- XAMPP (Apache + MySQL + PHP 7.4+)

### 1. Copy project
```
c:\xampp\htdocs\library-management-system\
```

### 2. Start XAMPP
Start **Apache** and **MySQL** in XAMPP Control Panel.

### 3. Import database (optional)
The system **auto-creates** the database and tables on first visit.

Or import manually via phpMyAdmin:
- Create database: `library_management`
- Import: `database/TEDDIO.sql`

### 4. Open in browser
```
http://localhost/library-management-system/
```

---

## Default Login

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@library.com` | `Admin@Library1` |

> **Change this password immediately** after first login via the Profile page.

To create librarian accounts, login as admin and use **User Management**.

---

## Project Structure

```
library-management-system/
├── config/
│   ├── database.php       ← PDO connection, auto-setup tables, singleton
│   └── session.php        ← Session helpers, auth functions, BASE_URL
├── models/
│   ├── Book.php
│   ├── Member.php
│   ├── Transaction.php    ← Issue, return, fine calculation (10 ETB/day)
│   └── User.php
├── admin/
│   ├── dashboard.php      ← Stats, charts, recent transactions
│   ├── books.php          ← Book management
│   ├── users.php          ← Staff account management
│   ├── borrow_requests.php
│   ├── purchase_requests.php
│   ├── fines.php
│   └── reports.php        ← Analytics + CSV export
├── user/
│   ├── dashboard.php      ← User home
│   ├── books.php          ← Browse all books
│   ├── my_books.php       ← Issued books + return
│   ├── borrow_request.php ← Request to borrow
│   ├── my_requests.php    ← My borrow/purchase requests
│   └── profile.php        ← Edit profile
├── actions/               ← All POST handlers (issue, return, login, etc.)
├── includes/              ← header.php, footer.php, navbar.php
├── assets/                ← CSS, JS
├── database/
│   └── TEDDIO.sql         ← Full schema + default admin
├── login.php
├── register.php
├── forgot_password.php
└── reset_password.php
```

---

## Fine Policy

- **Rate:** 10 ETB per day overdue
- Fines are calculated automatically on book return
- Admin can mark fines as paid from the Fines page

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, Bootstrap 5.3, Bootstrap Icons, Vanilla JS |
| Charts | Chart.js 4 |
| Backend | PHP 7.4+ (OOP, PDO) |
| Database | MySQL 5.7+ / MariaDB |
| Server | Apache (XAMPP) |
| Currency | Ethiopian Birr (ETB) |
