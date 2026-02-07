<?php
// setup_db.php
// This script will attempt to create the database and seed the initial users.

$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP/WAMP password
$db_name = 'fsw_db';

try {
    // 1. Connect to MySQL without database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Create Database
    echo "Creating database '$db_name'...<br>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8 COLLATE utf8_general_ci;");
    $pdo->exec("USE `$db_name`;");

    // 3. Create Tables
    echo "Creating tables...<br>";
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rep_number VARCHAR(50) UNIQUE NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        fullname VARCHAR(100) NOT NULL,
        role ENUM('admin', 'rep') NOT NULL DEFAULT 'rep',
        status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS teams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rep_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        department VARCHAR(100) NOT NULL,
        sport_category VARCHAR(50) NOT NULL,
        logo_path VARCHAR(255),
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rep_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS players (
        id INT AUTO_INCREMENT PRIMARY KEY,
        team_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        jersey_number INT NOT NULL,
        position VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) UNIQUE,
        setting_value VARCHAR(255)
    );
    ";
    $pdo->exec($sql);

    // 4. Seed Admin
    $admin_email = 'admin@fcams.edu';
    $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
    
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$admin_email]);
    if (!$check->fetch()) {
        echo "Seeding admin user...<br>";
        $stmt = $pdo->prepare("INSERT INTO users (email, password, fullname, role, status) VALUES (?, ?, 'System Admin', 'admin', 'approved')");
        $stmt->execute([$admin_email, $admin_pass]);
    }

    // 5. Seed a Sample Rep
    $rep_email = 'rep@fcams.edu';
    $rep_number = 'REP001';
    $rep_pass = password_hash('rep123', PASSWORD_BCRYPT);
    $check->execute([$rep_email]);
    if (!$check->fetch()) {
        echo "Seeding rep user...<br>";
        $stmt = $pdo->prepare("INSERT INTO users (rep_number, email, password, fullname, role, status) VALUES (?, ?, ?, 'Sample Representative', 'rep', 'approved')");
        $stmt->execute([$rep_number, $rep_email, $rep_pass]);
    }

    // 6. Seed initial settings
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('registration_locked', '0')");
    $stmt->execute();

    echo "<br><strong>Setup Complete!</strong><br>";
    echo "Admin Credentials: admin@fcams.edu / admin123<br>";
    echo "Rep Credentials: REP001 (or rep@fcams.edu) / rep123<br>";
    echo "<a href='index.php'>Go to Website</a>";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>
