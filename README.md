# ParkSense - Intelligent Parking Management System

A complete, functional web-based parking management system built with PHP, MySQL, HTML, Tailwind CSS, and JavaScript. Designed for parking operators and staff to manage parking operations efficiently.

## Features

### Core Functionality
- **Authentication & Authorization**: Role-based access control (Admin, Manager, Staff)
- **Parking Zones Management**: Create, edit, and manage parking zones
- **Parking Spaces Management**: Manage parking spaces with different types (Regular, VIP, Motorcycle, EV, PWD)
- **Vehicle Management**: Register and manage vehicles with complete information
- **Parking Entry**: Process vehicle entry with ticket generation and QR codes
- **Parking Exit**: Process vehicle exit with automatic fee calculation
- **Parking Map**: Visual representation of parking spaces with real-time status
- **Reservations**: Reserve parking spaces for specific time periods
- **Payments**: Track and manage all payment transactions
- **Analytics**: View parking statistics, revenue charts, and occupancy data
- **User Management**: Manage system users and permissions
- **Notifications**: System notifications and alerts
- **Activity Logs**: Track all system activities
- **System Settings**: Configure system-wide settings

### Key Highlights
- Real-time parking availability tracking
- Automatic parking fee calculation based on vehicle type and duration
- QR code generation for parking tickets
- Responsive design for desktop, tablet, and mobile
- Dark-themed professional interface
- MySQL data persistence (no fake data)
- Role-based access control
- Activity logging and audit trail

## Technology Stack

- **Frontend**: HTML5, Tailwind CSS, Vanilla JavaScript
- **Backend**: PHP 8+
- **Database**: MySQL with PDO
- **Development Environment**: XAMPP (Apache, MySQL, phpMyAdmin)

## Requirements

- XAMPP with Apache and MySQL
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Modern web browser (Chrome, Firefox, Edge, Safari)

## Installation

### 1. Install XAMPP

Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)

### 2. Start Apache and MySQL

- Open XAMPP Control Panel
- Start Apache server
- Start MySQL server

### 3. Setup Project Files

Place the ParkSense project folder in:

```
C:\xampp\htdocs\parksense\
```

### 4. Create Database

Open phpMyAdmin (http://localhost/phpmyadmin) and:

1. Click on "New" to create a new database
2. Name the database: `parksense`
3. Click "Create"

### 5. Import Database Schema

1. Select the `parksense` database
2. Click on "Import" tab
3. Choose the file: `database/parksense.sql`
4. Click "Go" to import

This will create all necessary tables.

### 6. Configure Database Connection

Open `config/database.php` and verify the database settings:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'parksense');
define('DB_USER', 'root');
define('DB_PASS', '');
```

If you have a MySQL password, update the `DB_PASS` constant.

### 7. Access the Application

Open your web browser and navigate to:

```
http://localhost/parksense/
```

## Project Structure

```
parksense/
│
├── index.php                    # Redirects to login or dashboard
├── login.php                    # Login page
├── register.php                 # Registration page
├── logout.php                   # Logout handler
├── dashboard.php                # Main dashboard
│
├── config/
│   └── database.php             # Database connection configuration
│
├── includes/
│   ├── auth.php                 # Authentication functions
│   ├── header.php               # Header and sidebar component
│   ├── footer.php               # Footer component
│   └── functions.php           # Helper functions
│
├── admin/
│   ├── users.php                # User management
│   ├── zones.php                # Parking zones management
│   ├── spaces.php               # Parking spaces management
│   ├── rates.php                # Parking rates management
│   └── settings.php             # System settings
│
├── parking/
│   ├── map.php                  # Parking map visualization
│   ├── entry.php                # Vehicle entry processing
│   ├── exit.php                 # Vehicle exit processing
│   ├── sessions.php             # Parking sessions list
│   ├── ticket.php               # Parking ticket display
│   └── receipt.php              # Payment receipt display
│
├── vehicles/
│   ├── index.php                # Vehicle list
│   ├── create.php               # Vehicle registration
│   ├── edit.php                 # Vehicle editing
│   └── view.php                 # Vehicle details
│
├── reservations/
│   ├── index.php                # Reservations list
│   ├── create.php               # Create reservation
│   └── view.php                 # Reservation details
│
├── payments/
│   └── index.php                # Payments list
│
├── analytics/
│   └── index.php                # Analytics dashboard
│
├── notifications/
│   └── index.php                # Notifications list
│
├── activity/
│   └── index.php                # Activity logs
│
├── api/
│   ├── get_available_spaces.php # API for available spaces
│   ├── get_space_info.php       # API for space information
│   └── lookup_ticket.php        # API for ticket lookup
│
├── assets/
│   ├── css/                     # Custom CSS files
│   ├── js/                      # Custom JavaScript files
│   └── images/                  # Image assets
│
└── database/
    └── parksense.sql            # Database schema
```

## Database Schema

The system uses the following tables:

- **users**: System users with roles and permissions
- **parking_zones**: Parking zone definitions
- **parking_spaces**: Individual parking spaces with status
- **parking_rates**: Parking fee rates by vehicle type
- **vehicles**: Registered vehicle information
- **parking_sessions**: Parking session records
- **payments**: Payment transaction records
- **reservations**: Parking space reservations
- **notifications**: System notifications
- **activity_logs**: Activity tracking
- **settings**: System configuration settings

## User Roles and Permissions

### Admin
- Full access to all features
- User management
- System settings
- All Manager and Staff permissions

### Manager
- Parking zones and spaces management
- Parking rates configuration
- Vehicle management
- Parking sessions management
- Reservations management
- Payments viewing
- Analytics access
- Staff viewing

### Staff
- Vehicle registration
- Parking entry processing
- Parking exit processing
- Parking map viewing
- Active sessions viewing
- Vehicle information viewing
- Notifications viewing

## Parking Fee Calculation

Fees are calculated based on:

1. **Base Rate**: Initial charge for parking
2. **Additional Hour Rate**: Hourly charge after grace period
3. **Grace Period**: Free parking duration (default: 15 minutes)

Formula:
```
If duration ≤ grace period:
    Fee = ₱0
Else:
    Fee = Base Rate + (Additional Hours × Hourly Rate)
```

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared SQL statements to prevent SQL injection
- Session-based authentication
- Role-based access control
- Input validation and sanitization
- CSRF protection for important forms
- Secure session handling

## Responsive Design

The system is fully responsive and works on:

- Desktop (1920px+)
- Laptop (1024px - 1919px)
- Tablet (768px - 1023px)
- Mobile (320px - 767px)

Features:
- Collapsible sidebar on mobile
- Horizontally scrollable tables
- Vertically stacked cards
- Touch-friendly buttons
- Single-column forms on mobile

## Customization

### Changing Parking Rates

Navigate to: Admin → Rates

Modify the base rate, additional hour rate, and grace period for each vehicle type.

### System Settings

Navigate to: Admin → Settings

Configure:
- Parking name
- Contact number
- Address
- Currency
- Grace period

### Adding Parking Zones and Spaces

Navigate to: Admin → Zones → Add Zone
Then: Admin → Spaces → Add Space

## Troubleshooting

### Database Connection Error

1. Verify MySQL is running in XAMPP
2. Check database credentials in `config/database.php`
3. Ensure the `parksense` database exists

### Permission Denied

1. Check your user role in the database
2. Ensure you're logged in with the correct account
3. Verify the page access permissions in `includes/auth.php`

### Session Timeout

Sessions are managed by PHP. If you're experiencing frequent timeouts:

1. Check PHP session configuration in php.ini
2. Ensure cookies are enabled in your browser

## Future Improvements

Potential enhancements for the system:

- Real-time WebSocket updates for parking status
- Mobile app (React Native or Flutter)
- License plate recognition integration
- Payment gateway integration (PayPal, Stripe)
- Advanced reporting and export features
- Multi-location support
- Customer portal for self-service
- SMS/email notifications
- Advanced analytics with machine learning

## Support

For issues or questions:

1. Check the troubleshooting section above
2. Review the code comments and documentation
3. Verify database configuration and permissions
4. Check PHP error logs in XAMPP

## License

This project is provided as-is for educational and demonstration purposes.

## Credits

Built with:
- PHP
- MySQL
- Tailwind CSS
- Chart.js
- Vanilla JavaScript

---

**Note**: This is a demonstration project. For production use, additional security measures, testing, and optimization should be implemented.
