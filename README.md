# Academia de San Martin - Multifunctional Classroom Management Tool

A comprehensive classroom management system built with PHP, featuring student dashboards, grade management, attendance tracking, and SMS notifications.

## Project Structure

```
testing-app/
├── admin/                      # Admin dashboard pages
├── assets/                     # Static assets
│   ├── css/                   # Stylesheets
│   ├── js/                    # JavaScript files
│   └── images/                # Images and logos
├── auth/                      # Authentication middleware
├── config/                    # Configuration files
├── database/                  # Database schemas and migrations
├── twilio-php/               # Twilio SDK for SMS functionality
├── uploads/                  # File uploads directory
├── admin-dashboard.php       # Admin dashboard
├── adviser-functions.php     # Adviser-specific functions
├── home.php                  # Landing page
├── index.php                 # Main entry point
├── login.php                 # Login page
├── logout.php                # Logout handler
├── messenger.php             # Internal messaging system
├── sms-config.php           # SMS configuration
├── sms-functions.php        # SMS functionality
├── sms-interface.php        # SMS management interface
├── student-dashboard.php    # Student dashboard (main)
├── teacher-dashboard.php    # Teacher dashboard
├── teacher-notifications.php # Teacher notifications
├── view-package.php         # Grade package viewer
└── workflow-rules.php       # Business logic rules
```

## Features

- **Student Dashboard**: View grades, attendance, notifications, and settings
- **Teacher Dashboard**: Manage grades, attendance, and student records
- **Admin Dashboard**: System administration and user management
- **SMS Integration**: Twilio-powered SMS notifications
- **Mobile Responsive**: Optimized for mobile devices
- **Grade Management**: Quarter-based grading system with approval workflow
- **Attendance Tracking**: Real-time attendance monitoring
- **Internal Messaging**: Communication between users

## Database Setup

1. Import `database/schema.sql` for basic structure
2. Run `database/unified-migration.sql` for additional features
3. Use `database/complete-migration.sql` for full feature set

## Configuration

- Update `config/database.php` with your database credentials
- Configure SMS settings in `sms-config.php`
- Use `config/database-hostinger.php` template for Hostinger deployment

## Mobile Responsiveness

The system includes dedicated mobile-responsive CSS and JavaScript:
- `assets/css/mobile-responsive.css`
- `assets/js/mobile-responsive.js`

## Security Features

- Session-based authentication
- Role-based access control (Student, Teacher, Admin)
- SQL injection protection via PDO
- Input validation and sanitization

## Recent Updates

- Cleaned up duplicate files and code
- Improved mobile responsiveness
- Fixed SMS interface authentication
- Standardized container styling across all pages
- Removed unused functions and redundant code
