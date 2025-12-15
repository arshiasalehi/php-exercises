<?php
$exercise3DbConfig = [
    'host'    => 'localhost',
    'db'      => 'arshiasalehi_Exersise3',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];

function getExercise3Pdo(array $config): PDO
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $rootDsn = "mysql:host={$config['host']};charset={$config['charset']}";
    $pdo = new PDO($rootDsn, $config['user'], $config['pass'], $options);
    $collation = "{$config['charset']}_unicode_ci";

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db']}` CHARACTER SET {$config['charset']} COLLATE {$collation}");
    $pdo->exec("USE `{$config['db']}`");

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET={$config['charset']} COLLATE {$collation}"
    );

    $dsn = "mysql:host={$config['host']};dbname={$config['db']};charset={$config['charset']}";
    return new PDO($dsn, $config['user'], $config['pass'], $options);
}
