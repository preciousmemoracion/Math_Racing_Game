<?php

$conn = mysqli_connect("localhost", "root", "", "math_racing_game");

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

?>