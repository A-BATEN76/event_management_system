
# Event Management System

## Project Overview

Event Management System is a web-based application that allows users to browse upcoming events and book tickets or seats. Admins can manage events and handle booking requests.

## Features

### User
- User Registration
- Email OTP Verification
- Secure Login and Logout
- Browse Available Events
- View Event Details
- Book Events
- View My Bookings

### Admin
- Admin Login
- Admin Dashboard
- Add New Events
- Edit Events
- Delete Events
- Manage Bookings
- Approve or Cancel Bookings

### Security
- Password Hashing
- Prepared SQL Statements
- CSRF Protection
- Session Security
- Login Attempt Limiting
- Account Lockout
- Email Verification

## Technologies Used

- HTML
- CSS
- PHP
- JavaScript
- MySQL
- AJAX
- PHPMailer
- XAMPP

## Project Requirements

- XAMPP
- PHP
- MySQL
- Composer

## Installation Guide

### 1. Clone the Repository

```bash
git clone https://github.com/A-BATEN76/event_management_system.git
```

### 2. Move Project Folder

Move the project folder into:

`C:\xampp\htdocs\`

### 3. Create Database

Open phpMyAdmin:

`http://localhost/phpmyadmin`

Create a database named:

`event_management_db`

### 4. Import Database

Import the provided `database.sql` file into the database.

### 5. Configure Database

Create your local configuration file:

`config/database.php`

Use `config/database.example.php` as a reference and enter your local database credentials.

### 6. Configure Email

Create:

`config/mail_config.php`

Use `config/mail_config.example.php` as a reference and configure your SMTP credentials.

### 7. Install Dependencies

Open Git Bash inside the project folder and run:

```bash
composer install
```

### 8. Run the Project

Open your browser:

`http://localhost/event_management_system/`

## Database Tables

- users
- events
- bookings

## Repository

https://github.com/A-BATEN76/event_management_system

## Author

Event Management System Project
