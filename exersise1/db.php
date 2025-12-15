<?php
$databaseConfig = [
    'host'    => 'localhost',
    'db'      => 'exersise1',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];


function getPdo(array $config): PDO
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $rootDsn = "mysql:host={$config['host']};charset={$config['charset']}";
    $bootstrapPdo = new PDO($rootDsn, $config['user'], $config['pass'], $options);
    $collation = "{$config['charset']}_unicode_ci";
    $bootstrapPdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['db']}` CHARACTER SET {$config['charset']} COLLATE {$collation}");
    $bootstrapPdo->exec("USE `{$config['db']}`");

    $bootstrapPdo->exec(
        "CREATE TABLE IF NOT EXISTS books (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            author VARCHAR(100) NOT NULL,
            isbn VARCHAR(20) NOT NULL UNIQUE,
            publication_date DATE NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET={$config['charset']} COLLATE {$collation}"
    );

    $bootstrapPdo->exec(
        "CREATE TABLE IF NOT EXISTS borrowings (
            book_id INT NOT NULL,
            borrower_name VARCHAR(100) NOT NULL,
            borrow_date DATE NOT NULL,
            expected_return_date DATE NOT NULL,
            status ENUM('ongoing', 'returned') NOT NULL,
            CONSTRAINT fk_borrowings_book
                FOREIGN KEY (book_id) REFERENCES books(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET={$config['charset']} COLLATE {$collation}"
    );

    $dsn = "mysql:host={$config['host']};dbname={$config['db']};charset={$config['charset']}";
    return new PDO($dsn, $config['user'], $config['pass'], $options);
}
