# Absence Management System (Gestion d'Absence)

A comprehensive web-based absence management system for educational institutions.

## Features

- **Role-based access control**: Admin, Teacher (Enseignant), and Student (Étudiant) roles
- **Admin Dashboard**: Manage users, students, absences, and specializations (filieres)
- **Teacher Interface**: Record and manage student absences, view statistics
- **Student Interface**: View personal absence records
- **Notification System**: In-app notifications for users
- **Data Export**: Export student and absence data
- **Secure Authentication**: Password hashing, remember-me functionality, IP blocking, CAPTCHA
- **Activity Logging**: Track all user actions and login attempts

## Project Structure

```
├── backend/                    # Backend logic and configuration
│   ├── config/                # Database configuration
│   ├── includes/              # PHP classes and utilities
│   │   ├── AbsenceManager.php
│   │   ├── EtudiantManager.php
│   │   ├── StructurePedagogique.php
│   │   └── auth_helper.php
│   ├── database/              # Database schema and migrations
│   └── tools/                 # Utility scripts
├── frontend/                   # Frontend views and assets
│   ├── assets/                # CSS and JavaScript
│   │   ├── css/
│   │   └── js/
│   └── views/                 # PHP view files
│       ├── account/           # User account pages
│       ├── admin/             # Admin dashboard
│       ├── enseignant/        # Teacher pages
│       └── etudiant/          # Student pages
├── index.php                  # Login entry point
├── login.php                  # Login handler
└── logout.php                 # Logout handler
```

## Installation

### Requirements

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx web server

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd Gestion-d-Absence-main
   ```

2. **Create database**
   ```bash
   mysql -u root -p < backend/database/gestion_absences.sql
   ```

3. **Configure database connection**
   - Edit `backend/config/db.php`
   - Set your database credentials (host, database name, username, password)

4. **Set up web server**
   - Point your web root to the project directory
   - Ensure PHP is installed and configured

5. **Access the application**
   - Open `http://localhost/Gestion-d-Absence-main/index.php` in your browser

## Default Credentials

| Role | Login | Password |
|------|-------|----------|
| Admin | admin | admin123 |
| Teacher | prof1 | prof123 |
| Student | etud1 | etud123 |

> Note: Change default credentials after first login

## Usage

### Admin
- Dashboard with statistics
- Manage users and students
- Track absence records
- Manage specializations (filieres)
- View system logs

### Teacher
- Record student absences
- View absence statistics
- Manage student lists
- Process absence requests

### Student
- View personal absence records
- Submit requests related to absences

## Database Schema

The system uses the following main tables:
- `utilisateurs` - User accounts
- `etudiants` - Student information
- `enseignants` - Teacher information
- `absences` - Absence records
- `filieres` - Academic specializations
- `logs_connexions` - Login activity logs
- `notifications` - User notifications

## Security Features

- Secure password hashing (bcrypt)
- Session management with timeout
- IP-based login blocking after failed attempts
- CAPTCHA verification
- SQL injection protection with prepared statements
- XSS protection

## License

Proprietary - Educational Project

## Contact

For questions or support, please contact the development team.
