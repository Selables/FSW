<?php
require_once 'config.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'rep') {
    redirect('login.php');
}

$rep_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Check Registration Lock
$is_locked = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'registration_locked'")->fetchColumn() === '1';

// Handle Team Registration / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_team') {
    if ($is_locked) {
        $error = "Registration is currently locked. No changes allowed.";
    } else {
        $name = trim($_POST['name']);
        $dept = trim($_POST['department']);
        $sport = trim($_POST['sport_category']);
        $team_id = $_POST['team_id'] ?? null;
        $logo_path = $_POST['current_logo'] ?? null;

        // Handle File Upload
        if (isset($_FILES['team_logo']) && $_FILES['team_logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'assets/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $filename = uniqid() . '_' . basename($_FILES['team_logo']['name']);
            $targetPath = $uploadDir . $filename;
            
            if (move_uploaded_file($_FILES['team_logo']['tmp_name'], $targetPath)) {
                $logo_path = $targetPath;
            }
        }

        if ($team_id) {
            // Update
            $stmt = $pdo->prepare("UPDATE teams SET name=?, department=?, sport_category=?, logo_path=? WHERE id=? AND rep_id=?");
            $stmt->execute([$name, $dept, $sport, $logo_path, $team_id, $rep_id]);
            $message = "Team updated successfully!";
        } else {
            // Insert
            // Check if already has team (Single team MVP)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM teams WHERE rep_id = ?");
            $stmt->execute([$rep_id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "You already have a team registered.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO teams (rep_id, name, department, sport_category, logo_path) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$rep_id, $name, $dept, $sport, $logo_path]);
                $message = "Team registered successfully!";
            }
        }
    }
}

// Handle Add Player
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_player') {
    if ($is_locked) {
        $error = "Registration is currently locked.";
    } else {
        $team_id = $_POST['team_id'];
        $p_name = trim($_POST['player_name']);
        $p_jersey = intval($_POST['jersey_number']);
        $p_pos = trim($_POST['position']);

        // Verify ownership
        $stmt = $pdo->prepare("SELECT id FROM teams WHERE id=? AND rep_id=?");
        $stmt->execute([$team_id, $rep_id]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO players (team_id, name, jersey_number, position) VALUES (?, ?, ?, ?)");
            $stmt->execute([$team_id, $p_name, $p_jersey, $p_pos]);
            $message = "Player added!";
        } else {
            $error = "Unauthorized.";
        }
    }
}

// Handle Delete Player
if (isset($_GET['delete_player'])) {
    if ($is_locked) {
        $error = "Registration is currently locked.";
    } else {
        $player_id = $_GET['delete_player'];
        // Verify ownership via join
        $stmt = $pdo->prepare("DELETE p FROM players p JOIN teams t ON p.team_id = t.id WHERE p.id = ? AND t.rep_id = ?");
        $stmt->execute([$player_id, $rep_id]);
        $message = "Player removed.";
    }
}

// Fetch Data
$stmt = $pdo->prepare("SELECT * FROM teams WHERE rep_id = ?");
$stmt->execute([$rep_id]);
$my_team = $stmt->fetch();

$players = [];
if ($my_team) {
    $stmt = $pdo->prepare("SELECT * FROM players WHERE team_id = ? ORDER BY jersey_number ASC");
    $stmt->execute([$my_team['id']]);
    $players = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rep Dashboard | FCaMS</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <nav class="navbar stagger-in">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <img src="FCaMS.jpg.jpeg" alt="Logo" style="height: 50px; border-radius: 8px;">
                <a href="index.php" class="logo">FCaMS Sport</a>
            </div>
            <div class="nav-links">
                <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </nav>

        <div class="rep-hero stagger-in bg-cinematic-action">
            <h1 style="color: white; margin-bottom: 0.5rem;">Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?></h1>
            <p style="color: var(--text-muted); font-size: 1.1rem;">
                Representative ID: <strong style="color: var(--primary-color);"><?php echo htmlspecialchars($_SESSION['rep_number']); ?></strong>
            </p>
        </div>

        <?php if ($is_locked): ?>
            <div class="glass-card stagger-in" style="border-left: 4px solid var(--warning); padding: 1rem; margin-bottom: 2rem; background: rgba(245, 158, 11, 0.1);">
                <strong>Registration Locked:</strong> The deadline has passed. You can no longer edit your team or players.
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="glass-card stagger-in" style="border-left: 4px solid var(--success); padding: 1rem; margin-bottom: 2rem;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="glass-card stagger-in" style="border-left: 4px solid var(--danger); padding: 1rem; margin-bottom: 2rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid stagger-in">
            <!-- Sidebar / Team Info -->
            <aside>
                <div class="glass-card" style="position: sticky; top: 2rem;">
                    <h2 style="margin-bottom: 1.5rem;">My Team</h2>
                    
                    <?php if ($my_team): ?>
                        <div style="text-align: center; margin-bottom: 1.5rem;">
                            <?php if ($my_team['logo_path']): ?>
                                <img src="<?php echo htmlspecialchars($my_team['logo_path']); ?>" class="team-logo" style="margin: 0 auto 1rem auto; width: 100px; height: 100px; object-fit: cover; border-radius: 50%;">
                            <?php else: ?>
                                <div class="team-logo-placeholder" style="margin: 0 auto 1rem auto;">
                                    <?php echo strtoupper(substr($my_team['name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($my_team['name']); ?></h3>
                            <p style="color: var(--text-muted);"><?php echo htmlspecialchars($my_team['department']); ?></p>
                            
                            <div style="margin-top: 1rem;">
                                <span class="badge badge-<?php echo $my_team['status']; ?>">
                                    Status: <?php echo ucfirst($my_team['status']); ?>
                                </span>
                            </div>
                        </div>
                        <?php if (!$is_locked): ?>
                            <button onclick="document.getElementById('teamForm').style.display='block'" class="btn btn-secondary" style="width: 100%;">Edit Team Details</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: var(--text-muted); margin-bottom: 1rem;">No team registered yet.</p>
                        <?php if (!$is_locked): ?>
                            <button onclick="document.getElementById('teamForm').style.display='block'" class="btn btn-primary" style="width: 100%;">Register Team</button>
                        <?php else: ?>
                            <p style="color: var(--danger); font-weight: 600;">Registration is closed.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- Main Content -->
            <main>
                <!-- Team Registration Form -->
                <div id="teamForm" class="glass-card" style="display: <?php echo $my_team ? 'none' : 'block'; ?>; margin-bottom: 2rem;">
                    <h3 style="margin-bottom: 1.5rem;"><?php echo $my_team ? 'Edit Team Details' : 'Register New Team'; ?></h3>
                    <form action="dashboard_rep.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="save_team">
                        <?php if ($my_team): ?>
                            <input type="hidden" name="team_id" value="<?php echo $my_team['id']; ?>">
                            <input type="hidden" name="current_logo" value="<?php echo $my_team['logo_path']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Team Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Computing Warriors" value="<?php echo $my_team['name'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Department / Course</label>
                            <input type="text" name="department" class="form-control" placeholder="e.g. B.Sc. Computer Science" value="<?php echo $my_team['department'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Sport Category</label>
                            <select name="sport_category" class="form-control" required>
                                <option value="Football" <?php echo ($my_team['sport_category'] ?? '') == 'Football' ? 'selected' : ''; ?>>Football</option>
                                <option value="Basketball" <?php echo ($my_team['sport_category'] ?? '') == 'Basketball' ? 'selected' : ''; ?>>Basketball</option>
                                <option value="Netball" <?php echo ($my_team['sport_category'] ?? '') == 'Netball' ? 'selected' : ''; ?>>Netball</option>
                                <option value="Volleyball" <?php echo ($my_team['sport_category'] ?? '') == 'Volleyball' ? 'selected' : ''; ?>>Volleyball</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Team Logo (Optional)</label>
                            <input type="file" name="team_logo" class="form-control" accept="image/*" style="padding: 0.5rem;">
                        </div>
                        <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                            <button type="submit" class="btn btn-primary">Save Team Information</button>
                            <?php if ($my_team): ?>
                                <button type="button" onclick="document.getElementById('teamForm').style.display='none'" class="btn btn-secondary">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Players Section -->
                <?php if ($my_team): ?>
                    <div class="glass-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                            <h3>Team Squad</h3>
                            <?php if (!$is_locked): ?>
                                <button onclick="document.getElementById('playerForm').style.display = document.getElementById('playerForm').style.display === 'none' ? 'block' : 'none'" class="btn btn-sm btn-primary">+ Add New Player</button>
                            <?php endif; ?>
                        </div>

                        <!-- Add Player Form -->
                        <div id="playerForm" style="display: none; background: rgba(0,0,0,0.2); padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border: 1px solid var(--glass-border);">
                            <h4 style="margin-bottom: 1rem;">New Player Details</h4>
                            <form action="dashboard_rep.php" method="POST" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <input type="hidden" name="action" value="add_player">
                                <input type="hidden" name="team_id" value="<?php echo $my_team['id']; ?>">
                                <input type="text" name="player_name" placeholder="Player Full Name" class="form-control" style="flex: 2; min-width: 200px;" required>
                                <input type="number" name="jersey_number" placeholder="Jersey #" class="form-control" style="flex: 1; min-width: 80px;" required>
                                <input type="text" name="position" placeholder="Position" class="form-control" style="flex: 1; min-width: 120px;">
                                <button type="submit" class="btn btn-success" style="background: var(--success); color: white; border: none; padding: 0.5rem 1.5rem;">Add Player</button>
                            </form>
                        </div>

                        <!-- Player List -->
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Position</th>
                                        <?php if (!$is_locked): ?>
                                            <th>Action</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($players) > 0): ?>
                                        <?php foreach ($players as $player): ?>
                                            <tr>
                                                <td style="font-weight: bold; color: var(--primary-color);"><?php echo htmlspecialchars($player['jersey_number']); ?></td>
                                                <td><?php echo htmlspecialchars($player['name']); ?></td>
                                                <td><?php echo htmlspecialchars($player['player_position'] ?? ($player['position'] ?? '-')); ?></td>
                                                <?php if (!$is_locked): ?>
                                                    <td>
                                                        <a href="dashboard_rep.php?delete_player=<?php echo $player['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Remove this player from the squad?')">Remove</a>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 3rem;">No players added to the squad yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
