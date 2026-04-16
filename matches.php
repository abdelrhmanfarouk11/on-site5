<?php
// matches.php
require_once 'db_connect.php';

// Fetch all matches with joined team names
$query = "
    SELECT m.*, 
           t1.class_name as team1_name, 
           t2.class_name as team2_name 
    FROM matches m
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    ORDER BY m.match_date ASC
";
$stmt = $pdo->query($query);
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$upcomingMatches = [];
$pastMatches = [];

foreach ($matches as $match) {
    if ($match['team1_goals'] === null || $match['team2_goals'] === null) {
        $upcomingMatches[] = $match;
    } else {
        $pastMatches[] = $match; // Keep ASC or reverse it later
    }
}
// Reverse past matches to show recent ones first
$pastMatches = array_reverse($pastMatches);

require_once 'header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-md-8">
        <h2 class="fw-bold mb-0">Tournament Matches</h2>
        <p class="text-muted">Explore upcoming games and past results [cite: 83]</p>
    </div>
</div>

<!-- Nav tabs -->
<ul class="nav nav-pills nav-pills-custom mb-4" id="matchesTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="upcoming-tab" data-bs-toggle="pill" data-bs-target="#upcoming" type="button" role="tab">
            <i class="bi bi-calendar-plus me-1"></i> Upcoming Matches
            <span class="badge bg-white text-dark ms-2 rounded-pill"><?= count($upcomingMatches) ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="past-tab" data-bs-toggle="pill" data-bs-target="#past" type="button" role="tab">
            <i class="bi bi-clock-history me-1"></i> Past Results
            <span class="badge bg-white text-dark ms-2 rounded-pill"><?= count($pastMatches) ?></span>
        </button>
    </li>
</ul>

<!-- Tab panes -->
<div class="tab-content" id="matchesTabsContent">
    <!-- Upcoming Tab -->
    <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
        <div class="row g-4">
            <?php if(empty($upcomingMatches)): ?>
                <div class="col-12 py-5 text-center text-muted glass-card">
                    <i class="bi bi-emoji-smile fs-1 d-block mb-3"></i>
                    No upcoming matches scheduled.
                </div>
            <?php else: ?>
                <?php foreach($upcomingMatches as $match): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glass-card p-4 h-100 text-center position-relative">
                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-3 rounded-pill fw-bold">Pending</span>
                        <div class="text-primary mb-3">
                            <i class="bi bi-calendar-event fs-3"></i>
                        </div>
                        <p class="text-muted small fw-bold mb-3">
                            <!-- Proper Date Formatting [cite: 84] -->
                            <?= date('l, F j, Y', strtotime($match['match_date'])) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center px-2">
                            <div class="w-45 fw-bold text-truncate" title="<?= htmlspecialchars($match['team1_name']) ?>">
                                <?= htmlspecialchars($match['team1_name']) ?>
                            </div>
                            <div class="fw-bold text-muted small bg-light rounded-circle px-2 py-1">VS</div>
                            <div class="w-45 fw-bold text-truncate" title="<?= htmlspecialchars($match['team2_name']) ?>">
                                <?= htmlspecialchars($match['team2_name']) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Past Results Tab -->
    <div class="tab-pane fade" id="past" role="tabpanel">
        <div class="glass-card">
            <div class="table-responsive">
                <table class="table table-custom mb-0 text-center">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="text-end w-25">Home Team</th>
                            <th class="w-25">Score</th>
                            <th class="text-start w-25">Away Team</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($pastMatches)): ?>
                        <tr>
                            <td colspan="4" class="py-5 text-muted">No match results available yet.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($pastMatches as $match):
                                $t1_win = $match['team1_goals'] > $match['team2_goals'];
                                $t2_win = $match['team2_goals'] > $match['team1_goals'];
                                ?>
                            <tr>
                                <td class="text-muted fw-medium py-3">
                                    <?= date('M j, Y', strtotime($match['match_date'])) ?>
                                </td>
                                <td class="text-end fw-bold py-3 <?= $t1_win ? 'text-success' : '' ?>">
                                    <?= htmlspecialchars($match['team1_name']) ?>
                                    <?php if($t1_win) {
                                        echo '<i class="bi bi-check-circle-fill ms-1"></i>';
                                    } ?>
                                </td>
                                <td class="py-3">
                                    <h4 class="mb-0 d-inline-block bg-light px-3 py-1 rounded-pill border">
                                        <?= $match['team1_goals'] ?> - <?= $match['team2_goals'] ?>
                                    </h4>
                                </td>
                                <td class="text-start fw-bold py-3 <?= $t2_win ? 'text-success' : '' ?>">
                                    <?php if($t2_win) {
                                        echo '<i class="bi bi-check-circle-fill me-1"></i>';
                                    } ?>
                                    <?= htmlspecialchars($match['team2_name']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
