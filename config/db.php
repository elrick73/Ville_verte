<?php

require_once __DIR__ . '/db.local.php';
	define('DB_HOST', '127.0.0.1');
	
	define('DB_NAME', 'projet');
	function db_connect_server(){
		$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
		if (!$conn) {
			error_log('Erreur de connexion MySQL : ' . mysqli_connect_error());
			return false;
		}
		mysqli_set_charset($conn,'utf8mb4');
		return $conn;
	}	
	function db_connect(){
		$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
		if (!$conn) {
			error_log('Erreur de connexion');
			return false;
		}
		mysqli_set_charset($conn,'utf8mb4');
		return $conn;
	}
?>