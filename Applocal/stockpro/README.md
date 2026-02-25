# StockPro - Professional Stock & Sales Management System

**Version:** 2.0.0 PRO  
**License:** Commercial License  
**Developer:** StockPro Team

---

## Overview

StockPro is a comprehensive, professional-grade Stock and Sales Management System designed for small and medium-sized businesses. Built with PHP, MySQL, and Bootstrap 5, it offers a robust solution for managing inventory, sales, purchases, customers, suppliers, and financial reporting.

## Features

### Core Modules

- **Dashboard** - Real-time overview with KPIs, charts, and quick actions
- **Product Management** - Complete inventory control with SKU, barcode, stock tracking
- **Category Management** - Organize products with color-coded categories
- **Supplier Management** - Track suppliers, purchases, and payments
- **Customer Management** - Customer database with balance tracking and statements
- **Point of Sale (POS)** - Modern, fast checkout system with barcode scanning
- **Sales Management** - Invoice generation, returns, and payment tracking
- **Purchase Management** - Purchase orders, receiving, and supplier payments
- **Expense Tracking** - Monitor business expenses by category
- **Financial Reports** - Profit/loss, sales analysis, and inventory valuation
- **User Management** - Role-based access control (Admin, Manager, Seller)
- **Multi-language** - English, French, and Arabic (RTL) support
- **Settings** - Company info, tax settings, receipt customization, backup/restore

### Key Features

- **Multi-Language Support** - Switch between English, French, and Arabic
- **RTL Support** - Full right-to-left layout for Arabic
- **Role-Based Access** - Admin, Manager, and Seller roles with different permissions
- **Barcode Scanning** - Quick product lookup and checkout
- **Stock Alerts** - Low stock and out-of-stock notifications
- **Thermal Receipt Printing** - Optimized for 80mm thermal printers
- **PDF & Excel Export** - Generate professional reports
- **Database Backup/Restore** - Easy data management
- **Dark/Light Theme** - Choose your preferred interface
- **Responsive Design** - Works on desktop, tablet, and mobile

## System Requirements

- PHP >= 7.4
- MySQL >= 5.7 or MariaDB >= 10.2
- PDO PHP Extension
- GD PHP Extension
- JSON PHP Extension
- MBString PHP Extension
- Modern web browser (Chrome, Firefox, Safari, Edge)

## Installation

### Method 1: Using XAMPP/WAMP

1. Download and extract StockPro to your web server directory:
   - XAMPP: `htdocs/stockpro/`
   - WAMP: `www/stockpro/`

2. Create a MySQL database named `stockpro`

3. Navigate to `http://localhost/stockpro/install/install.php`

4. Follow the installation wizard:
   - Step 1: Check system requirements
   - Step 2: Configure database connection
   - Step 3: Create administrator account
   - Step 4: Complete installation

5. Delete the `install` folder after installation

6. Login with your admin credentials

### Method 2: Manual Installation

1. Create a MySQL database:
   ```sql
   CREATE DATABASE stockpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Import the database schema:
   ```bash
   mysql -u root -p stockpro < install/database.sql
   ```

3. Configure database connection in `config/database.php`

4. Create `.installed` file in the root directory

5. Access the application and login with:
   - Username: `admin`
   - Password: `admin123`

### Method 3: Shared Hosting

1. Upload all files to your hosting public_html or www directory

2. Create a MySQL database from your hosting control panel

3. Import `install/database.sql` using phpMyAdmin

4. Edit `config/database.php` with your database credentials

5. Create `.installed` file in the root directory

6. Access your domain and login

## Default Login Credentials

**Admin Account:**
- Username: `admin`
- Password: `admin123`

**Important:** Change the default password after first login!

## User Roles & Permissions

### Administrator
- Full system access
- Manage users and settings
- Access all reports including profit
- Database backup/restore
- System configuration

### Manager
- Manage products, categories, suppliers, customers
- View and create sales
- Manage purchases
- View reports (excluding profit)
- Cannot access system settings

### Seller
- Access POS only
- Create sales and print receipts
- View own sales history
- Cannot see profit/costs
- Cannot edit stock manually

## Folder Structure

```
stockpro/
├── config/                 # Configuration files
│   ├── config.php         # Main configuration
│   ├── functions.php      # Helper functions
│   └── database.php       # Database credentials (auto-generated)
├── controllers/           # MVC Controllers
├── models/               # MVC Models
├── views/                # MVC Views
│   ├── layouts/         # Page layouts
│   ├── partials/        # Shared components
│   └── ...              # Module views
├── modules/              # Additional modules
├── assets/               # Static assets
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript files
│   ├── images/          # Images
│   └── fonts/           # Fonts
├── lang/                 # Language files
│   ├── en.php           # English
│   ├── fr.php           # French
│   └── ar.php           # Arabic
├── uploads/              # User uploads
│   ├── products/        # Product images
│   ├── company/         # Company logo
│   ├── avatars/         # User avatars
│   └── backups/         # Database backups
├── install/              # Installation files
├── index.php            # Main entry point
├── login.php            # Login page
└── .installed           # Installation marker
```

## Security Features

- PDO prepared statements (SQL injection protection)
- Password hashing with bcrypt
- CSRF token protection
- XSS filtering
- Input validation
- Session timeout protection
- Login attempt limiting
- Activity logging

## Customization

### Change Language

1. Click the language flag in the header
2. Select your preferred language
3. Or set default in Settings

### Change Theme

1. Click the moon/sun icon in the header
2. Toggle between dark and light mode

### Customize Receipt

1. Go to Settings → Receipt Settings
2. Edit header and footer text
3. Save changes

## API Endpoints

The system includes AJAX endpoints for dynamic functionality:

- `index.php?route=api&action=dashboard&id=data` - Dashboard statistics
- `index.php?route=api&action=dashboard&id=chart` - Chart data
- `index.php?route=products&action=search&q=keyword` - Product search
- `index.php?route=pos&action=scan&barcode=xxx` - Barcode scanning

## Troubleshooting

### Installation Issues

**Problem:** "Connection failed" during installation  
**Solution:** Check database credentials and ensure MySQL is running

**Problem:** "Permission denied" errors  
**Solution:** Set folder permissions to 755 and files to 644

### Login Issues

**Problem:** Cannot login after installation  
**Solution:** Clear browser cookies and try again

**Problem:** "Session expired" message  
**Solution:** Check PHP session configuration in php.ini

### Performance Issues

**Problem:** Slow page loading  
**Solution:** 
- Enable PHP OPcache
- Optimize MySQL with indexes
- Use a caching plugin

## Backup & Restore

### Create Backup

1. Go to Settings → Backup & Restore
2. Click "Backup Database"
3. Download the SQL file

### Restore Backup

1. Go to Settings → Backup & Restore
2. Select your backup SQL file
3. Click "Restore Database"
4. Confirm the action

**Warning:** Restore will overwrite existing data!

## Support

For technical support and customization services:

- Email: support@stockpro.com
- Website: https://stockpro.com
- Documentation: https://docs.stockpro.com

## License

This is a commercial software product. A valid license is required for use.

- **Single License:** Use on one domain/installation
- **Developer License:** Use on unlimited client sites
- **Enterprise License:** White-label and redistribution rights

## Changelog

### Version 2.0.0 PRO
- Complete UI redesign with Bootstrap 5
- Added multi-language support (EN, FR, AR)
- Added RTL support for Arabic
- New POS system with barcode scanning
- Enhanced reporting with charts
- Added expense tracking module
- Improved security features
- Added dark/light theme
- Database backup/restore functionality

## Credits

- Bootstrap 5 - https://getbootstrap.com
- Bootstrap Icons - https://icons.getbootstrap.com
- Chart.js - https://www.chartjs.org
- Inter Font - https://fonts.google.com/specimen/Inter

---

**Thank you for choosing StockPro!**
