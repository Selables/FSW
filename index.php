<?php
require_once 'config.php';

// Fetch approved teams
$stmt = $pdo->prepare("SELECT * FROM teams WHERE status = 'approved' ORDER BY name ASC");
$stmt->execute();
$teams = $stmt->fetchAll();

// Fetch Fixtures (Live and Upcoming)
$stmt = $pdo->prepare("SELECT f.*, t1.name as team_a_real, t2.name as team_b_real, t1.logo_path as logo_a, t2.logo_path as logo_b 
                      FROM fixtures f 
                      LEFT JOIN teams t1 ON f.team_a_id = t1.id 
                      LEFT JOIN teams t2 ON f.team_b_id = t2.id 
                      WHERE match_status IN ('live', 'upcoming')
                      ORDER BY match_status DESC, match_date ASC");
$stmt->execute();
$fixtures = $stmt->fetchAll();

// Fetch Media Records
$stmt = $pdo->prepare("SELECT * FROM records ORDER BY created_at DESC");
$stmt->execute();
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FCaMS Sports Portal - Live scores, fixtures and records.">
    <title>FCaMS Sports | Faculty Competition</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .match-card {
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid var(--glass-border);
            padding: 1.5rem;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }
        .match-card:hover { transform: translateY(-3px); background: rgba(15, 23, 42, 0.6); }
        .live-tag {
            background: #ef4444;
            color: white;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar fade-in">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <img src="FCaMS.jpg.jpeg" alt="FCaMS Logo" style="height: 50px; border-radius: 8px;">
                <a href="index.php" class="logo">FCaMS Sport Web</a>
            </div>
            <div class="nav-links">
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo isAdmin() ? 'dashboard_admin.php' : 'dashboard_rep.php'; ?>">Dashboard</a>
                    <a href="logout.php" class="btn btn-secondary btn-sm" style="margin-left: 1rem;">Logout</a>
                <?php else: ?>
                    <a href="signup.php" class="btn btn-secondary btn-sm">Sign Up</a>
                    <a href="login.php" class="btn btn-primary btn-sm">Rep Login</a>
                <?php endif; ?>
            </div>
        </nav>

        <header class="hero-section fade-in" style="text-align: center; padding: 4rem 2rem; border-radius: 30px; margin-bottom: 4rem; position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; min-height: 350px; box-shadow: 0 20px 50px rgba(0,0,0,0.4); background: linear-gradient(rgba(15, 23, 42, 0.4), rgba(15, 23, 42, 0.7)), url('assets/images/football-bg.jpg'), url('https://images.unsplash.com/photo-1574629810360-7efbbe195018?q=80&w=2000&auto=format&fit=crop'); background-size: cover; background-position: center;">
            <div style="position: relative; z-index: 10;">
                <h1 style="font-size: 5rem; margin-bottom: 1.5rem; color: white; text-shadow: 0 4px 20px rgba(0,0,0,0.6); font-weight: 800;">
                    Faculty Sports <span style="color: var(--primary-color);" id="headerYear">2026</span>
                </h1>
                <p style="color: #f1f5f9; font-size: 1.8rem; max-width: 850px; margin: 0 auto 3.5rem; font-weight: 500; text-shadow: 0 2px 10px rgba(0,0,0,0.5); line-height: 1.4;">
                    The ultimate battle for dominance in computing and mathematics.
                </p>
                <?php if (!isLoggedIn()): ?>
                    <div style="display: flex; gap: 1.5rem; justify-content: center;">
                        <a href="signup.php" class="btn btn-primary" style="padding: 1.25rem 3rem; font-size: 1.1rem; box-shadow: 0 15px 30px rgba(99, 102, 241, 0.4);">Register Your Department</a>
                        <a href="#teams" class="btn btn-secondary" style="padding: 1.25rem 3rem; font-size: 1.1rem;">View Contenders</a>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <!-- Live Matches & Fixtures -->
        <?php if (!empty($fixtures)): ?>
        <section style="margin-bottom: 5rem;" class="fade-in">
            <h2 style="margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem;">
                <span style="width: 10px; height: 30px; background: var(--secondary-color); border-radius: 5px;"></span>
                Matches & Live Scores
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem;">
                <?php foreach ($fixtures as $f): ?>
                <div class="match-card">
                    <div style="flex: 1; text-align: center;">
                        <img src="<?php echo $f['logo_a'] ?: 'assets/img/sports-hero.jpg'; ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; margin-bottom: 0.5rem; border: 2px solid var(--glass-border);">
                        <div style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($f['team_a_real'] ?: $f['team_a_name']); ?></div>
                    </div>
                    
                    <div style="padding: 0 2rem; text-align: center;">
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($f['sport_category']); ?>
                            <?php if ($f['match_status'] === 'live'): ?><span class="live-tag">Live</span><?php endif; ?>
                        </div>
                        <div style="font-size: 2rem; font-weight: 800; letter-spacing: 5px;">
                            <?php echo $f['score_a']; ?> - <?php echo $f['score_b']; ?>
                        </div>
                        <div style="font-size: 0.75rem; margin-top: 0.5rem;">
                            <?php echo date('M d, H:i', strtotime($f['match_date'])); ?>
                        </div>
                    </div>

                    <div style="flex: 1; text-align: center;">
                        <img src="<?php echo $f['logo_b'] ?: 'assets/img/sports-hero.jpg'; ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; margin-bottom: 0.5rem; border: 2px solid var(--glass-border);">
                        <div style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($f['team_b_real'] ?: $f['team_b_name']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Teams Section -->
        <section id="teams" style="margin-bottom: 5rem;">
            <h2 style="margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem;">
                <span style="width: 10px; height: 30px; background: var(--primary-color); border-radius: 5px;"></span>
                Participating Departments
            </h2>
            <div class="team-grid">
                <?php foreach ($teams as $team): ?>
                    <div class="glass-card team-card fade-in" style="text-align: center; padding: 2rem;">
                        <div class="team-logo-placeholder" style="margin: 0 auto 1.5rem auto;">
                            <?php if ($team['logo_path']): ?>
                                <img src="<?php echo htmlspecialchars($team['logo_path']); ?>" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($team['name']); ?></h3>
                        <p style="color: var(--text-muted); font-size: 0.9rem;"><?php echo htmlspecialchars($team['department']); ?></p>
                        <span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color); margin-top: 1rem;">
                            <?php echo htmlspecialchars($team['sport_category']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Records & Gallery -->
        <?php if (!empty($records)): ?>
        <section style="margin-bottom: 5rem;" class="fade-in">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="display: flex; align-items: center; gap: 1rem;">
                    <span style="width: 10px; height: 30px; background: #fbbf24; border-radius: 5px;"></span>
                    Hall of Records & Winners
                </h2>
                <a href="gallery.php" class="btn btn-secondary btn-sm">View Full Gallery &rarr;</a>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                <?php 
                // Show only 3 items on home page
                $display_records = array_slice($records, 0, 3);
                foreach ($display_records as $r): 
                ?>
                <a href="gallery.php?search=<?php echo urlencode($r['title']); ?>" style="text-decoration: none; color: inherit;">
                    <div class="glass-card fade-in" style="padding: 0; overflow: hidden; border-radius: 20px; height: 100%; display: flex; flex-direction: column;">
                        <div style="height: 220px; background: #0f172a; display: flex; align-items: center; justify-content: center; overflow: hidden; border-bottom: 1px solid var(--glass-border);">
                            <img src="<?php echo htmlspecialchars($r['image_path']); ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                        <div style="padding: 1.5rem; flex-grow: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                <h3 style="font-size: 1.25rem;"><?php echo htmlspecialchars($r['title']); ?></h3>
                                <span style="background: <?php echo $r['record_type'] == 'winner' ? '#fbbf24' : 'var(--primary-color)'; ?>; color: black; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.7rem; font-weight: 800;">
                                    <?php echo strtoupper($r['record_type']); ?>
                                </span>
                            </div>
                            <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-bottom: 1rem;">
                                <?php echo nl2br(htmlspecialchars(substr($r['description'], 0, 100))) . (strlen($r['description']) > 100 ? '...' : ''); ?>
                            </p>
                            <div style="margin-top: auto; font-size: 0.8rem; color: var(--text-muted); font-weight: 600;">
                                YEAR: <?php echo $r['display_year']; ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        
        <footer style="margin-top: 8rem; padding: 5rem 0; border-top: 1px solid var(--glass-border); text-align: center; color: var(--text-muted);">
            <div style="margin-bottom: 2rem;">
                <img src="FCaMS.jpg.jpeg" style="height: 60px; filter: grayscale(0.5); opacity: 0.7;">
            </div>
            <p style="font-size: 1.1rem; margin-bottom: 1rem;">
                &copy; <span id="currentYearDisplay">2026</span> Faculty of Computing and Mathematical Sciences. All rights reserved.
            </p>
            <p style="font-size: 0.9rem; letter-spacing: 1px; color: var(--primary-color); font-weight: 600;">
                Developed by Founder Of FCaMS St. Selables
            </p>
        </div>
    </footer>

    <script>
        // Automatic Year Management
        const currentYear = new Date().getFullYear();
        document.getElementById('currentYearDisplay').textContent = currentYear;
        
        // Update Hero year if it matches current real year logic (proactive scaling)
        const headerYearElem = document.getElementById('headerYear');
        if (headerYearElem) {
            headerYearElem.textContent = currentYear;
        }
    </script>
</body>
</html>
