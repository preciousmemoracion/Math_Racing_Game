<?php
session_start();
include("db.php");

/* =========================
   AUTO REDIRECT IF LOGGED IN
========================= */
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

/* =========================
   LOGIN HANDLER
========================= */
$message = "";

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            header("Location: dashboard.php");
            exit();

        } else {
            $message = "❌ Incorrect Password!";
        }

    } else {
        $message = "❌ Username Not Found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Math Racing Game</title>

<style>

/* ================= GLOBAL ================= */
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI', sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:
    linear-gradient(135deg, rgba(0,0,0,0.75), rgba(0,0,0,0.9)),
    url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1600');
    background-size:cover;
    background-position:center;
    color:white;
}

/* ================= LOGIN BOX ================= */
.login-box{
    width:400px;
    padding:40px;
    background:rgba(255,255,255,0.10);
    backdrop-filter:blur(18px);
    border-radius:25px;
    text-align:center;
    box-shadow:0 10px 40px rgba(0,0,0,0.6);
    border:1px solid rgba(255,255,255,0.2);
}

/* ICON */
.game-icon{
    font-size:60px;
    margin-bottom:10px;
}

/* TITLE */
h1{
    font-size:28px;
    margin-bottom:5px;
}

.subtitle{
    font-size:14px;
    color:#ccc;
    margin-bottom:25px;
}

/* MESSAGE */
.message{
    background:rgba(255,0,0,0.2);
    padding:10px;
    border-radius:10px;
    margin-bottom:15px;
    font-size:14px;
}

/* INPUT */
input{
    width:100%;
    padding:14px;
    margin-bottom:15px;
    border:none;
    border-radius:12px;
    outline:none;
    font-size:15px;
    text-align:center;
}

/* BUTTON */
button{
    width:100%;
    padding:14px;
    border:none;
    border-radius:12px;
    background:linear-gradient(135deg,#00c6ff,#0072ff);
    color:white;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
}

button:hover{
    transform:scale(1.04);
    box-shadow:0 0 20px rgba(0,198,255,0.5);
}

/* REGISTER */
.footer{
    margin-top:18px;
    font-size:13px;
    color:#ccc;
}

.footer a{
    color:#00c6ff;
    text-decoration:none;
    font-weight:bold;
}

.footer a:hover{
    text-decoration:underline;
}

/* ANIMATION */
.login-box{
    animation: fadeIn 0.8s ease;
}

@keyframes fadeIn{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}

/* RESPONSIVE */
@media(max-width:500px){
    .login-box{
        width:90%;
        padding:30px;
    }
}

</style>
</head>

<body>

<div class="login-box">

    <div class="game-icon">🏎️</div>

    <h1>Math Racing Game</h1>

    <div class="subtitle">
        Login to start your race challenge
    </div>

    <?php if($message != ""): ?>
        <div class="message">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="text" name="username" placeholder="Username" required>

        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" name="login">
            🚀 Login
        </button>

    </form>

    <div class="footer">
        Don’t have an account?
        <a href="register.php">Register here</a>
    </div>

</div>

</body>
</html>