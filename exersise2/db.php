<?php
$exercise2DbConfig = [
    'host'    => 'localhost',
    'db'      => 'arshiasalehi_Exercise2DB',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];

function getExercise2Pdo(array $config): PDO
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
        "CREATE TABLE IF NOT EXISTS supplies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET={$config['charset']} COLLATE {$collation}"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS inventory (
            supply_id INT NOT NULL,
            quarter VARCHAR(10) NOT NULL,
            quantity INT NOT NULL,
            PRIMARY KEY (supply_id, quarter),
            CONSTRAINT fk_inventory_supply
                FOREIGN KEY (supply_id) REFERENCES supplies(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET={$config['charset']} COLLATE {$collation}"
    );

    $dsn = "mysql:host={$config['host']};dbname={$config['db']};charset={$config['charset']}";
    return new PDO($dsn, $config['user'], $config['pass'], $options);
}
