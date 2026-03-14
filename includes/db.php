<?php
require_once 'config.php';

function connect_db(){
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if(!$conn){
        die("Database connection failed: ".mysqli_connect_errno());
    }
    return $conn;
}
?>