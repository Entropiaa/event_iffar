<?php
$host = "localhost";  
$user = "root";          
$pass = "";             
$db   = "ppi"; 

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error){
    die("Erro na conexão: " . $con->connect_error);
}
?>
