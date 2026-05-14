<?php
session_start();
include("db.php");

$user_answer = $_POST['answer'];
$correct = $_SESSION['correct_answer'];

$user_id = $_SESSION['user_id'];

if($user_answer == $correct){

    $score = 10;

    echo "✅ Correct! Car Boosted!";

} else {

    $score = 0;

    echo "❌ Wrong Answer!";
}

$sql = "INSERT INTO scores(user_id, score, difficulty)
        VALUES('$user_id', '$score', 'Normal')";

mysqli_query($conn, $sql);
?>

<br><br>

<a href="game.php">Play Again</a>