<?php
require_once 'config.php';

$search = $_GET['search'] ?? '';
$year = $_GET['year'] ?? '';

$query = "SELECT * FROM records WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($year) {
    $query .= " AND display_year = ?";
    $params[] = $year;
}

$query .= " ORDER BY display_year DESC, created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get unique years for the filter
$years = $pdo->query("SELECT DISTINCT display_year FROM records ORDER BY display_year DESC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Gallery | FCaMS Hall of Fame</title>
    <link rel="icon" type="image/jpeg" href="FCaMS.jpg.jpeg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .gallery-image-container {
            width: 100%;
            height: 350px;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-bottom: 1px solid var(--glass-border);
        }
        .gallery-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.5s ease;
        }
        .gallery-card:hover .gallery-image {
            transform: scale(1.05);
        }
        .filter-section {
            display: flex;
            gap: 1rem;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        .search-input {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            min-width: 300px;
            outline: none;
            transition: border-color 0.3s;
        }
        .search-input:focus {
            border-color: var(--primary-color);
        }
        .year-select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: white;
            padding: 0.8rem;
            border-radius: 12px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar fade-in">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <img src="FCaMS.jpg.jpeg" alt="Logo" style="height: 50px; border-radius: 8px;">
                <a href="index.php" class="logo">FCaMS Sport Web</a>
            </div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo isAdmin() ? 'dashboard_admin.php' : 'dashboard_rep.php'; ?>">Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-sm">Login</a>
                <?php endif; ?>
            </div>
        </nav>

        <header style="text-align: center; margin: 4rem 0;">
            <h1 style="font-size: 3.5rem; margin-bottom: 1rem;">Hall of <span style="color: var(--primary-color);">Records</span></h1>
            <p style="color: var(--text-muted); font-size: 1.2rem;">Celebrating our champions and historic moments.</p>
        </header>

        <section>
            <form action="gallery.php" method="GET" class="filter-section fade-in">
                <input type="text" name="search" class="search-input" placeholder="Search records (e.g. Best Predictor...)" value="<?php echo htmlspecialchars($search); ?>">
                <select name="year" class="year-select" onchange="this.form.submit()">
                    <option value="">All Years</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <?php if (empty($records)): ?>
                <div style="text-align: center; padding: 5rem; color: var(--text-muted);">
                    <h2 style="font-size: 2rem;">No records found.</h2>
                    <p>Try adjusting your search filters.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2.5rem;">
                    <?php foreach ($records as $r): ?>
                        <div class="glass-card gallery-card fade-in" style="padding: 0; overflow: hidden; border-radius: 25px;">
                            <div class="gallery-image-container">
                                <img src="<?php echo htmlspecialchars($r['image_path']); ?>" class="gallery-image" alt="<?php echo htmlspecialchars($r['title']); ?>">
                            </div>
                            <div style="padding: 2rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                    <h3 style="font-size: 1.4rem; font-weight: 700;"><?php echo htmlspecialchars($r['title']); ?></h3>
                                    <span style="background: <?php echo $r['record_type'] == 'winner' ? '#fbbf24' : 'var(--primary-color)'; ?>; color: black; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.7rem; font-weight: 800; letter-spacing: 1px;">
                                        <?php echo strtoupper($r['record_type']); ?>
                                    </span>
                                </div>
                                <p style="color: var(--text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
                                    <?php echo nl2br(htmlspecialchars($r['description'])); ?>
                                </p>
                                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--glass-border); pt-1; padding-top: 1rem;">
                                    <span style="color: var(--primary-color); font-weight: 700; font-size: 0.9rem;">YEAR: <?php echo $r['display_year']; ?></span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);"><?php echo date('M Y', strtotime($r['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <footer style="margin-top: 8rem; padding: 5rem 0; border-top: 1px solid var(--glass-border); text-align: center; color: var(--text-muted);">
            <p>&copy; <span id="year">2026</span> Faculty of Computing and Mathematical Sciences. All rights reserved.</p>
            <p style="color: var(--primary-color); margin-top: 0.5rem; font-weight: 600;">Developed by Founder Of FCaMS St. Selables</p>
        </footer>
    </div>
    <script>document.getElementById('year').textContent = new Date().getFullYear();</script>
</body>
</html>
