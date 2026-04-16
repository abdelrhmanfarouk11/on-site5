<?php
// index.php
require_once 'db_connect.php';

// Fetch standings: Order by points, then goal difference, then goals scored
$query = "
    SELECT *, 
           (goals_scored - goals_conceded) as goal_difference,
           (SELECT COUNT(*) FROM matches WHERE team1_goals IS NOT NULL AND (team1_id = teams.id OR team2_id = teams.id)) as played_matches
    FROM teams 
    ORDER BY points DESC, goal_difference DESC, goals_scored DESC
";
$stmt = $pdo->query($query);
$teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch quick statistics
$totalTeams = count($teams);
$totalMatches = $pdo->query("SELECT COUNT(*) FROM matches")->fetchColumn();
$playedMatches = $pdo->query("SELECT COUNT(*) FROM matches WHERE team1_goals IS NOT NULL AND team2_goals IS NOT NULL")->fetchColumn();
$totalGoals = $pdo->query("SELECT SUM(team1_goals + team2_goals) FROM matches WHERE team1_goals IS NOT NULL")->fetchColumn() ?: 0;

require_once 'header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-md-6">
        <h2 class="fw-bold mb-0">Tournament Dashboard</h2>
        <p class="text-muted">Live standings and overall statistics</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-5">
    <div class="col-sm-6 col-lg-3">
        <div class="glass-card p-4 text-center h-100">
            <div class="text-primary mb-2"><i class="bi bi-people-fill fs-1"></i></div>
            <h3 class="fw-bold mb-0"><?= $totalTeams ?></h3>
            <span class="text-muted small text-uppercase fw-semibold">Participating Teams</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="glass-card p-4 text-center h-100">
            <div class="text-success mb-2"><i class="bi bi-calendar-check-fill fs-1"></i></div>
            <h3 class="fw-bold mb-0"><?= $totalMatches ?></h3>
            <span class="text-muted small text-uppercase fw-semibold">Total Matches</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="glass-card p-4 text-center h-100">
            <div class="text-warning mb-2"><i class="bi bi-stopwatch-fill fs-1"></i></div>
            <h3 class="fw-bold mb-0"><?= $playedMatches ?></h3>
            <span class="text-muted small text-uppercase fw-semibold">Matches Played</span>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="glass-card p-4 text-center h-100">
            <div class="text-danger mb-2"><i class="bi bi-x-diamond-fill fs-1"></i></div>
            <h3 class="fw-bold mb-0"><?= $totalGoals ?></h3>
            <span class="text-muted small text-uppercase fw-semibold">Total Goals</span>
        </div>
    </div>
</div>

<!-- Standings Table -->
<div class="glass-card">
    <div class="card-header-styled">
        <h5 class="mb-0"><i class="bi bi-list-ol me-2"></i> Official Standings</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 80px;">Rank</th>
                    <th>Team / Class Name</th>
                    <th class="text-center">MP</th>
                    <th class="text-center">GF</th>
                    <th class="text-center">GA</th>
                    <th class="text-center">GD</th>
                    <th class="text-center pe-4">Points</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($teams)): ?>
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-2 d-block mb-3"></i>
                        No teams registered yet. Go to the Admin Panel to add teams.
                    </td>
                </tr>
                <?php else: ?>
                    <?php 
                    $rank = 1;
                    foreach ($teams as $team): 
                        $medal = '';
                        if($rank == 1 && $playedMatches > 0) $medal = '<i class="bi bi-award-fill medal medal-1"></i>';
                        elseif($rank == 2 && $playedMatches > 0) $medal = '<i class="bi bi-award-fill medal medal-2"></i>';
                        elseif($rank == 3 && $playedMatches > 0) $medal = '<i class="bi bi-award-fill medal medal-3"></i>';
                        else $medal = "<span class='fw-bold text-muted'>#$rank</span>";
                    ?>
                    <tr>
                        <td class="ps-4 text-center"><?= $medal ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:36px; height:36px;">
                                    <i class="bi bi-shield-fill"></i>
                                </div>
                                <span class="fw-bold"><?= htmlspecialchars($team['class_name']) ?></span>
                            </div>
                        </td>
                        <td class="text-center"><?= $team['played_matches'] ?></td>
                        <td class="text-center text-success"><?= $team['goals_scored'] ?></td>
                        <td class="text-center text-danger"><?= $team['goals_conceded'] ?></td>
                        <td class="text-center fw-semibold">
                            <?php 
                                $gd = $team['goal_difference'];
                                if($gd > 0) echo "<span class='text-success'>+$gd</span>";
                                elseif($gd < 0) echo "<span class='text-danger'>$gd</span>";
                                else echo "0";
                            ?>
                        </td>
                        <td class="text-center pe-4">
                            <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill"><?= $team['points'] ?> pts</span>
                        </td>
                    </tr>
                    <?php 
                    $rank++;
                    endforeach; 
                    ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
