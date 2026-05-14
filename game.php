<?php
session_start();
$conn = new mysqli("localhost", "root", "", "math_racing_game");

/* ================= SAVE SCORE ================= */
function saveScore($score, $difficulty, $conn){
    $user_id = $_SESSION['user_id'] ?? null;
    $stmt = $conn->prepare("INSERT INTO leaderboard (user_id, score, difficulty) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $score, $difficulty);
    $stmt->execute();
    $stmt->close();
}

/* ================= INIT ================= */
if (!isset($_SESSION['difficulty'])) $_SESSION['difficulty'] = null;
if (!isset($_SESSION['score'])) $_SESSION['score'] = 0;

/* ================= START ================= */
if (isset($_GET['start'])) {
    $_SESSION['game_started'] = true;
    $_SESSION['score'] = 0;
}

/* ================= LEVEL ================= */
if (isset($_GET['level'])) {
    $_SESSION['difficulty'] = $_GET['level'];
    $_SESSION['game_started'] = false;
}

/* ================= QUIT ================= */
if (isset($_GET['quit'])) {
    saveScore($_SESSION['score'], $_SESSION['difficulty'], $conn);
    $_SESSION['score'] = 0;
    $_SESSION['game_started'] = false;
    $_SESSION['difficulty'] = null;
    header("Location: dashboard.php");
    exit();
}

/* ================= QUESTION ================= */
function generateQuestion(){
    $difficulty = $_SESSION['difficulty'] ?? 'easy';
    switch($difficulty){
        case 'easy':     $min=1;  $max=20;  $time=20; break;
        case 'moderate': $min=10; $max=100; $time=15; break;
        case 'hard':     $min=50; $max=999; $time=10; break;
        default:         $min=1;  $max=20;  $time=20;
    }
    $_SESSION['time_limit'] = $time;
    $a = rand($min, $max);
    $b = rand($min, $max);
    $ops = ['+', '-', '*', '/'];
    $op  = $ops[array_rand($ops)];
    if ($op == '/') { $b = rand(2, 10); $a = $b * rand(2, 10); }
    switch($op){
        case '+': $ans = $a + $b; break;
        case '-': $ans = $a - $b; break;
        case '*': $ans = $a * $b; break;
        case '/': $ans = $a / $b; break;
    }
    $_SESSION['correct_answer'] = $ans;
    return [$a, $op, $b];
}

/* ================= AJAX: CHECK ANSWER ================= */
if (isset($_POST['action']) && $_POST['action'] === 'check') {
    $user    = floatval($_POST['answer']);
    $correct = $_SESSION['correct_answer'];
    $result  = [];
    if ($user == $correct) {
        $_SESSION['score']++;
        list($a, $op, $b) = generateQuestion();
        $result['correct']     = true;
        $result['newQuestion'] = "$a $op $b";
        $result['score']       = $_SESSION['score'];
    } else {
        $result['correct'] = false;
        $result['score']   = $_SESSION['score'];
    }
    echo json_encode($result);
    exit();
}

/* ================= AJAX: GAME OVER ================= */
if (isset($_POST['action']) && $_POST['action'] === 'gameover') {
    saveScore($_SESSION['score'], $_SESSION['difficulty'], $conn);
    $finalScore = $_SESSION['score'];
    $_SESSION['score'] = 0;
    $_SESSION['game_started'] = false;
    $_SESSION['difficulty'] = null;
    echo json_encode(['saved' => true, 'score' => $finalScore]);
    exit();
}

/* ================= STATE ================= */
$started    = $_SESSION['game_started'] ?? false;
$difficulty = $_SESSION['difficulty'];
if ($started && $difficulty) {
    list($num1, $op, $num2) = generateQuestion();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Math Racing PRO</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --neon:    #00ffcc;
    --neon2:   #00c6ff;
    --red:     #ff3b3b;
    --yellow:  #ffd600;
    --purple:  #a855f7;
    --bg:      #060810;
    --surface: rgba(10,14,24,0.88);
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
}

/* ── STAR CANVAS ── */
#stars, #speed-lines {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 0;
}

#speed-lines { opacity: 0; transition: opacity 0.6s; }
#speed-lines.active { opacity: 1; }

/* ── GRID ── */
.grid-bg {
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(0,255,204,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,255,204,0.03) 1px, transparent 1px);
    background-size: 44px 44px;
    animation: gridScroll 14s linear infinite;
    pointer-events: none;
    z-index: 0;
}
@keyframes gridScroll {
    from { background-position: 0 0; }
    to   { background-position: 0 44px; }
}

/* ── ORBS ── */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(130px);
    pointer-events: none;
    z-index: 0;
    animation: orbPulse 9s ease-in-out infinite alternate;
}
.orb1 { width:550px; height:550px; background:#00ffcc; top:-180px; left:-180px; opacity:0.11; }
.orb2 { width:450px; height:450px; background:#0072ff; bottom:-120px; right:-120px; opacity:0.11; animation-delay:-4s; }
.orb3 { width:280px; height:280px; background:#a855f7; top:50%; left:50%; transform:translate(-50%,-50%); opacity:0.05; animation-delay:-2s; }

@keyframes orbPulse {
    from { opacity:0.07; transform:scale(0.93); }
    to   { opacity:0.17; transform:scale(1.07); }
}

/* ── CARD ── */
.card {
    position: relative;
    width: 480px;
    padding: 38px 34px;
    border-radius: 28px;
    background: var(--surface);
    backdrop-filter: blur(30px);
    border: 1px solid var(--border);
    box-shadow:
        0 0 0 1px rgba(0,255,204,0.04),
        0 0 80px rgba(0,255,204,0.07),
        0 30px 80px rgba(0,0,0,0.75);
    text-align: center;
    color: #fff;
    z-index: 10;
    animation: cardIn 0.7s cubic-bezier(0.34,1.56,0.64,1) both;
}

@keyframes cardIn {
    from { opacity:0; transform:scale(0.85) translateY(30px); }
    to   { opacity:1; transform:scale(1) translateY(0); }
}

/* ── TITLE ── */
.title {
    font-family: 'Orbitron', sans-serif;
    font-size: 21px;
    font-weight: 900;
    letter-spacing: 3px;
    color: var(--neon);
    text-shadow: 0 0 25px rgba(0,255,204,0.7), 0 0 60px rgba(0,255,204,0.3);
    margin-bottom: 6px;
    animation: titleGlow 3s ease-in-out infinite alternate;
}
@keyframes titleGlow {
    from { text-shadow: 0 0 20px rgba(0,255,204,0.5),0 0 40px rgba(0,255,204,0.2); }
    to   { text-shadow: 0 0 35px rgba(0,255,204,0.9),0 0 80px rgba(0,255,204,0.4); }
}

/* ── RACE STRIP ── */
.race-strip {
    height: 26px;
    background: rgba(255,255,255,0.03);
    border-radius: 99px;
    border: 1px solid rgba(255,255,255,0.05);
    overflow: hidden;
    margin-bottom: 24px;
    position: relative;
}
.race-car {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    font-size: 16px;
    left: -30px;
    animation: raceCar 3.5s linear infinite;
    filter: drop-shadow(0 0 8px rgba(0,255,204,0.9));
}
@keyframes raceCar {
    0%   { left: -30px; }
    100% { left: calc(100% + 30px); }
}

/* ── DIFF LABEL ── */
.diff-label {
    font-size: 11px;
    letter-spacing: 4px;
    color: rgba(255,255,255,0.35);
    text-transform: uppercase;
    margin-bottom: 16px;
}

/* ── DIFF GRID ── */
.diff-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 10px;
    margin-bottom: 18px;
}

.diff-btn {
    padding: 16px 8px;
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,0.08);
    background: rgba(255,255,255,0.04);
    color: rgba(255,255,255,0.55);
    font-family: 'Rajdhani', sans-serif;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1px;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.34,1.56,0.64,1);
    text-decoration: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
}
.diff-btn .diff-icon { font-size: 22px; }
.diff-btn .diff-time { font-size: 10px; letter-spacing: 1px; opacity: 0.45; }

.diff-btn:hover { transform: translateY(-4px) scale(1.05); }

.diff-btn.easy:hover, .diff-btn.easy.selected {
    background:rgba(0,255,204,0.1); border-color:rgba(0,255,204,0.5);
    color:#00ffcc; box-shadow:0 0 24px rgba(0,255,204,0.3),0 8px 20px rgba(0,0,0,0.3);
}
.diff-btn.moderate:hover, .diff-btn.moderate.selected {
    background:rgba(255,214,0,0.1); border-color:rgba(255,214,0,0.5);
    color:#ffd600; box-shadow:0 0 24px rgba(255,214,0,0.3),0 8px 20px rgba(0,0,0,0.3);
}
.diff-btn.hard:hover, .diff-btn.hard.selected {
    background:rgba(255,59,59,0.1); border-color:rgba(255,59,59,0.5);
    color:#ff3b3b; box-shadow:0 0 24px rgba(255,59,59,0.3),0 8px 20px rgba(0,0,0,0.3);
}
.diff-btn.selected { animation: selectedPulse 2s ease-in-out infinite alternate; }
@keyframes selectedPulse {
    from { box-shadow:0 0 12px rgba(0,255,204,0.2); }
    to   { box-shadow:0 0 32px rgba(0,255,204,0.5); }
}

/* ── START BTN ── */
.start-btn {
    width: 100%;
    padding: 17px;
    border-radius: 14px;
    border: none;
    background: linear-gradient(135deg, var(--neon), var(--neon2));
    color: #060810;
    font-family: 'Orbitron', sans-serif;
    font-size: 14px;
    font-weight: 900;
    letter-spacing: 3px;
    cursor: pointer;
    transition: all 0.25s;
    text-decoration: none;
    display: block;
    margin-top: 6px;
    position: relative;
    overflow: hidden;
    animation: startAppear 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
}
@keyframes startAppear {
    from { opacity:0; transform:scale(0.8); }
    to   { opacity:1; transform:scale(1); }
}
.start-btn::before {
    content: "";
    position: absolute;
    top:-50%; left:-60%;
    width:40%; height:200%;
    background:rgba(255,255,255,0.25);
    transform:skewX(-20deg);
    animation:shimmer 2.5s ease-in-out infinite;
}
@keyframes shimmer {
    0%  { left:-60%; }
    60% { left:120%; }
    100%{ left:120%; }
}
.start-btn:hover {
    transform:translateY(-3px);
    box-shadow:0 12px 40px rgba(0,255,204,0.5),0 0 0 1px rgba(0,255,204,0.3);
}
.start-btn:active { transform:scale(0.97); }

/* ── BACK LINK ── */
.back-link {
    display: inline-block;
    margin-top: 16px;
    padding: 9px 22px;
    border-radius: 99px;
    border: 1px solid rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.3);
    font-size: 11px;
    letter-spacing: 2px;
    text-decoration: none;
    transition: all 0.2s;
}
.back-link:hover {
    color: var(--neon);
    border-color: rgba(0,255,204,0.4);
    box-shadow:0 0 14px rgba(0,255,204,0.15);
    transform:translateX(-3px);
}

/* ── HUD ── */
.hud {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 20px;
}
.hud-item {
    flex: 1;
    padding: 10px;
    border-radius: 12px;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.06);
    font-size: 10px;
    letter-spacing: 2px;
    color: rgba(255,255,255,0.35);
    text-transform: uppercase;
}
.hud-val {
    font-family: 'Orbitron', sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: #fff;
    display: block;
    margin-top: 4px;
    transition: all 0.2s;
}
.hud-val.bump {
    animation: scoreBump 0.4s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes scoreBump {
    0%  { transform:scale(1); }
    50% { transform:scale(1.45); color:var(--neon); text-shadow:0 0 20px rgba(0,255,204,0.8); }
    100%{ transform:scale(1); }
}

/* ── TIMER ── */
.timer-wrap { margin-bottom: 20px; }
.timer-bar-bg {
    height: 5px;
    background: rgba(255,255,255,0.07);
    border-radius: 99px;
    overflow: visible;
    position: relative;
}
.timer-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--neon), var(--neon2));
    border-radius: 99px;
    transition: width 1s linear, background 0.4s;
    position: relative;
}
.timer-bar::after {
    content:"";
    position:absolute; right:-1px; top:-2px;
    width:9px; height:9px; border-radius:50%;
    background:#fff;
    box-shadow:0 0 10px var(--neon), 0 0 20px var(--neon);
    transition:background 0.4s, box-shadow 0.4s;
}
.timer-bar.warning { background:linear-gradient(90deg,#ff3b3b,#ff8c00); }
.timer-bar.warning::after { background:#ff3b3b; box-shadow:0 0 12px #ff3b3b,0 0 24px #ff3b3b; }

.timer-num {
    font-family: 'Orbitron', sans-serif;
    font-size: 58px;
    font-weight: 900;
    color: var(--neon);
    text-shadow: 0 0 30px rgba(0,255,204,0.5);
    line-height: 1;
    margin-top: 10px;
    transition: color 0.3s;
}
.timer-num.warning {
    color: var(--red);
    text-shadow: 0 0 40px rgba(255,59,59,0.8);
    animation: timerPanic 0.4s infinite alternate;
}
@keyframes timerPanic {
    from { opacity:1; transform:scale(1); }
    to   { opacity:0.5; transform:scale(0.94); }
}

/* ── QUESTION ── */
.question-wrap {
    margin: 18px 0;
    min-height: 90px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.question {
    font-family: 'Orbitron', sans-serif;
    font-size: 46px;
    font-weight: 700;
    letter-spacing: 5px;
    color: #fff;
    text-shadow: 0 0 30px rgba(255,255,255,0.12);
}
.question.q-exit  { animation:qExit  0.18s ease forwards; }
.question.q-enter { animation:qEnter 0.32s cubic-bezier(0.34,1.56,0.64,1) forwards; }
@keyframes qExit {
    to { opacity:0; transform:scale(0.7) translateY(-24px) rotate(-4deg); filter:blur(4px); }
}
@keyframes qEnter {
    from { opacity:0; transform:scale(0.55) translateY(32px) rotate(4deg); filter:blur(6px); }
    to   { opacity:1; transform:scale(1) translateY(0) rotate(0deg); filter:blur(0); }
}

/* ── INPUT ── */
.input-wrap { position:relative; margin-bottom:12px; }
#answer {
    width:100%;
    padding:15px 16px;
    font-family:'Orbitron', sans-serif;
    font-size:24px;
    text-align:center;
    border-radius:14px;
    border:1.5px solid rgba(255,255,255,0.08);
    background:rgba(255,255,255,0.04);
    color:#fff;
    outline:none;
    transition:all 0.2s;
    letter-spacing:3px;
}
#answer:focus {
    border-color:var(--neon);
    background:rgba(0,255,204,0.04);
    box-shadow:0 0 0 3px rgba(0,255,204,0.1),0 0 20px rgba(0,255,204,0.1);
}
#answer.correct-flash {
    border-color:var(--neon);
    background:rgba(0,255,204,0.08);
    box-shadow:0 0 40px rgba(0,255,204,0.4),0 0 0 3px rgba(0,255,204,0.2);
}
#answer.wrong-flash {
    border-color:var(--red);
    background:rgba(255,59,59,0.06);
    box-shadow:0 0 40px rgba(255,59,59,0.4),0 0 0 3px rgba(255,59,59,0.2);
    animation:hardShake 0.4s ease;
}
@keyframes hardShake {
    0%  { transform:translateX(0) rotate(0); }
    15% { transform:translateX(-10px) rotate(-1deg); }
    30% { transform:translateX(10px) rotate(1deg); }
    45% { transform:translateX(-7px) rotate(-0.5deg); }
    60% { transform:translateX(7px) rotate(0.5deg); }
    75% { transform:translateX(-3px); }
    100%{ transform:translateX(0) rotate(0); }
}

/* ── SUBMIT ── */
.submit-btn {
    width:100%;
    padding:15px;
    border-radius:14px;
    border:none;
    background:linear-gradient(135deg,var(--neon),var(--neon2));
    color:#060810;
    font-family:'Orbitron', sans-serif;
    font-size:13px;
    font-weight:900;
    letter-spacing:2px;
    cursor:pointer;
    transition:all 0.2s;
    position:relative;
    overflow:hidden;
}
.submit-btn:hover { transform:translateY(-2px); box-shadow:0 10px 32px rgba(0,255,204,0.4); }
.submit-btn:active { transform:scale(0.98); }

/* ── MSG ── */
#msg {
    min-height:28px;
    font-size:15px;
    font-weight:700;
    letter-spacing:1px;
    margin-top:10px;
}
#msg.ok  { color:var(--neon); animation:msgPop 0.3s cubic-bezier(0.34,1.56,0.64,1); }
#msg.err { color:var(--red);  animation:msgPop 0.3s cubic-bezier(0.34,1.56,0.64,1); }
@keyframes msgPop {
    from { opacity:0; transform:scale(0.6); }
    to   { opacity:1; transform:scale(1); }
}

/* ── STREAK ── */
.streak-wrap {
    margin-top:8px;
    min-height:22px;
    font-size:13px;
    color:var(--yellow);
    letter-spacing:1px;
    font-weight:600;
}
.streak-wrap.fire { animation:streakIn 0.4s cubic-bezier(0.34,1.56,0.64,1); }
@keyframes streakIn {
    from { transform:scale(0.6) rotate(-6deg); opacity:0; }
    to   { transform:scale(1) rotate(0deg); opacity:1; }
}

/* ── QUIT ── */
.quit-link {
    display:inline-block;
    margin-top:14px;
    padding:8px 20px;
    border-radius:99px;
    border:1px solid rgba(255,255,255,0.1);
    color:rgba(255,255,255,0.3);
    font-size:11px;
    letter-spacing:2px;
    text-decoration:none;
    transition:all 0.2s;
}
.quit-link:hover { color:var(--red); border-color:rgba(255,59,59,0.4); box-shadow:0 0 14px rgba(255,59,59,0.15); }

/* ── CARD SHAKE ── */
.card.shake-wrong { animation:cardShake 0.4s ease; }
@keyframes cardShake {
    0%,100%{ transform:translate(0,0) rotate(0); }
    20%    { transform:translate(-5px,2px) rotate(-0.5deg); }
    40%    { transform:translate(5px,-2px) rotate(0.5deg); }
    60%    { transform:translate(-4px,2px) rotate(-0.3deg); }
    80%    { transform:translate(4px,-1px) rotate(0.3deg); }
}

/* ── SCREEN FLASH ── */
#combo-flash { position:fixed; inset:0; pointer-events:none; z-index:50; opacity:0; }
#combo-flash.flash-correct { animation:flashGreen 0.3s ease; }
#combo-flash.flash-wrong   { animation:flashRed   0.3s ease; }
@keyframes flashGreen {
    0%  { opacity:0; background:rgba(0,255,204,0.07); }
    50% { opacity:1; }
    100%{ opacity:0; }
}
@keyframes flashRed {
    0%  { opacity:0; background:rgba(255,59,59,0.1); }
    50% { opacity:1; }
    100%{ opacity:0; }
}

/* ── GAME OVER ── */
#gameover-overlay {
    display:none;
    position:fixed;
    inset:0;
    z-index:200;
    justify-content:center;
    align-items:center;
    flex-direction:column;
    background:rgba(6,8,16,0.97);
    backdrop-filter:blur(20px);
}
#gameover-overlay.show { display:flex; animation:overlayIn 0.5s ease; }
@keyframes overlayIn { from{opacity:0;} to{opacity:1;} }

.go-badge {
    font-size:64px;
    margin-bottom:10px;
    animation:badgeDrop 0.7s cubic-bezier(0.34,1.56,0.64,1) 0.2s both;
}
@keyframes badgeDrop {
    from { opacity:0; transform:scale(0) rotate(-30deg); }
    to   { opacity:1; transform:scale(1) rotate(0deg); }
}
.go-title {
    font-family:'Orbitron', sans-serif;
    font-size:12px;
    letter-spacing:8px;
    color:rgba(255,255,255,0.35);
    margin-bottom:16px;
    text-transform:uppercase;
    animation:fadeUp 0.5s ease 0.3s both;
}
.go-score {
    font-family:'Orbitron', sans-serif;
    font-size:96px;
    font-weight:900;
    line-height:1;
    margin-bottom:4px;
    background:linear-gradient(135deg,var(--neon),var(--neon2));
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
    filter:drop-shadow(0 0 30px rgba(0,255,204,0.5));
    animation:scoreCountIn 0.8s cubic-bezier(0.34,1.56,0.64,1) 0.4s both;
}
@keyframes scoreCountIn {
    from { opacity:0; transform:scale(0.3) translateY(40px); filter:blur(10px) drop-shadow(0 0 0 transparent); }
    to   { opacity:1; transform:scale(1) translateY(0); filter:blur(0) drop-shadow(0 0 30px rgba(0,255,204,0.5)); }
}
.go-label {
    font-size:14px;
    color:rgba(255,255,255,0.4);
    letter-spacing:4px;
    margin-bottom:8px;
    animation:fadeUp 0.5s ease 0.5s both;
}
.go-rank {
    font-size:16px;
    color:var(--yellow);
    letter-spacing:2px;
    font-weight:700;
    margin-bottom:36px;
    min-height:24px;
    animation:fadeUp 0.5s ease 0.6s both;
}
@keyframes fadeUp {
    from { opacity:0; transform:translateY(16px); }
    to   { opacity:1; transform:translateY(0); }
}
.go-btn {
    padding:15px 48px;
    border-radius:14px;
    border:none;
    background:linear-gradient(135deg,var(--neon),var(--neon2));
    color:#060810;
    font-family:'Orbitron', sans-serif;
    font-size:13px;
    font-weight:900;
    letter-spacing:2px;
    cursor:pointer;
    transition:all 0.2s;
    text-decoration:none;
    display:inline-block;
    animation:fadeUp 0.5s ease 0.7s both;
    position:relative;
    overflow:hidden;
}
.go-btn::before {
    content:"";
    position:absolute;
    top:-50%; left:-60%;
    width:40%; height:200%;
    background:rgba(255,255,255,0.3);
    transform:skewX(-20deg);
    animation:shimmer 2s ease-in-out infinite 1s;
}
.go-btn:hover { transform:translateY(-3px); box-shadow:0 12px 40px rgba(0,255,204,0.5); }

/* ── PARTICLES ── */
.particle {
    position:fixed;
    pointer-events:none;
    border-radius:50%;
    z-index:300;
    animation:particleFly var(--dur) ease-out forwards;
}
@keyframes particleFly {
    0%   { transform:translate(0,0) scale(1); opacity:1; }
    100% { transform:translate(var(--tx),var(--ty)) scale(0); opacity:0; }
}
</style>
</head>
<body>

<canvas id="stars"></canvas>
<canvas id="speed-lines"></canvas>
<div class="grid-bg"></div>
<div class="orb orb1"></div>
<div class="orb orb2"></div>
<div class="orb orb3"></div>
<div id="combo-flash"></div>

<!-- GAME OVER -->
<div id="gameover-overlay">
    <div class="go-badge">🏁</div>
    <div class="go-title">Time's Up, Racer!</div>
    <div class="go-score" id="go-score">0</div>
    <div class="go-label">POINTS SCORED</div>
    <div class="go-rank" id="go-rank"></div>
    <a href="dashboard.php" class="go-btn">🏠 BACK TO DASHBOARD</a>
</div>

<div class="card" id="main-card">

    <div class="title">🏎 MATH RACING PRO</div>

    <div class="race-strip">
        <div class="race-car">🏎️</div>
    </div>

    <?php if (!$difficulty || !$started): ?>

        <div class="diff-label">Choose Your Difficulty</div>

        <div class="diff-grid">
            <a href="?level=easy" class="diff-btn easy <?php echo $difficulty==='easy'?'selected':''; ?>">
                <span class="diff-icon">⚡</span>
                <span>EASY</span>
                <span class="diff-time">20s / Q</span>
            </a>
            <a href="?level=moderate" class="diff-btn moderate <?php echo $difficulty==='moderate'?'selected':''; ?>">
                <span class="diff-icon">🔥</span>
                <span>MED</span>
                <span class="diff-time">15s / Q</span>
            </a>
            <a href="?level=hard" class="diff-btn hard <?php echo $difficulty==='hard'?'selected':''; ?>">
                <span class="diff-icon">💀</span>
                <span>HARD</span>
                <span class="diff-time">10s / Q</span>
            </a>
        </div>

        <?php if ($difficulty): ?>
            <a href="?start=1" class="start-btn">▶ START RACE</a>
        <?php endif; ?>

        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <?php else: ?>

        <div class="hud">
            <div class="hud-item">Score<span class="hud-val" id="score"><?php echo $_SESSION['score']; ?></span></div>
            <div class="hud-item">Streak<span class="hud-val" id="streak-hud">0🔥</span></div>
            <div class="hud-item">Level<span class="hud-val" style="font-size:13px;letter-spacing:1px;"><?php echo strtoupper($difficulty); ?></span></div>
        </div>

        <div class="timer-wrap">
            <div class="timer-bar-bg">
                <div class="timer-bar" id="timer-bar" style="width:100%"></div>
            </div>
            <div class="timer-num" id="timer"><?php echo $_SESSION['time_limit']; ?></div>
        </div>

        <div class="question-wrap">
            <div class="question" id="question"><?php echo "$num1 $op $num2 = ?"; ?></div>
        </div>

        <div class="input-wrap">
            <input type="number" id="answer" placeholder="?" autocomplete="off">
        </div>

        <button class="submit-btn" onclick="checkAnswer()">⚡ SUBMIT ANSWER</button>

        <div id="msg"></div>
        <div class="streak-wrap" id="streak-msg"></div>

        <a href="?quit=1" class="quit-link">✕ QUIT &amp; SAVE</a>

    <?php endif; ?>

</div>

<script>
/* ══ STAR FIELD ══ */
(function(){
    const c=document.getElementById('stars'),ctx=c.getContext('2d');
    let stars=[];
    function resize(){
        c.width=window.innerWidth; c.height=window.innerHeight;
        stars=Array.from({length:130},()=>({
            x:Math.random()*c.width, y:Math.random()*c.height,
            r:Math.random()*1.4+0.2, o:Math.random(), s:Math.random()*0.4+0.1
        }));
    }
    function draw(){
        ctx.clearRect(0,0,c.width,c.height);
        stars.forEach(s=>{
            s.o+=s.s*0.018;
            const op=(Math.sin(s.o)+1)/2*0.55+0.08;
            ctx.beginPath(); ctx.arc(s.x,s.y,s.r,0,Math.PI*2);
            ctx.fillStyle=`rgba(255,255,255,${op})`; ctx.fill();
        });
        requestAnimationFrame(draw);
    }
    window.addEventListener('resize',resize); resize(); draw();
})();

<?php if ($started && $difficulty): ?>

/* ══ SPEED LINES ══ */
(function(){
    const c=document.getElementById('speed-lines'),ctx=c.getContext('2d');
    c.classList.add('active');
    let lines=[];
    function resize(){ c.width=window.innerWidth; c.height=window.innerHeight; }
    function make(){
        lines=Array.from({length:28},()=>({
            x:Math.random()*window.innerWidth,
            y:Math.random()*window.innerHeight,
            len:Math.random()*110+40,
            speed:Math.random()*5+2,
            op:Math.random()*0.1+0.02
        }));
    }
    function draw(){
        ctx.clearRect(0,0,c.width,c.height);
        lines.forEach(l=>{
            l.x-=l.speed;
            if(l.x+l.len<0){l.x=c.width+l.len; l.y=Math.random()*c.height;}
            const g=ctx.createLinearGradient(l.x,l.y,l.x+l.len,l.y);
            g.addColorStop(0,`rgba(0,255,204,0)`);
            g.addColorStop(1,`rgba(0,255,204,${l.op})`);
            ctx.beginPath(); ctx.moveTo(l.x,l.y); ctx.lineTo(l.x+l.len,l.y);
            ctx.strokeStyle=g; ctx.lineWidth=1; ctx.stroke();
        });
        requestAnimationFrame(draw);
    }
    window.addEventListener('resize',resize); resize(); make(); draw();
})();

/* ══ GAME LOGIC ══ */
const TIME_LIMIT = <?php echo $_SESSION['time_limit']; ?>;
let timeLeft = TIME_LIMIT, streak = 0, gameOver = false;

const timerEl   = document.getElementById('timer');
const timerBar  = document.getElementById('timer-bar');
const questionEl= document.getElementById('question');
const answerEl  = document.getElementById('answer');
const msgEl     = document.getElementById('msg');
const scoreEl   = document.getElementById('score');
const streakHud = document.getElementById('streak-hud');
const streakMsg = document.getElementById('streak-msg');
const card      = document.getElementById('main-card');
const flash     = document.getElementById('combo-flash');

answerEl.focus();

/* ── COUNTDOWN ── */
const countdown = setInterval(()=>{
    if(gameOver) return;
    timeLeft--;
    timerEl.innerText = timeLeft;
    timerBar.style.width = ((timeLeft/TIME_LIMIT)*100)+'%';
    if(timeLeft <= Math.floor(TIME_LIMIT*0.35)){
        timerEl.classList.add('warning');
        timerBar.classList.add('warning');
    }
    if(timeLeft<=0){ clearInterval(countdown); triggerGameOver(); }
},1000);

/* ── GAME OVER ── */
function triggerGameOver(){
    gameOver=true;
    fetch('game.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=gameover'})
    .then(r=>r.json()).then(data=>{
        document.getElementById('go-score').innerText=data.score;
        const rank=document.getElementById('go-rank');
        if(data.score>=20)      rank.innerText='🏆 LEGENDARY RACER!';
        else if(data.score>=12) rank.innerText='🥇 GREAT PERFORMANCE!';
        else if(data.score>=6)  rank.innerText='⚡ KEEP PRACTICING!';
        else                    rank.innerText='🔰 JUST GETTING STARTED!';
        document.getElementById('gameover-overlay').classList.add('show');
        launchFireworks();
    });
}

/* ── CHECK ANSWER ── */
function checkAnswer(){
    if(gameOver) return;
    const ans=answerEl.value.trim();
    if(ans==='') return;

    fetch('game.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=check&answer='+encodeURIComponent(ans)})
    .then(r=>r.json()).then(data=>{
        if(data.correct){
            streak++;
            scoreEl.innerText=data.score;
            scoreEl.classList.remove('bump'); void scoreEl.offsetWidth; scoreEl.classList.add('bump');
            streakHud.innerText=streak+'🔥';
            answerEl.classList.add('correct-flash');
            flash.className=''; void flash.offsetWidth; flash.className='flash-correct';
            msgEl.className='ok';
            msgEl.innerText=streak>1?`✅ Correct! ${streak}× Combo!`:'✅ Correct!';

            if(streak>=3){
                streakMsg.className='streak-wrap fire';
                streakMsg.innerText=streak+'× STREAK! 🚀 ON FIRE!';
            } else if(streak>1){
                streakMsg.className='streak-wrap fire';
                streakMsg.innerText=streak+'× Streak! Keep going!';
            } else {
                streakMsg.className='streak-wrap';
                streakMsg.innerText='';
            }

            spawnParticles();
            questionEl.classList.add('q-exit');
            setTimeout(()=>{
                questionEl.innerText=data.newQuestion+' = ?';
                questionEl.classList.remove('q-exit');
                questionEl.classList.add('q-enter');
                answerEl.classList.remove('correct-flash');
                answerEl.value=''; answerEl.focus();
                msgEl.innerText='';
                setTimeout(()=>questionEl.classList.remove('q-enter'),350);
            },180);

        } else {
            streak=0; streakHud.innerText='0🔥';
            streakMsg.className='streak-wrap'; streakMsg.innerText='';
            answerEl.classList.add('wrong-flash');
            flash.className=''; void flash.offsetWidth; flash.className='flash-wrong';
            card.classList.remove('shake-wrong'); void card.offsetWidth; card.classList.add('shake-wrong');
            msgEl.className='err'; msgEl.innerText='❌ Wrong! Try again...';
            setTimeout(()=>{
                answerEl.classList.remove('wrong-flash');
                card.classList.remove('shake-wrong');
                answerEl.value=''; answerEl.focus();
            },430);
        }
    });
}

answerEl.addEventListener('keydown',e=>{ if(e.key==='Enter') checkAnswer(); });

/* ── PARTICLES ── */
function spawnParticles(){
    const colors=['#00ffcc','#00c6ff','#ffd600','#ffffff','#a855f7'];
    const rect=answerEl.getBoundingClientRect();
    const cx=rect.left+rect.width/2, cy=rect.top+rect.height/2;
    for(let i=0;i<22;i++){
        const p=document.createElement('div'); p.className='particle';
        const angle=(Math.PI*2/22)*i+Math.random()*0.3;
        const dist=70+Math.random()*90;
        p.style.cssText=`left:${cx}px;top:${cy}px;width:${3+Math.random()*5}px;height:${3+Math.random()*5}px;background:${colors[i%colors.length]};--tx:${Math.cos(angle)*dist}px;--ty:${Math.sin(angle)*dist}px;--dur:${0.5+Math.random()*0.5}s;`;
        document.body.appendChild(p);
        setTimeout(()=>p.remove(),1100);
    }
}

/* ── FIREWORKS ── */
function launchFireworks(){
    const colors=['#00ffcc','#00c6ff','#ffd600','#ff3b3b','#a855f7','#ffffff'];
    for(let burst=0;burst<6;burst++){
        setTimeout(()=>{
            const cx=Math.random()*window.innerWidth;
            const cy=Math.random()*window.innerHeight*0.6;
            for(let i=0;i<26;i++){
                const p=document.createElement('div'); p.className='particle';
                const angle=(Math.PI*2/26)*i;
                const dist=90+Math.random()*130;
                p.style.cssText=`left:${cx}px;top:${cy}px;width:${4+Math.random()*5}px;height:${4+Math.random()*5}px;border-radius:${Math.random()>0.5?'50%':'2px'};background:${colors[Math.floor(Math.random()*colors.length)]};--tx:${Math.cos(angle)*dist}px;--ty:${Math.sin(angle)*dist+60}px;--dur:${0.8+Math.random()*0.7}s;`;
                document.body.appendChild(p);
                setTimeout(()=>p.remove(),1700);
            }
        },burst*280);
    }
}

<?php endif; ?>
</script>
</body>
</html>