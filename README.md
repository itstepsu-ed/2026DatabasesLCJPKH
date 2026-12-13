# Work Term Management System

## Setup Instructions (XAMPP)

- Install and open XAMPP.
- Start Apache and MySQL.
- Copy the `2026DatabasesLCJPKH` folder into `C:\xampp\htdocs`.
- Open a PowerShell terminal in the project folder.
- Run the following commands:

  ```
  C:\xampp\php\php.exe setup.php
  C:\xampp\php\php.exe setup_users.php
  ```

- When prompted for the database password, press Enter if using XAMPP's default blank password.
- Open the website in your browser:

  `http://localhost/2026DatabasesLCJPKH/databaselogin.php`

## Login Credentials

| Account | Username | Password |
|---|---|---|
| Student | student | Demo123! |
| Employer | employer | Demo123! |
| Coordinator | coordinator | Demo123! |

## Notes

- The project assumes the default XAMPP database configuration (root user with no password).
- If a different database password is configured, update `includes/connection.php` locally.
