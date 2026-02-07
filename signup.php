<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $rep_number = trim($_POST['rep_number']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($fullname && $email && $department && $rep_number && $password && $confirm_password) {
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Check if email or rep_number already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR rep_number = ?");
            $stmt->execute([$email, $rep_number]);
            if ($stmt->fetch()) {
                $error = 'Email or Rep Number already registered.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (fullname, email, department, rep_number, password, role, status) VALUES (?, ?, ?, ?, ?, 'rep', 'pending')");
                if ($stmt->execute([$fullname, $email, $department, $rep_number, $hashed_password])) {
                    $success = 'Registration successful! Please wait for admin approval.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCaMS | Rep Registration</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="signup-page bg-cinematic-action">
        <div class="signup-container glass-card fade-in" style="width: 100%; max-width: 600px;">
            <div style="text-align: center; margin-bottom: 2.5rem;">
                <img src="FCaMS.jpg.jpeg" alt="FCaMS Logo" style="height: 80px; border-radius: 18px; margin-bottom: 1.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
                <h2 style="font-size: 2rem; font-weight: 700;">Rep Registration</h2>
                <p style="color: var(--text-muted); font-size: 1.1rem;">Join the Faculty Sports Competition</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: rgba(239,68,68,0.15); color: #fca5a5; padding: 1rem; border-radius: 14px; margin-bottom: 2rem; border: 1px solid rgba(239,68,68,0.2); text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: rgba(16,185,129,0.15); color: #34d399; padding: 2rem; border-radius: 18px; margin-bottom: 1.5rem; border: 1px solid rgba(16,185,129,0.2); text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                    <h3 style="margin-bottom: 0.5rem; color: white;">Perfect!</h3>
                    <p><?php echo htmlspecialchars($success); ?></p>
                    <a href="login.php" class="btn btn-primary" style="margin-top: 1.5rem; display: inline-block;">Go to Login</a>
                </div>
            <?php else: ?>
                <form action="signup.php" method="POST">
                    <div class="form-group">
                        <label for="fullname">Full Name</label>
                        <input type="text" name="fullname" id="fullname" class="form-control" placeholder="John Doe" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="john@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="department">Department</label>
                            <input type="text" name="department" id="department" class="form-control" placeholder="e.g. Computer Science" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="rep_number">Representative Number</label>
                        <input type="text" name="rep_number" id="rep_number" class="form-control" placeholder="REPXXX" required>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="password-wrapper">
                                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="password-wrapper">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="••••••••" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 1rem;">Register as Representative</button>
                </form>
            <?php endif; ?>
            
            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 1rem;">
                Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 700; text-decoration: none;">Sign In</a>
            </p>
            <div style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 0.9rem;">
                <p>&copy; <span id="year">2026</span> FCaMS. All rights reserved.</p>
                <p style="color: var(--primary-color); margin-top: 0.5rem; font-weight: 600;">Developed by Founder Of FCaMS St. Selables</p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(id) {
            const pwdInput = document.getElementById(id);
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
            } else {
                pwdInput.type = 'password';
            }
        }
        document.getElementById('year').textContent = new Date().getFullYear();
    </script>
</body>
</html>
