# Robotics Lab Management

## Overview

A PHP and MySQL-oriented web application for coordinating activity in a school robotics laboratory. The current repository includes login/logout pages, separate student and teacher dashboards, stock management, and a request workflow.

## Mission

Make robotics laboratory resources easier to organize, request, and manage for students and teachers.

## Goals

- Provide an authenticated entry point for lab users.
- Give students a way to submit lab or equipment requests.
- Give teachers a dashboard for reviewing and processing requests.
- Track laboratory stock and equipment availability.
- Keep request deadlines and status information visible.

## Technology

- PHP
- MySQL-compatible database (connection logic in `db.php`)
- HTML, CSS, and browser-side JavaScript as used by the pages

## Project structure

- `login.php`, `logout.php` — access flow
- `student_dashboard.php` — student view
- `teacher_dashboard.php` — teacher view
- `new_request.php`, `process_request.php` — request workflow
- `manage_stock.php` — inventory management
- `deadline.php` — deadline-related page
- `db.php` — database connection

## Local setup

1. Install XAMPP or another PHP/MySQL environment.
2. Place the project folder in the web root.
3. Create and configure the database used by `db.php`.
4. Start Apache and MySQL, then open the project through localhost.

## Development goals

Document the database schema, add server-side validation and role checks to every protected action, and test inventory updates to prevent inconsistent stock counts.
