<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier']); // Can be email or rep_number
    $password = $_POST['password'];

    if ($identifier && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR rep_number = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'approved') {
                $error = 'Your account is pending approval by the admin.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['rep_number'] = $user['rep_number'];

                if ($user['role'] === 'admin') {
                    redirect('dashboard_admin.php');
                } else {
                    redirect('dashboard_rep.php');
                }
            }
        } else {
            $error = 'Invalid credentials.';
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
    <title>FCaMS | Login</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-page bg-cinematic-sports">
        <div class="login-container glass-card fade-in" style="width: 100%; max-width: 450px;">
            <div style="text-align: center; margin-bottom: 2.5rem;">
                <img src="FCaMS.jpg.jpeg" alt="FCaMS Logo" style="height: 100px; border-radius: 20px; margin-bottom: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                <h2 style="font-size: 2rem; font-weight: 700;">Rep Login</h2>
                <p style="color: var(--text-muted); font-size: 1.1rem;">Access the Sports Portal</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background: rgba(239,68,68,0.15); color: #fca5a5; padding: 1rem; border-radius: 14px; margin-bottom: 2rem; border: 1px solid rgba(239,68,68,0.2); text-align: center; font-weight: 500;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="identifier">Rep Number or Email</label>
                    <input type="text" name="identifier" id="identifier" class="form-control" placeholder="REP001 or admin@fcams.edu" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <svg viewBox="0 0 24 24" id="eye-icon"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem; margin-top: 1rem;">Sign In to Portal</button>
            </form>
            
            <p style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 1rem;">
                Interested in representing your team? <br>
                <a href="signup.php" style="color: var(--primary-color); font-weight: 700; text-decoration: none;">Register as a Rep</a>
            </p>
            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="index.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem; opacity: 0.7; transition: opacity 0.3s;">← Back to Home</a>
            </div>
            <div style="text-align: center; margin-top: 2rem; color: var(--text-muted); font-size: 0.9rem;">
                <p>&copy; <span id="year">2026</span> FCaMS. All rights reserved.</p>
                <p style="color: var(--primary-color); margin-top: 0.5rem; font-weight: 600;">Developed by Founder Of FCaMS St. Selables</p>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const pwdInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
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
