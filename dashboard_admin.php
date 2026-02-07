<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$message = '';

// Handle Registration Lock Toggle
if (isset($_GET['toggle_lock'])) {
    $current = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'registration_locked'")->fetchColumn();
    $new_val = ($current === '1') ? '0' : '1';
    $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'registration_locked'");
    $stmt->execute([$new_val]);
    $message = "Registration " . ($new_val === '1' ? 'LOCKED' : 'UNLOCKED') . ".";
}

// --- NEW FEATURE HANDLERS ---

// Handle Record Upload (Winners/Media)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_record') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $type = $_POST['record_type'];
    $year = intval($_POST['display_year'] ?: date('Y'));
    
    if (isset($_FILES['record_image']) && $_FILES['record_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'assets/uploads/records/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filename = uniqid() . '_' . basename($_FILES['record_image']['name']);
        $targetPath = $uploadDir . $filename;
        
        if (move_uploaded_file($_FILES['record_image']['tmp_name'], $targetPath)) {
            $stmt = $pdo->prepare("INSERT INTO records (title, description, image_path, record_type, display_year) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $desc, $targetPath, $type, $year]);
            $message = "Record successfully broadcasted!";
        }
    } else {
        $message = "Please upload an image for the record.";
    }
}

// Handle Fixture Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_fixture') {
    $team_a = $_POST['team_a_id'] ?: null;
    $team_b = $_POST['team_b_id'] ?: null;
    $team_a_name = trim($_POST['team_a_name']);
    $team_b_name = trim($_POST['team_b_name']);
    $sport = $_POST['sport_category'];
    $date = $_POST['match_date'];
    
    $stmt = $pdo->prepare("INSERT INTO fixtures (team_a_id, team_b_id, team_a_name, team_b_name, sport_category, match_date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$team_a, $team_b, $team_a_name, $team_b_name, $sport, $date]);
    $message = "Fixture added successfully!";
}

// Handle Score Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_score') {
    $fid = $_POST['fixture_id'];
    $sa = intval($_POST['score_a']);
    $sb = intval($_POST['score_b']);
    $status = $_POST['match_status'];
    
    $stmt = $pdo->prepare("UPDATE fixtures SET score_a = ?, score_b = ?, match_status = ? WHERE id = ?");
    $stmt->execute([$sa, $sb, $status, $fid]);
    $message = "Score/Status updated!";
}

// Handle Random Fixtures
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'random_fixture') {
    if (!isset($_SESSION['random_count'])) $_SESSION['random_count'] = 0;
    
    if ($_SESSION['random_count'] >= 3) {
        $message = "Error: You have reached the limit of 3 randomization attempts for this session.";
    } else {
        $sport = $_POST['random_sport'];
        $date = $_POST['random_date'];
        
        // Fetch approved teams for this sport
        $stmt = $pdo->prepare("SELECT id FROM teams WHERE status = 'approved' AND sport_category = ?");
        $stmt->execute([$sport]);
        $teams_to_pair = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($teams_to_pair) < 2) {
            $message = "Error: Not enough approved teams in this category to randomize pairings.";
        } else {
            shuffle($teams_to_pair);
            $pairs_created = 0;
            for ($i = 0; $i < count($teams_to_pair) - 1; $i += 2) {
                $stmt = $pdo->prepare("INSERT INTO fixtures (team_a_id, team_b_id, sport_category, match_date) VALUES (?, ?, ?, ?)");
                $stmt->execute([$teams_to_pair[$i], $teams_to_pair[$i+1], $sport, $date]);
                $pairs_created++;
            }
            $_SESSION['random_count']++;
            $message = "Success: Generated $pairs_created random fixtures! (Randomization usage: " . $_SESSION['random_count'] . "/3)";
        }
    }
}

// Handle Admin Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_admin_profile') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $admin_id = $_SESSION['user_id'];

    if ($new_password !== '') {
        if ($new_password !== $confirm_password) {
            $message = "Error: Passwords do not match.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $hashed, $admin_id]);
            $_SESSION['fullname'] = $fullname;
            $_SESSION['email'] = $email;
            $message = "Profile and password updated successfully!";
        }
    } else {
        $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
        $stmt->execute([$fullname, $email, $admin_id]);
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        $message = "Profile information updated successfully!";
    }
}

// Handle Record Deletion
if (isset($_GET['delete_record'])) {
    $stmt = $pdo->prepare("DELETE FROM records WHERE id = ?");
    $stmt->execute([$_GET['delete_record']]);
    $message = "Record deleted.";
}

// Get current lock status
$is_locked = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'registration_locked'")->fetchColumn() === '1';

// Handle Team Status Change
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $team_id = $_GET['id'];
    $new_status = ($action === 'approve') ? 'approved' : (($action === 'reject') ? 'rejected' : null);

    if ($new_status) {
        $stmt = $pdo->prepare("UPDATE teams SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $team_id]);
        $message = "Team status updated to $new_status.";
    }
}

// Handle Rep Status Change
if (isset($_GET['rep_action']) && isset($_GET['rep_id'])) {
    $action = $_GET['rep_action'];
    $rep_id = $_GET['rep_id'];
    $new_status = ($action === 'approve') ? 'approved' : (($action === 'reject') ? 'rejected' : null);

    if ($new_status) {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'rep'");
        $stmt->execute([$new_status, $rep_id]);
        $message = "Representative status updated to $new_status.";
    }
}

// Filters for Teams
$filter_sport = $_GET['sport'] ?? '';
$filter_status = $_GET['status'] ?? '';

$sql = "SELECT teams.*, users.rep_number, users.fullname as rep_name FROM teams JOIN users ON teams.rep_id = users.id WHERE 1=1";
$params = [];

if ($filter_sport) {
    $sql .= " AND sport_category = ?";
    $params[] = $filter_sport;
}
if ($filter_status) {
    $sql .= " AND teams.status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teams = $stmt->fetchAll();

// Fetch Representatives
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'rep' ORDER BY created_at DESC");
$stmt->execute();
$reps = $stmt->fetchAll();

// Fetch Fixtures
$stmt = $pdo->prepare("SELECT f.*, t1.name as team_a_real, t2.name as team_b_real FROM fixtures f 
                      LEFT JOIN teams t1 ON f.team_a_id = t1.id 
                      LEFT JOIN teams t2 ON f.team_b_id = t2.id 
                      ORDER BY f.match_date DESC");
$stmt->execute();
$fixtures = $stmt->fetchAll();

// Fetch Records
$stmt = $pdo->prepare("SELECT * FROM records ORDER BY created_at DESC");
$stmt->execute();
$records = $stmt->fetchAll();

// Approved Teams for Fixture Select
$stmt = $pdo->prepare("SELECT id, name FROM teams WHERE status = 'approved'");
$stmt->execute();
$approved_teams = $stmt->fetchAll();

// View Details Logic
$view_team = null;
$team_players = [];
if (isset($_GET['view_team'])) {
    $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
    $stmt->execute([$_GET['view_team']]);
    $view_team = $stmt->fetch();

    if ($view_team) {
        $stmt = $pdo->prepare("SELECT * FROM players WHERE team_id = ? ORDER BY jersey_number ASC");
        $stmt->execute([$view_team['id']]);
        $team_players = $stmt->fetchAll();
    }
}

$tab = $_GET['tab'] ?? 'teams';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FCaMS</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .admin-nav {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--glass-border);
            padding-bottom: 1rem;
            overflow-x: auto;
        }
        .admin-nav-item {
            color: var(--text-muted);
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        .admin-nav-item:hover {
            color: white;
            background: rgba(255, 255, 255, 0.05);
        }
        .admin-nav-item.active {
            color: white;
            background: var(--primary-color);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }
        .stagger-in {
            animation: fadeIn 0.5s ease forwards;
            opacity: 0;
            transform: translateY(10px);
        }
        .card-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 1200px;">
        <nav class="navbar stagger-in">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <img src="FCaMS.jpg.jpeg" alt="Logo" style="height: 50px; border-radius: 8px;">
                <a href="index.php" class="logo">FCaMS Admin</a>
            </div>
            <div class="nav-links">
                <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </nav>

        <?php if ($message): ?>
            <div class="glass-card stagger-in" style="border-left: 4px solid var(--success); padding: 1rem; margin-bottom: 2rem;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($view_team): ?>
            <!-- Team Detail View -->
            <div class="glass-card stagger-in" style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <a href="dashboard_admin.php?tab=teams" style="color: var(--text-muted); text-decoration: none; font-size: 0.9rem;">&larr; Back to List</a>
                        <h2 style="margin-top: 0.5rem;"><?php echo htmlspecialchars($view_team['name']); ?></h2>
                        <p style="color: var(--primary-color);">
                            <?php echo htmlspecialchars($view_team['department']); ?> &bull; <?php echo htmlspecialchars($view_team['sport_category']); ?>
                        </p>
                        <div style="margin-top: 1rem;">
                            <span class="badge badge-<?php echo $view_team['status']; ?>">
                                <?php echo ucfirst($view_team['status']); ?>
                            </span>
                            <a href="export.php?team_id=<?php echo $view_team['id']; ?>" class="btn btn-sm btn-secondary" style="margin-left: 1rem;">Download CSV</a>
                        </div>
                    </div>
                     <div style="display: flex; gap: 0.5rem;">
                        <?php if ($view_team['status'] !== 'approved'): ?>
                            <a href="dashboard_admin.php?action=approve&id=<?php echo $view_team['id']; ?>&view_team=<?php echo $view_team['id']; ?>" class="btn btn-sm" style="background: var(--success); color: white;">Approve</a>
                        <?php endif; ?>
                        <?php if ($view_team['status'] !== 'rejected'): ?>
                            <a href="dashboard_admin.php?action=reject&id=<?php echo $view_team['id']; ?>&view_team=<?php echo $view_team['id']; ?>" class="btn btn-sm btn-danger">Reject</a>
                        <?php endif; ?>
                    </div>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--glass-border); margin: 1.5rem 0;">

                <h3>Registered Players</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Position</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($team_players) > 0): ?>
                                <?php foreach ($team_players as $player): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($player['jersey_number']); ?></td>
                                        <td><?php echo htmlspecialchars($player['name']); ?></td>
                                        <td><?php echo htmlspecialchars($player['position'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; color: var(--text-muted);">No players registered yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            
            <div class="admin-nav stagger-in">
                <a href="dashboard_admin.php?tab=teams" class="admin-nav-item <?php echo $tab === 'teams' ? 'active' : ''; ?>">Teams</a>
                <a href="dashboard_admin.php?tab=reps" class="admin-nav-item <?php echo $tab === 'reps' ? 'active' : ''; ?>">Reps</a>
                <a href="dashboard_admin.php?tab=fixtures" class="admin-nav-item <?php echo $tab === 'fixtures' ? 'active' : ''; ?>">Matches & Scores</a>
                <a href="dashboard_admin.php?tab=records" class="admin-nav-item <?php echo $tab === 'records' ? 'active' : ''; ?>">Broadcast Records</a>
                <a href="dashboard_admin.php?tab=settings" class="admin-nav-item <?php echo $tab === 'settings' ? 'active' : ''; ?>">Settings</a>
            </div>

            <?php if ($tab === 'teams'): ?>
                <!-- Teams View -->
                <div class="glass-card stagger-in">
                    <div style="display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 1.5rem; gap: 1rem;">
                        <h2>Registered Teams</h2>
                        <form action="dashboard_admin.php" method="GET" style="display: flex; gap: 0.5rem;">
                            <input type="hidden" name="tab" value="teams">
                            <select name="sport" class="form-control" style="width: auto; padding: 0.4rem;" onchange="this.form.submit()">
                                <option value="">All Sports</option>
                                <option value="Football" <?php echo $filter_sport == 'Football' ? 'selected' : ''; ?>>Football</option>
                                <option value="Basketball" <?php echo $filter_sport == 'Basketball' ? 'selected' : ''; ?>>Basketball</option>
                                <option value="Netball" <?php echo $filter_sport == 'Netball' ? 'selected' : ''; ?>>Netball</option>
                                <option value="Volleyball" <?php echo $filter_sport == 'Volleyball' ? 'selected' : ''; ?>>Volleyball</option>
                            </select>
                            <select name="status" class="form-control" style="width: auto; padding: 0.4rem;" onchange="this.form.submit()">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $filter_status == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $filter_status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </form>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Logo</th>
                                    <th>Team Name</th>
                                    <th>Department</th>
                                    <th>Sport</th>
                                    <th>Rep Number</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($teams) > 0): ?>
                                    <?php foreach ($teams as $team): ?>
                                        <tr>
                                            <td>
                                                <?php if ($team['logo_path']): ?>
                                                    <img src="<?php echo htmlspecialchars($team['logo_path']); ?>" style="width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--glass-border);">
                                                <?php else: ?>
                                                    <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: bold;">
                                                        ?
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="dashboard_admin.php?view_team=<?php echo $team['id']; ?>" style="color: white; font-weight: 500;">
                                                    <?php echo htmlspecialchars($team['name']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($team['department']); ?></td>
                                            <td><?php echo htmlspecialchars($team['sport_category']); ?></td>
                                            <td><?php echo htmlspecialchars($team['rep_number']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $team['status']; ?>">
                                                    <?php echo ucfirst($team['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="dashboard_admin.php?view_team=<?php echo $team['id']; ?>" class="btn-sm btn-secondary">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 2rem;">No teams found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'reps'): ?>
                <!-- Reps View -->
                <div class="glass-card stagger-in">
                    <h2>Department Representatives</h2>
                     <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Manage access for department reps.</p>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rep Number</th>
                                    <th>Full Name</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reps as $rep): ?>
                                    <tr>
                                        <td><strong style="color: var(--primary-color);"><?php echo htmlspecialchars($rep['rep_number']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rep['fullname']); ?></td>
                                        <td><?php echo htmlspecialchars($rep['department'] ?? 'N/A'); ?></td>
                                        <td><span class="badge badge-<?php echo $rep['status']; ?>"><?php echo ucfirst($rep['status']); ?></span></td>
                                        <td>
                                            <div style="display: flex; gap: 0.5rem;">
                                                <?php if ($rep['status'] !== 'approved'): ?>
                                                    <a href="dashboard_admin.php?tab=reps&rep_action=approve&rep_id=<?php echo $rep['id']; ?>" class="btn-sm" style="background: var(--success); color: white; text-decoration: none;">Approve</a>
                                                <?php endif; ?>
                                                <?php if ($rep['status'] !== 'rejected'): ?>
                                                    <a href="dashboard_admin.php?tab=reps&rep_action=reject&rep_id=<?php echo $rep['id']; ?>" class="btn-sm btn-danger" style="text-decoration: none;">Reject</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'fixtures'): ?>
                <!-- Fixtures View -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div class="glass-card stagger-in">
                        <h2>Manual Fixture</h2>
                        <form action="dashboard_admin.php?tab=fixtures" method="POST" style="display: grid; gap: 1rem; margin-top: 1.5rem;">
                            <input type="hidden" name="action" value="add_fixture">
                            <div class="form-group">
                                <label>Team A</label>
                                <select name="team_a_id" class="form-control" required>
                                    <option value="">-- Select Registered Team --</option>
                                    <?php foreach ($approved_teams as $at): ?>
                                        <option value="<?php echo $at['id']; ?>"><?php echo htmlspecialchars($at['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Team B</label>
                                <select name="team_b_id" class="form-control" required>
                                    <option value="">-- Select Registered Team --</option>
                                    <?php foreach ($approved_teams as $at): ?>
                                        <option value="<?php echo $at['id']; ?>"><?php echo htmlspecialchars($at['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Sport Category</label>
                                <select name="sport_category" class="form-control" required>
                                    <option value="Football">Football</option>
                                    <option value="Basketball">Basketball</option>
                                    <option value="Netball">Netball</option>
                                    <option value="Volleyball">Volleyball</option>
                                    <option value="Tennis">Tennis</option>
                                    <option value="Athletics">Athletics</option>
                                    <option value="Swimming">Swimming</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Match Date/Time</label>
                                <input type="datetime-local" name="match_date" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Create Fixture</button>
                        </form>
                    </div>

                    <div class="glass-card stagger-in">
                        <h2>Auto-Randomize</h2>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">Automatically pair all approved teams in a category. (Limit: 3 tries)</p>
                        <form action="dashboard_admin.php?tab=fixtures" method="POST" style="display: grid; gap: 1rem;">
                            <input type="hidden" name="action" value="random_fixture">
                            <div class="form-group">
                                <label>Select Sport to Randomize</label>
                                <select name="random_sport" class="form-control" required>
                                    <option value="Football">Football</option>
                                    <option value="Basketball">Basketball</option>
                                    <option value="Netball">Netball</option>
                                    <option value="Volleyball">Volleyball</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Common Match Date</label>
                                <input type="datetime-local" name="random_date" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-secondary" style="border: 2px dashed rgba(255,255,255,0.2);">Shuffle & Randomize Pairs</button>
                            <p style="font-size: 0.8rem; text-align: center; color: var(--text-muted);">Attempts used: <?php echo $_SESSION['random_count'] ?? 0; ?>/3</p>
                        </form>
                    </div>
                </div>

                <div class="glass-card stagger-in" style="margin-top: 2rem;">
                    <h2>Manage Scores & Status</h2>
                    <div class="table-container" style="margin-top: 1.5rem;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Match</th>
                                    <th>Sport</th>
                                    <th>Date</th>
                                    <th>Score</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fixtures as $f): ?>
                                    <form action="dashboard_admin.php?tab=fixtures" method="POST">
                                        <input type="hidden" name="action" value="update_score">
                                        <input type="hidden" name="fixture_id" value="<?php echo $f['id']; ?>">
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars($f['team_a_real'] ?: $f['team_a_name']); ?> 
                                                <strong style="color: var(--primary-color);">vs</strong> 
                                                <?php echo htmlspecialchars($f['team_b_real'] ?: $f['team_b_name']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($f['sport_category']); ?></td>
                                            <td><small><?php echo date('M d, H:i', strtotime($f['match_date'])); ?></small></td>
                                            <td>
                                                <input type="number" name="score_a" value="<?php echo $f['score_a']; ?>" style="width: 45px; background: rgba(0,0,0,0.3); color: white; border: 1px solid var(--glass-border); border-radius: 4px; padding: 2px;">
                                                -
                                                <input type="number" name="score_b" value="<?php echo $f['score_b']; ?>" style="width: 45px; background: rgba(0,0,0,0.3); color: white; border: 1px solid var(--glass-border); border-radius: 4px; padding: 2px;">
                                            </td>
                                            <td>
                                                <select name="match_status" class="form-control" style="width: auto; padding: 0.2rem; font-size: 0.8rem;">
                                                    <option value="upcoming" <?php echo $f['match_status'] == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                                    <option value="live" <?php echo $f['match_status'] == 'live' ? 'selected' : ''; ?>>Live</option>
                                                    <option value="finished" <?php echo $f['match_status'] == 'finished' ? 'selected' : ''; ?>>Finished</option>
                                                </select>
                                            </td>
                                            <td><button type="submit" class="btn btn-sm btn-secondary">Update</button></td>
                                        </tr>
                                    </form>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($tab === 'records'): ?>
                <!-- Records View -->
                <div class="glass-card stagger-in" style="margin-bottom: 2rem;">
                    <h2>Broadcast Winners & Media</h2>
                    <p style="color: var(--text-muted);">Broadcast images with descriptions of previous winners and sports moments.</p>
                    
                    <form action="dashboard_admin.php?tab=records" method="POST" enctype="multipart/form-data" style="margin-top: 1.5rem;">
                        <input type="hidden" name="action" value="save_record">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
                            <div class="form-group">
                                <label>Record Title</label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. 2025 Football Champions" required>
                            </div>
                            <div class="form-group">
                                <label>Record Type</label>
                                <select name="record_type" class="form-control">
                                    <option value="winner">Winner Announcement</option>
                                    <option value="gallery">Gallery/Media Post</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Event Year</label>
                                <input type="number" name="display_year" class="form-control" placeholder="2025" value="<?php echo date('Y'); ?>">
                            </div>
                            <div class="form-group">
                                <label>Upload Media (Image)</label>
                                <input type="file" name="record_image" class="form-control" accept="image/*" required>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label>Description / Details</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Describe the achievement or moment..."></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Broadcast to Site</button>
                    </form>
                </div>

                <div class="glass-card stagger-in">
                    <h2>Recent Broadcasts</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem; margin-top: 1.5rem;">
                        <?php foreach ($records as $r): ?>
                            <div style="background: rgba(0,0,0,0.3); border-radius: 12px; overflow: hidden; border: 1px solid var(--glass-border);">
                                <img src="<?php echo htmlspecialchars($r['image_path']); ?>" style="width: 100%; height: 120px; object-fit: cover;">
                                <div style="padding: 0.75rem;">
                                    <h5 style="margin-bottom: 0.25rem; font-size: 0.9rem;"><?php echo htmlspecialchars($r['title']); ?></h5>
                                    <span class="card-badge" style="background: <?php echo $r['record_type'] == 'winner' ? '#fbbf24' : '#6366f1'; ?>; color: black; font-size: 0.6rem;">
                                        <?php echo $r['record_type']; ?>
                                    </span>
                                    <a href="dashboard_admin.php?tab=records&delete_record=<?php echo $r['id']; ?>" style="color: #ef4444; font-size: 0.75rem; display: block; margin-top: 0.5rem; text-decoration: none;">Delete</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($tab === 'settings'): ?>
                <!-- Settings View -->
                <div class="glass-card stagger-in">
                    <h2>System Settings</h2>
                    <p style="color: var(--text-muted); margin-bottom: 2rem;">Global controls for the sports portal.</p>
                    
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border);">
                            <div>
                                <h4 style="margin-bottom: 0.25rem;">Team Registration</h4>
                                <p style="color: var(--text-muted); font-size: 0.9rem;">Enable or disable new team registrations by reps.</p>
                            </div>
                            <a href="dashboard_admin.php?tab=settings&toggle_lock=1" class="btn <?php echo $is_locked ? 'btn-danger' : 'btn-primary'; ?>" style="min-width: 150px;">
                                <?php echo $is_locked ? 'Unlock Registration' : 'Lock Registration'; ?>
                            </a>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2); padding: 1.5rem; border-radius: 12px; border: 1px solid var(--glass-border);">
                            <div>
                                <h4 style="margin-bottom: 0.25rem;">Export Data</h4>
                                <p style="color: var(--text-muted); font-size: 0.9rem;">Download a full CSV of all registered teams and players.</p>
                            </div>
                            <a href="export.php?all=1" class="btn btn-secondary">Export All Teams</a>
                        </div>
                    </div>

                    <h2 style="margin-top: 4rem; margin-bottom: 2rem;">Admin Account</h2>
                    <div class="glass-card" style="background: rgba(15, 23, 42, 0.4); border: 1px solid var(--glass-border);">
                        <form action="dashboard_admin.php?tab=settings" method="POST">
                            <input type="hidden" name="action" value="update_admin_profile">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                <div class="form-group">
                                    <label>Display Name</label>
                                    <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($_SESSION['fullname']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Login Email / Identifier</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>New Password (Leave blank to keep current)</label>
                                    <div class="password-wrapper">
                                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="••••••••">
                                        <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                            <svg viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: currentColor;"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <div class="password-wrapper">
                                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="••••••••">
                                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                            <svg viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: currentColor;"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">Securely Update Credentials</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
            } else {
                input.type = "password";
            }
        }
    </script>
</body>
</html>
