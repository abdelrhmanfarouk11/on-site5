<?php
// db_connect.php
$host = 'localhost';
$dbname = 'school_tournament';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create Database if it does not exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");
    
    // Create Teams Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teams (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_name VARCHAR(100) UNIQUE NOT NULL,
            points INT DEFAULT 0,
            goals_scored INT DEFAULT 0,
            goals_conceded INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    
    // Create Matches Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS matches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            team1_id INT,
            team2_id INT,
            team1_goals INT NULL,
            team2_goals INT NULL,
            match_date DATE,
            FOREIGN KEY (team1_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (team2_id) REFERENCES teams(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

} catch(PDOException $e) {
    die("<strong>Database error:</strong> " . $e->getMessage() . "<br>Please ensure your MySQL server is running and credentials are correct.");
}
?>
