<?php
// admin.php
require_once 'db_connect.php';

$message = "";

// Function to automatically calculate team standings
function recalculateStandings($pdo) {
    // Reset all teams stats
    $pdo->exec("UPDATE teams SET points = 0, goals_scored = 0, goals_conceded = 0");
    
    // Fetch all played matches
    $stmt = $pdo->query("SELECT * FROM matches WHERE team1_goals IS NOT NULL AND team2_goals IS NOT NULL");
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($matches as $m) {
        $t1_id = $m['team1_id'];
        $t2_id = $m['team2_id'];
        $t1_g = $m['team1_goals'];
        $t2_g = $m['team2_goals'];
        
        $t1_pts = 0; $t2_pts = 0;
        if ($t1_g > $t2_g) { $t1_pts = 3; }
        elseif ($t1_g < $t2_g) { $t2_pts = 3; }
        else { $t1_pts = 1; $t2_pts = 1; }
        
        // Update team 1
        $pdo->prepare("UPDATE teams SET points = points + ?, goals_scored = goals_scored + ?, goals_conceded = goals_conceded + ? WHERE id = ?")
            ->execute([$t1_pts, $t1_g, $t2_g, $t1_id]);
            
        // Update team 2
        $pdo->prepare("UPDATE teams SET points = points + ?, goals_scored = goals_scored + ?, goals_conceded = goals_conceded + ? WHERE id = ?")
            ->execute([$t2_pts, $t2_g, $t1_g, $t2_id]);
    }
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action: Add Team
    if ($action === 'add_team') {
        $class_name = trim($_POST['class_name'] ?? '');
        if (!empty($class_name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO teams (class_name) VALUES (?)");
                $stmt->execute([$class_name]);
                $message = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i>Team <strong>" . htmlspecialchars($class_name) . "</strong> added successfully!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } catch (PDOException $e) {
                // Check if duplicate entry
                if ($e->getCode() == 23000) {
                    $message = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>Team name already exists! Choose another name.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
                } else {
                    $message = "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
                }
            }
        }
    }

    // Action: Add Schedule Match
    if ($action === 'add_match') {
        $team1_id = $_POST['team1_id'] ?? '';
        $team2_id = $_POST['team2_id'] ?? '';
        $match_date = $_POST['match_date'] ?? '';
        
        if ($team1_id && $team2_id && $match_date) {
            if ($team1_id !== $team2_id) {
                $stmt = $pdo->prepare("INSERT INTO matches (team1_id, team2_id, match_date) VALUES (?, ?, ?)");
                $stmt->execute([$team1_id, $team2_id, $match_date]);
                $message = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i>Match scheduled successfully!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $message = "<div class='alert alert-warning alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i>A team cannot play against itself!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
    }

    // Action: Update Match Score
    if ($action === 'update_score') {
        $match_id = $_POST['match_id'] ?? '';
        $team1_goals = $_POST['team1_goals'] ?? '';
        $team2_goals = $_POST['team2_goals'] ?? '';
        
        if ($match_id !== '' && $team1_goals !== '' && $team2_goals !== '') {
            $stmt = $pdo->prepare("UPDATE matches SET team1_goals = ?, team2_goals = ? WHERE id = ?");
            $stmt->execute([$team1_goals, $team2_goals, $match_id]);
            
            // Recalculate standings strictly based on automated matches data
            recalculateStandings($pdo);
            $message = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i>Match score recorded and automated standings updated!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

// Fetch general data for options
$teams = $pdo->query("SELECT * FROM teams ORDER BY class_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch pending matches to record scores
$pending_matches = $pdo->query("
    SELECT m.*, t1.class_name as t1_name, t2.class_name as t2_name 
    FROM matches m 
    JOIN teams t1 ON m.team1_id = t1.id 
    JOIN teams t2 ON m.team2_id = t2.id 
    WHERE m.team1_goals IS NULL 
    ORDER BY m.match_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold"><i class="bi bi-gear-fill me-2 text-primary"></i>Admin Panel</h2>
        <p class="text-muted">Manage teams and tournament matches schedules</p>
    </div>
</div>

<?= $message ?>

<div class="row g-4">
    <!-- Add Team Section -->
    <div class="col-lg-4">
        <div class="glass-card h-100">
            <div class="card-header-styled">
                <h5 class="mb-0"><i class="bi bi-shield-plus me-2"></i> Register Team</h5>
            </div>
            <div class="p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="add_team">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted text-uppercase">Class / Team Name</label>
                        <input type="text" name="class_name" class="form-control" placeholder="e.g. Grade 3 - A" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-circle me-1"></i> Add Team
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Schedule Match Section -->
    <div class="col-lg-8">
        <div class="glass-card h-100">
            <div class="card-header-styled">
                <h5 class="mb-0"><i class="bi bi-calendar-plus me-2"></i> Schedule New Match</h5>
            </div>
            <div class="p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="add_match">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold small text-muted text-uppercase">Home Team</label>
                            <select name="team1_id" class="form-select" required>
                                <option value="" disabled selected>Select Team</option>
                                <?php foreach($teams as $team): ?>
                                    <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['class_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end justify-content-center pb-2">
                            <span class="fw-bold text-muted bg-light rounded-circle px-3 py-2 border">VS</span>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold small text-muted text-uppercase">Away Team</label>
                            <select name="team2_id" class="form-select" required>
                                <option value="" disabled selected>Select Team</option>
                                <?php foreach($teams as $team): ?>
                                    <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['class_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mt-4">
                            <label class="form-label fw-bold small text-muted text-uppercase">Match Date</label>
                            <input type="date" name="match_date" class="form-control" required>
                        </div>
                        <div class="col-md-6 mt-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-calendar-check me-1"></i> Add to Schedule
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Record Scores Section -->
    <div class="col-12">
        <div class="glass-card">
            <div class="card-header-styled bg-dark d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i> Record Match Results</h5>
                <span class="badge bg-light text-dark rounded-pill"><?= count($pending_matches) ?> Pending</span>
            </div>
            <div class="p-4">
                <?php if(empty($pending_matches)): ?>
                    <p class="text-muted text-center py-4 mb-0">
                        <i class="bi bi-check-all fs-2 d-block mb-2 text-success"></i>
                        All scheduled matches have been played and recorded.
                    </p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach($pending_matches as $match): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="card border border-light shadow-sm h-100 rounded-4">
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <div class="badge bg-secondary mb-2"><?= date('F j, Y', strtotime($match['match_date'])) ?></div>
                                    </div>
                                    <form method="POST" class="d-flex flex-column gap-3">
                                        <input type="hidden" name="action" value="update_score">
                                        <input type="hidden" name="match_id" value="<?= $match['id'] ?>">
                                        
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="fw-bold w-50 text-truncate" title="<?= htmlspecialchars($match['t1_name']) ?>"><?= htmlspecialchars($match['t1_name']) ?></span>
                                            <input type="number" name="team1_goals" class="form-control form-control-sm text-center w-25 fw-bold" min="0" required placeholder="0">
                                        </div>
                                        
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="fw-bold w-50 text-truncate" title="<?= htmlspecialchars($match['t2_name']) ?>"><?= htmlspecialchars($match['t2_name']) ?></span>
                                            <input type="number" name="team2_goals" class="form-control form-control-sm text-center w-25 fw-bold" min="0" required placeholder="0">
                                        </div>
                                        
                                        <button type="submit" class="btn btn-outline-success btn-sm w-100 mt-2 rounded-pill fw-bold">
                                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Save Result
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
