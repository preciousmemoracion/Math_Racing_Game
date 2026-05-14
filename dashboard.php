<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard</title>

<style>

    *{
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: Arial, sans-serif;
    }

    body{
        min-height: 100vh;
        background:
        linear-gradient(rgba(0,0,0,0.6),
        rgba(0,0,0,0.6)),
        url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1600&auto=format&fit=crop');

        background-size: cover;
        background-position: center;

        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
    }

    .dashboard-container{
        width: 500px;
        background: rgba(255,255,255,0.12);
        backdrop-filter: blur(12px);
        border-radius: 25px;
        padding: 40px;
        text-align: center;
        color: white;
        box-shadow: 0 8px 32px rgba(0,0,0,0.4);
        position: relative;
    }

    .car-icon{
        font-size: 80px;
        margin-bottom: 15px;
        animation: moveCar 1s infinite alternate;
    }

    @keyframes moveCar{
        from{
            transform: translateX(-10px);
        }
        to{
            transform: translateX(10px);
        }
    }

    h1{
        font-size: 38px;
        margin-bottom: 10px;
    }

    .username{
        color: #00c6ff;
        font-weight: bold;
    }

    .subtitle{
        color: #ddd;
        margin-bottom: 35px;
        font-size: 16px;
    }

    .menu{
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .menu a{
        text-decoration: none;
        padding: 18px;
        border-radius: 15px;
        font-size: 20px;
        font-weight: bold;
        color: white;
        transition: 0.3s;
    }

    .start-btn{
        background: linear-gradient(to right, #00c853, #00e676);
    }

    .leaderboard-btn{
        background: linear-gradient(to right, #ff9800, #ffb74d);
    }

    .logout-btn{
        background: linear-gradient(to right, #ff1744, #ff5252);
    }

    .menu a:hover{
        transform: scale(1.05);
        box-shadow: 0 0 20px rgba(255,255,255,0.3);
    }

    .stats-box{
        margin-top: 30px;
        background: rgba(255,255,255,0.08);
        padding: 20px;
        border-radius: 15px;
    }

    .stats-title{
        font-size: 20px;
        margin-bottom: 10px;
    }

    .stats{
        display: flex;
        justify-content: space-around;
        margin-top: 15px;
    }

    .stat-item{
        text-align: center;
    }

    .stat-number{
        font-size: 28px;
        font-weight: bold;
        color: #00ffcc;
    }

    .road{
        margin-top: 30px;
        height: 8px;
        width: 100%;
        background:
        repeating-linear-gradient(
            to right,
            white 0px,
            white 25px,
            transparent 25px,
            transparent 50px
        );

        animation: roadMove 1s linear infinite;
    }

    @keyframes roadMove{
        from{
            background-position: 0;
        }
        to{
            background-position: 50px;
        }
    }

</style>

</head>

<body>

<div class="dashboard-container">

    <div class="car-icon">
        🏎️
    </div>

    <h1>
        Welcome,
        <span class="username">
            <?php echo $_SESSION['username']; ?>
        </span>
    </h1>

    <div class="subtitle">
        Ready to solve math and dominate the race track?
    </div>

    <div class="menu">

        <a href="game.php" class="start-btn">
            🚀 Start Game
        </a>

        <a href="leaderboard.php" class="leaderboard-btn">
            🏆 Leaderboard
        </a>

        <a href="logout.php" class="logout-btn">
            ❌ Logout
        </a>

    </div>

    <div class="stats-box">

        <div class="stats-title">
            📊 Player Stats
        </div>

        <div class="stats">

            <div class="stat-item">

                <div class="stat-number">
                    4
                </div>

                <div>
                    Levels
                </div>

            </div>

            <div class="stat-item">

                <div class="stat-number">
                    120
                </div>

                <div>
                    Points
                </div>

            </div>

            <div class="stat-item">

                <div class="stat-number">
                    15
                </div>

                <div>
                    Wins
                </div>

            </div>

        </div>

    </div>

    <div class="road"></div>

</div>

</body>
</html>