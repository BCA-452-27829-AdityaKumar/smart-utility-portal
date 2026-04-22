# E-Diary School Management System

A comprehensive, modern school management system built with PHP, MySQL, and modern web technologies. Designed to streamline school operations and enhance communication between administrators, teachers, students, and parents.

## 🚀 Features

### 🔐 Authentication System
- Role-based login (Admin, Teacher, Parent)
- Secure password hashing
- Forgot password functionality
- Session management

### 👨‍💼 Admin Panel Features
- **Dashboard**: Real-time statistics and overview
- **Student Management**: Add, edit, delete students
- **Teacher Management**: Manage teaching staff
- **Class Management**: Create and manage classes/sections
- **Attendance Management**: Track daily attendance
- **Fee Management**: Monitor fees and send reminders
- **Notice Board**: Post announcements
- **Daily Activities**: Upload photos/videos of students
- **Homework Management**: Assign and track homework
- **Reports**: Generate various reports
- **Messages**: Internal communication system

### 👩‍🏫 Teacher Panel Features
- **Dashboard**: Class overview and statistics
- **Mark Attendance**: Daily attendance tracking
- **Add Homework**: Assign homework to classes
- **Class Notes**: Share study materials
- **Upload Activities**: Share photos/videos
- **Messages**: Communicate with parents

### 👨‍👩‍👧 Parent Panel Features
- **Dashboard**: Children overview and progress
- **View Child Profile**: Detailed student information
- **Check Attendance**: Monitor attendance records
- **View Homework**: Track assigned homework
- **View Activities**: Access daily photos/videos
- **Receive Notices**: Stay updated with announcements
- **Fee Status**: Monitor payment status
- **Message Teacher**: Direct communication

### 📱 Additional Features
- **Mobile Responsive Design**: Works on all devices
- **Real-time Notifications**: Instant updates
- **WhatsApp Integration**: Send notifications (configurable)
- **Email Alerts**: Automated email notifications
- **Search & Filter**: Easy data management
- **Modern UI**: Clean, intuitive interface
- **Fast Performance**: Optimized for speed

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 8.0+
- **Database**: MySQL 5.7+
- **Icons**: Font Awesome 6
- **Charts**: Chart.js (for reports)

## 📋 Requirements

- XAMPP/WAMP/MAMP (or similar PHP/MySQL environment)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser (Chrome, Firefox, Safari, Edge)

## 🚀 Installation Guide

### Step 1: Setup XAMPP
1. Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `e_diary`
3. Import the `database.sql` file:
   - Click on the `e_diary` database
   - Click "Import" tab
   - Choose the `database.sql` file from the project
   - Click "Go"

### Step 3: Project Setup
1. Copy the entire `e-diary` folder to `C:\xampp\htdocs\`
2. Ensure the folder structure is correct:
   ```
   C:\xampp\htdocs\e-diary\
   ├── admin\
   ├── teacher\
   ├── parent\
   ├── api\
   ├── assets\
   ├── uploads\
   ├── database.sql
   ├── config.php
   ├── login.php
   ├── index.php
   └── README.md
   ```

### Step 4: Configure Database
1. Open `config.php` in a text editor
2. Verify database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'e_diary');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

### Step 5: Set Permissions
1. Ensure `uploads/` folder and subfolders have write permissions
2. On Windows, this should work automatically
3. On Linux/Mac, run: `chmod 777 uploads/ -R`

### Step 6: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/e-diary/`
3. You should see the homepage

## 🔑 Default Login Credentials

### Admin Account
- **Email**: `admin@school.com`
- **Password**: `password`
- **Role**: Administrator

### Teacher Account
- **Email**: `teacher@school.com`
- **Password**: `password`
- **Role**: Teacher

### Parent Account
- **Email**: `parent@school.com`
- **Password**: `password`
- **Role**: Parent

## 📁 Project Structure

```
e-diary/
├── admin/                  # Admin panel files
│   ├── dashboard.php       # Admin dashboard
│   ├── students.php        # Student management
│   ├── teachers.php        # Teacher management
│   ├── classes.php         # Class management
│   ├── attendance.php      # Attendance management
│   ├── homework.php        # Homework management
│   ├── fees.php            # Fee management
│   ├── notices.php         # Notice management
│   ├── activities.php      # Activity management
│   ├── messages.php        # Message management
│   └── reports.php         # Reports generation
├── teacher/                # Teacher panel files
│   ├── dashboard.php       # Teacher dashboard
│   ├── attendance.php      # Attendance marking
│   ├── homework.php        # Homework management
│   ├── notes.php           # Class notes
│   ├── activities.php      # Activity uploads
│   ├── messages.php        # Parent communication
│   └── profile.php         # Teacher profile
├── parent/                 # Parent panel files
│   ├── dashboard.php       # Parent dashboard
│   ├── children.php        # Children management
│   ├── attendance.php      # Attendance viewing
│   ├── homework.php        # Homework tracking
│   ├── activities.php      # Activity viewing
│   ├── fees.php            # Fee status
│   ├── notices.php         # Notice viewing
│   ├── messages.php        # Teacher messaging
│   └── profile.php         # Parent profile
├── api/                    # API endpoints
│   ├── notifications.php   # Notification system
│   ├── search.php          # Search functionality
│   └── upload.php          # File upload handling
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css       # Main stylesheet
│   ├── js/
│   │   └── script.js       # JavaScript functionality
│   └── images/             # Image assets
├── uploads/                # File uploads
│   ├── activities/         # Activity photos/videos
│   ├── homework/           # Homework attachments
│   ├── notices/            # Notice attachments
│   └── profiles/           # Profile pictures
├── config.php              # Configuration file
├── database.sql            # Database schema
├── index.php               # Homepage
├── login.php               # Login page
├── logout.php              # Logout handler
├── about.php               # About page
├── contact.php             # Contact page
└── README.md               # This file
```

## 🔧 Configuration

### Email Settings (Optional)
To enable email notifications, update `config.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'noreply@school.com');
```

### WhatsApp Integration (Optional)
For WhatsApp notifications, configure:
```php
define('WHATSAPP_API_URL', 'your-whatsapp-api-url');
define('WHATSAPP_API_TOKEN', 'your-api-token');
```

## 🎯 Usage Guide

### For Administrators
1. Login with admin credentials
2. Add teachers and assign classes
3. Add students and link to parents
4. Set up classes and sections
5. Manage daily operations

### For Teachers
1. Login with teacher credentials
2. Mark daily attendance
3. Assign homework to classes
4. Upload class activities
5. Communicate with parents

### For Parents
1. Login with parent credentials
2. View children's progress
3. Check attendance and homework
4. View daily activities
5. Communicate with teachers

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
- Check XAMPP services are running
- Verify database credentials in `config.php`
- Ensure `e_diary` database exists

**2. File Upload Issues**
- Check `uploads/` folder permissions
- Verify PHP upload limits in `php.ini`
- Ensure sufficient disk space

**3. Login Issues**
- Check session settings in `php.ini`
- Verify user exists in database
- Check password hashing

**4. Page Not Found (404)**
- Verify `.htaccess` file exists (if using mod_rewrite)
- Check file permissions
- Ensure correct URL structure

### Error Logs
- Apache error log: `C:\xampp\apache\logs\error.log`
- PHP error log: Check `php.ini` for error_log setting
- MySQL error log: `C:\xampp\mysql\data\mysql_error.log`

## 🔒 Security Considerations

1. **Change Default Passwords**: Update all default login credentials
2. **Database Security**: Use strong database passwords
3. **File Uploads**: Validate all uploaded files
4. **Session Security**: Configure secure session settings
5. **HTTPS**: Use SSL certificates in production
6. **Regular Updates**: Keep PHP and MySQL updated

## 📞 Support

For support and questions:
- Check the troubleshooting section
- Review error logs
- Test with demo data first
- Ensure all requirements are met

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 🤝 Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📈 Future Enhancements

- Mobile app development
- Advanced reporting features
- SMS notifications
- Biometric attendance
- Online payment integration
- Video conferencing integration
- AI-powered analytics
- Multi-language support

---

**E-Diary School Management System** - Transforming education through technology! 🎓
