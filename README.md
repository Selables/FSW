# FCaMS Sport Web Portal 🏆

A comprehensive sports management and registration portal for the Faculty of Computing and Mathematical Sciences.

## 🚀 Key Features
- **Representative Registration**: Departments can register their teams and squads.
- **Admin Dashboard**: Secure control over team approvals, registration locks, and scores.
- **Live Match Fixtures**: Real-time score updates and automated random match pairing.
- **Hall of Fame & Gallery**: Searchable database of past winners and media records.
- **Dynamic Year Display**: Automatically updates copyright and competition years.
- **Premium Design**: Modern, responsive glassmorphism UI.

## 🛠️ Tech Stack
- **Backend**: PHP (PDO)
- **Database**: MySQL
- **Frontend**: HTML5, Vanilla CSS3, JavaScript
- **Developer**: Founder of FCaMS St. Selables

## 📦 Installation & Setup
1. **Clone the repository**:
   ```bash
   git clone https://github.com/YOUR_USERNAME/FSW.git
   ```
2. **Database Setup**:
   - Create a database named `fsw_db` in PHPMyAdmin.
   - Import the `database.sql` file.
   - Alternatively, run `setup_db.php` in your browser.
3. **Configuration**:
   - Rename `config.sample.php` to `config.php`.
   - Update the database credentials in `config.php`.
4. **Launch**:
   - Run the project using XAMPP or your preferred PHP server.

## 🔐 Security
- Passwords are encrypted using BCrypt.
- Prepared statements used to prevent SQL Injection.
- Sensitive files are protected via `.gitignore`.
