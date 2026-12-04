# JobQuest

<p align="center">
  <img src="log.png" alt="JobQuest logo" width="180">
</p>

<p align="center">
  <strong>A web-based recruitment platform for applicants and employers.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=323330" alt="JavaScript">
  <img src="https://img.shields.io/badge/CSS-663399?style=for-the-badge&logo=css&logoColor=white" alt="CSS">
  <img src="https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white" alt="XAMPP">
</p>

<p align="center">
  <img src="https://img.shields.io/github/languages/top/Lemon-frog/JobQuest?style=flat-square" alt="Top language">
  <img src="https://img.shields.io/github/repo-size/Lemon-frog/JobQuest?style=flat-square" alt="Repository size">
  <img src="https://img.shields.io/github/last-commit/Lemon-frog/JobQuest?style=flat-square" alt="Last commit">
  <img src="https://img.shields.io/github/license/Lemon-frog/JobQuest?style=flat-square" alt="License">
  <img src="https://img.shields.io/badge/status-active-success?style=flat-square" alt="Project status">
</p>

## Overview

JobQuest is a role-based student application and applicant tracking platform built with PHP and MySQL. It gives employers a place to publish opportunities and review candidates, while applicants can maintain a resume and apply to available roles.

## Features

### Applicants

- Create an applicant account
- Sign in with role-aware authentication
- Upload and replace a PDF resume
- Browse and search available jobs
- View job details in modals
- Submit applications once per job
- Track application status

### Employers

- Create an employer account
- Publish job listings
- View candidate applications
- Download or open uploaded resumes
- Update application statuses:
  - `Pending`
  - `Under Review`
  - `Hired`

### Platform

- Secure password hashing with PHP's password utilities
- Session-based authentication and role enforcement
- PDO with prepared statements
- PDF resume validation, size limits, and MIME verification
- Responsive applicant and employer dashboards
- Flash notifications and duplicate-application prevention

## Tech Stack

| Technology | Purpose |
| --- | --- |
| PHP | Server-side application logic and sessions |
| MySQL / InnoDB | Relational database and foreign-key constraints |
| PDO | Secure database access |
| HTML / CSS | Interface structure and responsive styling |
| JavaScript | Search, modals, and asynchronous status updates |
| XAMPP | Local Apache and MySQL environment |

## Database Schema

The database includes three core tables:

- `users` — accounts, roles, password hashes, and resume paths
- `jobs` — employer-published job listings
- `applications` — applicant submissions and application statuses

The schema uses foreign keys and a unique applicant/job constraint to prevent duplicate applications.

## Getting Started

### Prerequisites

- XAMPP, or an equivalent Apache, PHP, and MySQL environment
- PHP 8.1 or newer
- MySQL 8 or MariaDB
- MySQL PDO extension enabled
- A modern web browser

### Installation

1. Clone the repository:

   ```bash
   git clone https://github.com/Lemon-frog/JobQuest.git
   ```

2. Move or copy the project into your XAMPP web directory:

   ```text
   C:\xampp\htdocs\JobQuest
   ```

3. Start **Apache** and **MySQL** from the XAMPP control panel.

4. Import `schema.sql` using phpMyAdmin:

   - Open `http://localhost/phpmyadmin`
   - Select **Import**
   - Choose `schema.sql`
   - Import the file

5. Open the application:

   ```text
   http://localhost/JobQuest/
   ```

## Database Configuration

The local defaults in `db.php` are configured for XAMPP:

```php
$dbHost = '127.0.0.1';
$dbName = 'jobquest';
$dbUser = 'root';
$dbPass = '';
```

Update these values in `db.php` if your local MySQL installation uses different credentials.

## Demo Accounts

The demo users are created by `schema.sql`:

| Role | Email | Password |
| --- | --- | --- |
| Employer | `employer@jobquest.test` | `password` |
| Applicant | `applicant@jobquest.test` | `password` |

## Resume Upload Requirements

- PDF format only
- Maximum size: 2 MB
- MIME type must be `application/pdf`
- Resume uploads are stored in `uploads/resumes/`

## Project Structure

```text
JobQuest/
├── app.js                  # UI interactions and API status updates
├── applicant_dashboard.php # Applicant job board and resume workflow
├── bg.jpg                  # Background asset
├── bg1.jpg                 # Background asset
├── db.php                  # Database connection and shared PHP functions
├── employer_dashboard.php  # Employer job posting and application review
├── index.php               # Login page
├── log.png                 # JobQuest logo
├── register.php            # Account registration
├── schema.sql              # Database schema and demo data
└── style.css               # Responsive application styles
```

## Security Notes

- Never expose real database passwords in source-controlled configuration.
- Do not use the demo credentials in production.
- Add environment-based database configuration before deployment.
- Configure appropriate PHP upload limits and production session settings.

## Contributing

Contributions are welcome.

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Open a pull request

## License

No license has been specified for this repository. Please contact the repository owner before using or distributing the project beyond personal or educational purposes.
