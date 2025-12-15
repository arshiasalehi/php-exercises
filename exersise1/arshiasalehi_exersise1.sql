-- Schema for exersise1 database
CREATE DATABASE IF NOT EXISTS exersise1;
USE exersise1;

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    author VARCHAR(100) NOT NULL,
    isbn VARCHAR(20) NOT NULL UNIQUE,
    publication_date DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS borrowings (
    book_id INT NOT NULL,
    borrower_name VARCHAR(100) NOT NULL,
    borrow_date DATE NOT NULL,
    expected_return_date DATE NOT NULL,
    status ENUM('ongoing', 'returned') NOT NULL,
    CONSTRAINT fk_borrowings_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data
INSERT IGNORE INTO books (title, author, isbn, publication_date) VALUES
('The Little Prince', 'Antoine de Saint-Exupéry', '978-2-07-061275-8', '1943-04-06'),
('1984', 'George Orwell', '978-0-452-28423-4', '1949-06-08');

INSERT INTO borrowings (book_id, borrower_name, borrow_date, expected_return_date, status)
SELECT b.id, 'Marie Dubois', '2024-10-01', '2024-10-15', 'returned'
FROM books b
WHERE b.isbn = '978-2-07-061275-8'
AND NOT EXISTS (
    SELECT 1 FROM borrowings br
    WHERE br.book_id = b.id
      AND br.borrower_name = 'Marie Dubois'
      AND br.borrow_date = '2024-10-01'
      AND br.expected_return_date = '2024-10-15'
);

INSERT INTO borrowings (book_id, borrower_name, borrow_date, expected_return_date, status)
SELECT b.id, 'Jean Tremblay', '2024-10-10', '2024-10-24', 'ongoing'
FROM books b
WHERE b.isbn = '978-0-452-28423-4'
AND NOT EXISTS (
    SELECT 1 FROM borrowings br
    WHERE br.book_id = b.id
      AND br.borrower_name = 'Jean Tremblay'
      AND br.borrow_date = '2024-10-10'
      AND br.expected_return_date = '2024-10-24'
);
