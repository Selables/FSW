<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    die("Unauthorized");
}

if (isset($_GET['team_id'])) {
    $team_id = $_GET['team_id'];
    
    // Fetch Team Info
    $stmt = $pdo->prepare("SELECT * FROM teams WHERE id = ?");
    $stmt->execute([$team_id]);
    $team = $stmt->fetch();
    
    if (!$team) die("Team not found");
    
    // Fetch Players
    $stmt = $pdo->prepare("SELECT name, jersey_number, position FROM players WHERE team_id = ? ORDER BY jersey_number ASC");
    $stmt->execute([$team_id]);
    $players = $stmt->fetchAll();
    
    $filename = "team_" . str_replace(' ', '_', $team['name']) . "_players.csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['Team Name', $team['name']]);
    fputcsv($output, ['Department', $team['department']]);
    fputcsv($output, ['Sport', $team['sport_category']]);
    fputcsv($output, []);
    fputcsv($output, ['Jersey #', 'Player Name', 'Position']);
    
    foreach ($players as $player) {
        fputcsv($output, [$player['jersey_number'], $player['name'], $player['position']]);
    }
    
    fclose($output);
    exit();
}

// Export All Teams
if (isset($_GET['all'])) {
    $filename = "fsw_all_teams_" . date('Y-m-d') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Team Name', 'Department', 'Sport', 'Status', 'Rep Email']);
    
    $stmt = $pdo->query("SELECT teams.*, users.email FROM teams JOIN users ON teams.rep_id = users.id ORDER BY teams.name ASC");
    while ($row = $stmt->fetch()) {
        fputcsv($output, [$row['name'], $row['department'], $row['sport_category'], $row['status'], $row['email']]);
    }
    
    fclose($output);
    exit();
}
?>
