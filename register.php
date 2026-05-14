<?php
include("db.php");

$message = "";

if(isset($_POST['register'])){

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // check if username exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");

    if(mysqli_num_rows($check) > 0){
        $message = "❌ Username already exists!";
    } else {

        $sql = "INSERT INTO users(username, password)
                VALUES('$username', '$password')";

        if(mysqli_query($conn, $sql)){
            header("Location: index.php");
            exit();
        } else {
            $message = "❌ Registration failed!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register - Math Racing</title>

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
    linear-gradient(135deg, rgba(0,0,0,0.75), rgba(0,0,0,0.95)),
    url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1600');
    background-size:cover;
    background-position:center;
    color:white;
}

/* ================= CARD ================= */
.register-box{
    width:420px;
    padding:40px;
    background:rgba(255,255,255,0.10);
    backdrop-filter:blur(18px);
    border-radius:25px;
    text-align:center;
    box-shadow:0 10px 40px rgba(0,0,0,0.6);
    border:1px solid rgba(255,255,255,0.2);
    animation: fadeIn 0.8s ease;
}

/* ICON */
.icon{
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
    margin-bottom:20px;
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
    transition:0.3s;
}

input:focus{
    box-shadow:0 0 15px rgba(0,198,255,0.7);
    transform:scale(1.02);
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

/* LINK */
.footer{
    margin-top:15px;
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
@keyframes fadeIn{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}

/* ROAD EFFECT */
.road{
    margin-top:20px;
    height:6px;
    width:100%;
    background:
    repeating-linear-gradient(
        to right,
        white 0px,
        white 20px,
        transparent 20px,
        transparent 40px
    );
    animation: moveRoad 1s linear infinite;
}

@keyframes moveRoad{
    from{background-position:0;}
    to{background-position:40px;}
}

/* RESPONSIVE */
@media(max-width:500px){
    .register-box{
        width:90%;
        padding:30px;
    }
}

</style>
</head>

<body>

<div class="register-box">

    <div class="icon">🏎️</div>

    <h1>Create Account</h1>

    <div class="subtitle">
        Join the Math Racing challenge
    </div>

    <?php if($message != ""): ?>
        <div class="message">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="text" name="username" placeholder="Username" required>

        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" name="register">
            🚀 Register & Start Racing
        </button>

    </form>

    <div class="footer">
        Already have an account?
        <a href="index.php">Login here</a>
    </div>

    <div class="road"></div>

</div>

</body>
</html>