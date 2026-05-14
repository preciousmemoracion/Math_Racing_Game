<?php
$conn = new mysqli("localhost", "root", "", "math_racing_game");

// Get top 10 — one entry per user (their best score), no duplicates
$result = $conn->query("
    SELECT 
        u.username,
        MAX(l.score) AS best_score,
        l.difficulty
    FROM leaderboard l
    LEFT JOIN users u ON l.user_id = u.id
    GROUP BY l.user_id, l.difficulty
    ORDER BY best_score DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Leaderboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600&display=swap" rel="stylesheet">

<style>
:root {
    --neon:    #00ffcc;
    --neon2:   #00c6ff;
    --gold:    #ffd700;
    --silver:  #c0c0c0;
    --bronze:  #cd7f32;
    --red:     #ff3b3b;
    --bg:      #080c12;
    --surface: rgba(255,255,255,0.04);
    --border:  rgba(0,255,204,0.15);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--bg);
    font-family: 'Rajdhani', sans-serif;
    overflow: hidden;
    position: relative;
    padding: 20px;
}

/* ── ANIMATED GRID ── */
body::before {
    content: "";
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(0,255,204,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,255,204,0.04) 1px, transparent 1px);
    background-size: 40px 40px;
    animation: gridMove 20s linear infinite;
    pointer-events: none;
}

@keyframes gridMove {
    from { background-position: 0 0; }
    to   { background-position: 0 40px; }
}

/* ── GLOW ORBS ── */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(120px);
    pointer-events: none;
    animation: pulse 8s ease-in-out infinite alternate;
}
.orb1 { width: 500px; height: 500px; background: #00ffcc; top: -150px; left: -150px; opacity: 0.15; }
.orb2 { width: 400px; height: 400px; background: #0072ff; bottom: -100px; right: -100px; opacity: 0.15; animation-delay: -4s; }

@keyframes pulse {
    from { opacity: 0.10; transform: scale(0.95); }
    to   { opacity: 0.22; transform: scale(1.05); }
}

/* ── CARD ── */
.card {
    position: relative;
    width: 520px;
    padding: 36px 32px;
    border-radius: 24px;
    background: var(--surface);
    backdrop-filter: blur(24px);
    border: 1px solid var(--border);
    box-shadow: 0 0 60px rgba(0,255,204,0.06), 0 20px 60px rgba(0,0,0,0.6);
    z-index: 1;
    animation: fadeUp 0.5s ease both;
}

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── TITLE ── */
.title {
    font-family: 'Orbitron', sans-serif;
    font-size: 22px;
    font-weight: 900;
    letter-spacing: 3px;
    color: var(--neon);
    text-shadow: 0 0 20px rgba(0,255,204,0.5);
    text-align: center;
    margin-bottom: 6px;
}

.subtitle {
    text-align: center;
    font-size: 13px;
    letter-spacing: 3px;
    color: rgba(255,255,255,0.3);
    text-transform: uppercase;
    margin-bottom: 28px;
}

/* ── TABLE ── */
table {
    width: 100%;
    border-collapse: collapse;
}

thead tr {
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

th {
    padding: 10px 14px;
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.3);
    font-weight: 600;
    text-align: left;
}

th:last-child, td:last-child { text-align: right; }
th:nth-child(2) { text-align: center; }
td:nth-child(2) { text-align: center; }

/* ── ROWS ── */
tbody tr {
    border-bottom: 1px solid rgba(255,255,255,0.04);
    transition: background 0.2s;
    animation: rowIn 0.4s ease both;
}

tbody tr:hover {
    background: rgba(0,255,204,0.04);
}

@keyframes rowIn {
    from { opacity: 0; transform: translateX(-10px); }
    to   { opacity: 1; transform: translateX(0); }
}

/* stagger rows */
tbody tr:nth-child(1)  { animation-delay: 0.05s; }
tbody tr:nth-child(2)  { animation-delay: 0.10s; }
tbody tr:nth-child(3)  { animation-delay: 0.15s; }
tbody tr:nth-child(4)  { animation-delay: 0.20s; }
tbody tr:nth-child(5)  { animation-delay: 0.25s; }
tbody tr:nth-child(6)  { animation-delay: 0.30s; }
tbody tr:nth-child(7)  { animation-delay: 0.35s; }
tbody tr:nth-child(8)  { animation-delay: 0.40s; }
tbody tr:nth-child(9)  { animation-delay: 0.45s; }
tbody tr:nth-child(10) { animation-delay: 0.50s; }

td {
    padding: 14px;
    font-size: 15px;
    color: rgba(255,255,255,0.85);
}

/* ── RANK ── */
.rank {
    font-family: 'Orbitron', sans-serif;
    font-size: 13px;
    font-weight: 700;
    width: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.rank-1 { color: var(--gold);   text-shadow: 0 0 12px rgba(255,215,0,0.6); }
.rank-2 { color: var(--silver); text-shadow: 0 0 12px rgba(192,192,192,0.4); }
.rank-3 { color: var(--bronze); text-shadow: 0 0 12px rgba(205,127,50,0.4); }
.rank-n { color: rgba(255,255,255,0.3); }

/* top 3 row glow */
tbody tr:nth-child(1) { background: rgba(255,215,0,0.04); }
tbody tr:nth-child(2) { background: rgba(192,192,192,0.04); }
tbody tr:nth-child(3) { background: rgba(205,127,50,0.04); }

/* ── USERNAME ── */
.username {
    font-weight: 600;
    font-size: 16px;
    letter-spacing: 0.5px;
    color: #fff;
}

.username.unknown {
    color: rgba(255,255,255,0.3);
    font-style: italic;
    font-size: 13px;
}

/* ── BADGE ── */
.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 99px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.badge-easy     { background: rgba(0,255,204,0.12); color: #00ffcc; border: 1px solid rgba(0,255,204,0.25); }
.badge-moderate { background: rgba(255,214,0,0.12);  color: #ffd600; border: 1px solid rgba(255,214,0,0.25); }
.badge-hard     { background: rgba(255,59,59,0.12);  color: #ff3b3b; border: 1px solid rgba(255,59,59,0.25); }

/* ── SCORE ── */
.score-val {
    font-family: 'Orbitron', sans-serif;
    font-size: 16px;
    font-weight: 700;
    color: var(--neon);
}

/* ── EMPTY ── */
.empty-row td {
    text-align: center;
    padding: 40px;
    color: rgba(255,255,255,0.25);
    font-size: 14px;
    letter-spacing: 2px;
}

/* ── BACK BUTTON ── */
.back-btn {
    display: block;
    margin-top: 24px;
    padding: 14px;
    border-radius: 14px;
    text-decoration: none;
    text-align: center;
    font-family: 'Orbitron', sans-serif;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #080c12;
    background: linear-gradient(135deg, var(--neon), var(--neon2));
    transition: all 0.2s;
}

.back-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 28px rgba(0,255,204,0.35);
}

@media(max-width: 540px) {
    .card { width: 100%; padding: 24px 16px; }
}
</style>
</head>
<body>

<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="card">

    <div class="title">🏆 LEADERBOARD</div>
    <div class="subtitle">Top Racers</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Player</th>
                <th>Level</th>
                <th>Score</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $rank = 1;

        if ($result && $result->num_rows > 0):
            while ($row = $result->fetch_assoc()):
                $rankClass = match($rank) {
                    1 => 'rank-1',
                    2 => 'rank-2',
                    3 => 'rank-3',
                    default => 'rank-n'
                };

                $rankIcon = match($rank) {
                    1 => '🥇',
                    2 => '🥈',
                    3 => '🥉',
                    default => '#' . $rank
                };

                $diff = strtolower($row['difficulty'] ?? 'easy');
                $badgeClass = 'badge-' . $diff;
                $diffLabel  = ucfirst($diff);

                $username = !empty($row['username']) ? htmlspecialchars($row['username']) : null;
        ?>
            <tr>
                <td><span class="rank <?php echo $rankClass; ?>"><?php echo $rankIcon; ?></span></td>
                <td>
                    <?php if ($username): ?>
                        <span class="username"><?php echo $username; ?></span>
                    <?php else: ?>
                        <span class="username unknown">Unknown Player</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $diffLabel; ?></span></td>
                <td><span class="score-val"><?php echo $row['best_score']; ?></span></td>
            </tr>
        <?php
                $rank++;
            endwhile;
        else:
        ?>
            <tr class="empty-row">
                <td colspan="4">No scores yet — start racing! 🚀</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <a href="dashboard.php" class="back-btn">🏠 BACK TO DASHBOARD</a>

</div>

</body>
</html>