# 🎯 Habit Tracker - AI-Enhanced Habit Tracking Application

A secure, full-featured habit tracking web application built with PHP and MySQL, featuring AI-powered insights using Claude.

## ✨ Features

- **User Authentication**: Secure registration and login with OWASP-compliant security
- **Habit Management**: Create, edit, delete, and track daily habits
- **Progress Tracking**: Log daily progress and build streaks
- **Visual Analytics**: View weekly and monthly statistics
- **AI Insights**: Get personalized recommendations powered by Claude AI
- **Responsive Design**: Clean, mobile-friendly interface
- **Security**: CSRF protection, SQL injection prevention, XSS protection, password hashing

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Server**: WAMP Server (Windows) / LAMP (Linux) / MAMP (Mac)
- **AI**: Claude API (Anthropic)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- WAMP/LAMP/MAMP Server
- Claude API key (optional, for AI features)

## 🚀 Installation

### Method 1: Automated Setup (Recommended - No phpMyAdmin needed!)

1. **Download/Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/habit-tracker.git
   cd habit-tracker
   ```

2. **Set Up WAMP Server**
   - Download and install WAMP from [wampserver.com](http://wampserver.com)
   - Start WAMP and ensure the icon is green
   - Place the project folder in `C:\wamp64\www\habit-tracker`

3. **Run the Automatic Installer**
   - Open browser and visit: `http://localhost/habit-tracker/setup.php`
   - Fill in MySQL credentials (usually root with empty password)
   - Click "Install Database"
   - Wait for success message
   - **DELETE setup.php after installation for security!**

4. **Start Using**
   - Visit: `http://localhost/habit-tracker/pages/register.php`
   - Create your account and start tracking!

### Method 2: Manual Setup (Using phpMyAdmin)

1. **Set Up WAMP Server** (same as above)

2. **Create Database Manually**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database named `habit_tracker`
   - Import: `sql/schema.sql`

3. **Configure Database Connection**
   - Copy `config/config.example.php` to `config/database.php`
   - Update credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'habit_tracker');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   ```

### 5. (Optional) Configure Claude API

To enable AI insights, add your Claude API key in `config/database.php`:

```php
define('CLAUDE_API_KEY', 'your-api-key-here');
```

Get your API key from [console.anthropic.com](https://console.anthropic.com/)

### 6. Access the Application

Open your browser and visit:
```
http://localhost/habit-tracker
```

**For detailed setup instructions, see [QUICK_SETUP_GUIDE.md](QUICK_SETUP_GUIDE.md)**

## 📁 Project Structure

```
habit-tracker/
├── config/              # Configuration files
├── includes/            # PHP includes (security, functions, header/footer)
├── pages/              # Application pages
├── assets/             # CSS, JavaScript, images
├── api/                # API endpoints (AI insights)
├── sql/                # Database schema
├── index.php           # Landing page
├── .gitignore          # Git ignore file
└── README.md           # This file
```

## 🔒 Security Features

This application implements OWASP security best practices:

- **Password Security**: Bcrypt hashing with salt
- **SQL Injection Prevention**: Prepared statements (PDO)
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token validation on all forms
- **Session Security**: Secure session configuration
- **Account Lockout**: Brute force attack prevention
- **Input Validation**: Server-side validation for all inputs

## 🎨 Features Overview

### User Management
- Secure registration with password strength validation
- Login with account lockout after failed attempts
- Session management with automatic timeout

### Habit Tracking
- Create habits with custom descriptions and frequencies
- Edit and delete habits
- Soft delete (data preservation)

### Progress Logging
- Daily progress tracking
- Add notes to each log entry
- View historical progress

### Analytics
- Weekly and monthly statistics
- Completion rates and trends
- Habit streaks

### AI Insights
- Personalized habit analysis
- Strength and weakness identification
- Actionable recommendations
- Falls back to simulated insights if API unavailable

## 🚢 Deployment

### GitHub Deployment

1. Create a new repository on GitHub
2. Initialize git in your project:

```bash
git init
git add .
git commit -m "Initial commit"
git branch -M main
git remote add origin https://github.com/yourusername/habit-tracker.git
git push -u origin main
```

**Important**: Never commit `config/database.php` - it's in `.gitignore`

### Hosting on Vercel (or similar platforms)

**Note**: Vercel doesn't natively support PHP. Consider these alternatives:

1. **Heroku**: Supports PHP with MySQL (ClearDB addon)
2. **DigitalOcean App Platform**: PHP + MySQL support
3. **Traditional Shared Hosting**: Most support PHP/MySQL (Hostinger, Bluehost, etc.)

For Heroku deployment:
1. Create `Procfile` in root
2. Add database environment variables
3. Deploy using Heroku CLI

## 📖 Usage

1. **Register**: Create a new account
2. **Add Habits**: Click "Add New Habit" and define your habits
3. **Track Daily**: Mark habits as complete each day
4. **View Progress**: Check your statistics and trends
5. **Get Insights**: Generate AI-powered recommendations

## 🐛 Troubleshooting

### WAMP Won't Start
- Check if port 80 is in use by Skype or IIS
- Change Apache port in WAMP settings

### Database Connection Error
- Verify MySQL service is running
- Check credentials in `config/database.php`
- Ensure database `habit_tracker` exists

### Page Not Found
- Verify WAMP is running
- Check project path: `C:\wamp64\www\habit-tracker`
- Access via `http://localhost/habit-tracker`, not file path

### AI Insights Not Working
- Verify Claude API key is set in configuration
- Check error logs for API issues
- Application works without API (simulated insights)

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is open source and available under the MIT License.

## 👨‍💻 Author

Built with ❤️ by [Your Name]

## 🙏 Acknowledgments

- Claude AI by Anthropic for AI insights
- OWASP for security guidelines
- WAMP Server community

---

**Star ⭐ this repository if you find it helpful!**