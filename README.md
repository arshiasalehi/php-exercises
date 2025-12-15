# 📚 PHP Fundamentals Practice Suite

**PHP Fundamentals Practice Suite** is a multi-part backend-focused project that demonstrates core PHP, MySQL, security, and data-handling concepts through three structured exercises.  
Each exercise targets a different real-world scenario while sharing consistent best practices such as PDO usage, schema seeding, secure authentication, and clean Bootstrap-based UI.

Built with **PHP 8+, MySQL (PDO), Bootstrap, sessions, cookies, and secure server-side logic**.

---

## 🚀 Project Overview

This project is organized as **one cohesive suite** with **three independent exercises**, each focusing on a specific backend skill set:

1. **Library Management System**
2. **School Supplies Inventory Analytics**
3. **User Profile & Preferences System**

Each exercise includes:
- Database schema seed  
- Server-side logic  
- Styled UI output  
- Secure data handling

# 📊 Project Stats

| Metric               | Value                         |
|----------------------|-------------------------------|
| 🧑‍💻 Main Language     | PHP                           |
| 🗃️ Database           | MySQL 8+                      |
| 📁 Structure          | Minimal (single-page app)     |
| ⏳ Development Time   | ~1 day                        |

---

---

## 🧩 Exercises Breakdown

---

### 📖 Exercise 1 — Library Management System

A small CRUD-style system for managing books and borrowings.

**Features**
- Add books via **Bootstrap forms**
- Register borrowings and update availability status
- Store data using **PDO prepared statements**
- Tables:
  - `books`
  - `borrowings`
- Display:
  - Book availability (Available / Borrowed)
  - Borrowing status
- Styled Bootstrap table output
- Database schema + seed file included

**Concepts Covered**
- Form handling  
- Relational tables  
- PDO inserts & selects  
- Conditional UI rendering  

---

### 🏫 Exercise 2 — School Supplies Inventory

An analytics-focused exercise combining PHP arrays with database persistence.

**Features**
- Manage quarterly supply data using an **associative array**
- Compute:
  - Per-item totals  
  - Averages  
  - Rankings  
- Display ranked data in **Bootstrap tables**
- Sync array data into MySQL
- SQL query to fetch supplies where **all quarters ≥ 200**
- Schema seed included

**Concepts Covered**
- PHP arrays & loops  
- Aggregations (sum, average)  
- Sorting & ranking  
- Syncing in-memory data to database  
- SQL filtering logic  

---

### 👤 Exercise 3 — User Profile & Preferences

A secure authentication and personalization system.

**Features**
- User registration & login
- Password hashing (`password_hash`)
- Login throttling (basic rate-limiting)
- XSS-safe output escaping
- Session handling (login/logout)
- Member dashboard with preferences:
  - Font size  
  - Theme (light/dark)  
  - Language  
- Preferences saved in **cookies**
- Dynamic styling applied based on preferences
- Visit counter per session
- Schema seed included

**Concepts Covered**
- Authentication & sessions  
- Security (XSS, hashing, throttling)  
- Cookies & personalization  
- Secure output rendering  

---

## 💻 Tech Stack

## 🖥️ Backend
![PHP](https://img.shields.io/badge/PHP_8+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-00618A?style=for-the-badge&logo=mysql&logoColor=white)

- PHP 8+  
- MySQL with PDO  
- Prepared statements  
- Secure password hashing  

## 🎨 Frontend
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)

- Bootstrap forms & tables  
- Responsive layouts  
- Clean, readable UI  

---

## 🧠 Architecture Overview

### ⚙️ Application Logic
- Each exercise isolated by folder/module
- Shared database connection logic
- Secure form handling
- Server-side validation

### 🗄️ Data Layer
- MySQL schemas per exercise
- Seed files for instant setup
- PDO for all database access

### 🔒 Security Practices
- Prepared statements everywhere
- Password hashing
- XSS-safe output
- Session handling
- Login throttling
- Cookie-based preference isolation

---

## 📦 Project Structure
/
exercise1-library/
exercise2-supplies/
exercise3-user-profile/
config/
database/
public/
---

## 🛠️ Getting Started

### 📌 Prerequisites
- PHP 8+  
- MySQL installed locally  

### 🗄️ Database Setup
Each exercise includes its own schema seed.

Example:
```sh
mysql -u root -p < exercise1-library/database.sql
mysql -u root -p < exercise2-supplies/database.sql
mysql -u root -p < exercise3-user-profile/database.sql

📚 Skills Demonstrated
	•	PHP fundamentals
	•	Secure authentication
	•	PDO & MySQL
	•	Data analytics with PHP
	•	Cookies & sessions
	•	Bootstrap UI integration
	•	Real-world backend patterns

  ---

# 👥 Team Members

- [**Arshia Salehi**](https://github.com/arshiasalehi)
