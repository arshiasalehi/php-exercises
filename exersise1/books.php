<?php
require_once __DIR__ . '/db.php';

$pdo = getPdo($databaseConfig);
$message = null;
$errors = [];


function insertBookWithBorrowings(PDO $pdo, array $book, array $borrowings): int
{
    $pdo->beginTransaction();
    $bookStmt = $pdo->prepare(
        "INSERT INTO books (title, author, isbn, publication_date)
         VALUES (:title, :author, :isbn, :publication_date)"
    );
    $bookStmt->execute([
        ':title'             => $book['title'],
        ':author'            => $book['author'],
        ':isbn'              => $book['isbn'],
        ':publication_date'  => $book['publication_date'],
    ]);

    $bookId = (int) $pdo->lastInsertId();
    if (!empty($borrowings)) {
        $borrowingStmt = $pdo->prepare(
            "INSERT INTO borrowings (book_id, borrower_name, borrow_date, expected_return_date, status)
             VALUES (:book_id, :borrower_name, :borrow_date, :expected_return_date, :status)"
        );

        foreach ($borrowings as $borrowing) {
            $borrowingStmt->execute([
                ':book_id'              => $bookId,
                ':borrower_name'        => $borrowing['borrower_name'],
                ':borrow_date'          => $borrowing['borrow_date'],
                ':expected_return_date' => $borrowing['expected_return_date'],
                ':status'               => $borrowing['status'],
            ]);
        }
    }

    $pdo->commit();
    return $bookId;
}

function insertBorrowings(PDO $pdo, array $borrowings): void
{
    if (empty($borrowings)) {
        return;
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "INSERT INTO borrowings (book_id, borrower_name, borrow_date, expected_return_date, status)
         VALUES (:book_id, :borrower_name, :borrow_date, :expected_return_date, :status)"
    );

    foreach ($borrowings as $borrowing) {
        $stmt->execute([
            ':book_id'              => $borrowing['book_id'],
            ':borrower_name'        => $borrowing['borrower_name'],
            ':borrow_date'          => $borrowing['borrow_date'],
            ':expected_return_date' => $borrowing['expected_return_date'],
            ':status'               => $borrowing['status'],
        ]);
    }

    $pdo->commit();
}

function fetchBooks(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT
            b.id,
            b.title,
            b.author,
            COUNT(br.book_id) AS total_borrowings,
            SUM(CASE WHEN br.status = 'ongoing' THEN 1 ELSE 0 END) AS ongoing_borrowings
         FROM books b
         LEFT JOIN borrowings br ON br.book_id = b.id
         GROUP BY b.id
         ORDER BY total_borrowings DESC, b.title ASC"
    );
    return $stmt->fetchAll();
}

function filterBorrowings(array $rawBorrowings): array
{
    $cleaned = [];
    foreach ($rawBorrowings as $borrowing) {
        $bookId = (int) ($borrowing['book_id'] ?? 0);
        $name = trim($borrowing['borrower_name'] ?? '');
        $borrowDate = $borrowing['borrow_date'] ?? '';
        $returnDate = $borrowing['expected_return_date'] ?? '';
        $status = $borrowing['status'] ?? '';

        if ($bookId === 0 && $name === '' && $borrowDate === '' && $returnDate === '' && $status === '') {
            continue;
        }

        if ($bookId && $name && $borrowDate && $returnDate && in_array($status, ['ongoing', 'returned'], true)) {
            $cleaned[] = [
                'book_id'             => $bookId,
                'borrower_name'        => $name,
                'borrow_date'          => $borrowDate,
                'expected_return_date' => $returnDate,
                'status'               => $status,
            ];
        }
    }

    return $cleaned;
}

function seedSampleData(PDO $pdo): void
{
    $samples = [
        [
            'book' => [
                'title'            => 'The Little Prince',
                'author'           => 'Antoine de Saint-Exupéry',
                'isbn'             => '978-2-07-061275-8',
                'publication_date' => '1943-04-06',
            ],
            'borrowings' => [
                [
                    'borrower_name'        => 'Marie Dubois',
                    'borrow_date'          => '2024-10-01',
                    'expected_return_date' => '2024-10-15',
                    'status'               => 'returned',
                ],
            ],
        ],
        [
            'book' => [
                'title'            => '1984',
                'author'           => 'George Orwell',
                'isbn'             => '978-0-452-28423-4',
                'publication_date' => '1949-06-08',
            ],
            'borrowings' => [
                [
                    'borrower_name'        => 'Jean Tremblay',
                    'borrow_date'          => '2024-10-10',
                    'expected_return_date' => '2024-10-24',
                    'status'               => 'ongoing',
                ],
            ],
        ],
    ];

    foreach ($samples as $sample) {
        $existsStmt = $pdo->prepare("SELECT id FROM books WHERE isbn = :isbn LIMIT 1");
        $existsStmt->execute([':isbn' => $sample['book']['isbn']]);
        $existing = $existsStmt->fetchColumn();
        if ($existing) {
            continue;
        }

        insertBookWithBorrowings($pdo, $sample['book'], $sample['borrowings']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_book') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $publicationDate = $_POST['publication_date'] ?? '';

        if ($title === '') {
            $errors[] = 'Title is required.';
        }
        if ($author === '') {
            $errors[] = 'Author is required.';
        }
        if ($isbn === '') {
            $errors[] = 'ISBN is required.';
        }
        if ($publicationDate === '') {
            $errors[] = 'Publication date is required.';
        }

        if (empty($errors)) {
            try {
                insertBookWithBorrowings(
                    $pdo,
                    [
                        'title'            => $title,
                        'author'           => $author,
                        'isbn'             => $isbn,
                        'publication_date' => $publicationDate,
                    ],
                    [] // Borrowings now added via the separate form.
                );
                $message = 'Book saved successfully.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'ISBN must be unique.';
                } else {
                    $errors[] = 'Database error: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'add_borrowings') {
        $borrowings = filterBorrowings($_POST['borrowings'] ?? []);

        if (empty($borrowings)) {
            $errors[] = 'Please fill all borrowing fields.';
        }

        if (empty($errors)) {
            try {
                insertBorrowings($pdo, $borrowings);
                $message = 'Borrowings saved successfully.';
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

seedSampleData($pdo);
$books = fetchBooks($pdo);
$bookOptions = $books;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f0f4ff, #f9fbff);
            min-height: 100vh;
        }
        .table-card {
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #fff;
        }
        .table-card thead {
            background: linear-gradient(120deg, #0d6efd, #20c997);
            color: #fff;
        }
        .table-card tbody tr {
            transition: transform 0.12s ease, box-shadow 0.12s ease;
        }
        .table-card tbody tr:hover {
            transform: translateY(-1px);
            box-shadow: inset 0 0 0 9999px rgba(13, 110, 253, 0.04);
        }
        .status-available {
            color: #198754;
            font-weight: 700;
        }
        .status-borrowed {
            color: #c0392b;
            font-weight: 600;
        }
        .card-form {
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="mb-4">
        <h1 class="h3 text-primary mb-1">Library Management System</h1>
        <p class="text-muted mb-0">Add books, track borrowings, and view availability.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-3">
            <?php foreach ($errors as $error): ?>
                <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card card-form mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3 text-primary">Add Book</h2>
            <form method="POST" novalidate>
                <input type="hidden" name="action" value="add_book">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Author</label>
                        <input type="text" class="form-control" name="author" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">ISBN</label>
                        <input type="text" class="form-control" name="isbn" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Publication Date</label>
                        <input type="date" class="form-control" name="publication_date" required>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-4">Save book</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-form mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3 text-primary">Add Borrowings</h2>
            <form method="POST" novalidate>
                <input type="hidden" name="action" value="add_borrowings">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h3 class="h6 mb-0 text-secondary">Borrowing rows</h3>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addBorrowingBtn">Add borrowing</button>
                </div>
                <div id="borrowingsContainer" class="row g-3">
                    <div class="col-12 borrowing-row">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">Book</label>
                                <select class="form-select" name="borrowings[0][book_id]" required>
                                    <option value="">Select a book</option>
                                    <?php foreach ($bookOptions as $bookOption): ?>
                                        <option value="<?php echo (int) $bookOption['id']; ?>">
                                            <?php echo htmlspecialchars($bookOption['title'] . ' — ' . $bookOption['author'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Borrower name</label>
                                <input type="text" class="form-control" name="borrowings[0][borrower_name]">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Borrow date</label>
                                <input type="date" class="form-control" name="borrowings[0][borrow_date]">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Expected return</label>
                                <input type="date" class="form-control" name="borrowings[0][expected_return_date]">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="borrowings[0][status]">
                                    <option value="">Select</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="returned">Returned</option>
                                </select>
                            </div>
                            <div class="col-md-12 col-lg-12">
                                <button type="button" class="btn btn-link text-danger ps-0 removeBorrowingBtn">Remove</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-4">Save borrowings</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-card">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Book title</th>
                <th>Author</th>
                <th class="text-center">Total borrowings</th>
                <th class="text-center">Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <?php
                $isAvailable = ((int) $book['ongoing_borrowings']) === 0;
                $statusClass = $isAvailable ? 'status-available' : 'status-borrowed';
                $statusLabel = $isAvailable ? 'Available' : 'Borrowed';
                ?>
                <tr>
                    <td class="<?php echo $isAvailable ? 'status-available' : ''; ?>">
                        <?php echo htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </td>
                    <td><?php echo htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="text-center"><?php echo (int) $book['total_borrowings']; ?></td>
                    <td class="text-center <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const bookOptionsHtml = `<?php foreach ($bookOptions as $bookOption): ?><option value="<?php echo (int) $bookOption['id']; ?>"><?php echo htmlspecialchars($bookOption['title'] . ' — ' . $bookOption['author'], ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?>`;
    const borrowingsContainer = document.getElementById('borrowingsContainer');
    const addBorrowingBtn = document.getElementById('addBorrowingBtn');

    addBorrowingBtn.addEventListener('click', () => {
        const index = borrowingsContainer.querySelectorAll('.borrowing-row').length;
        const wrapper = document.createElement('div');
        wrapper.className = 'col-12 borrowing-row';
        wrapper.innerHTML = `
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Book</label>
                    <select class="form-select" name="borrowings[${index}][book_id]" required>
                        <option value="">Select a book</option>
                        ${bookOptionsHtml}
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Borrower name</label>
                    <input type="text" class="form-control" name="borrowings[${index}][borrower_name]">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Borrow date</label>
                    <input type="date" class="form-control" name="borrowings[${index}][borrow_date]">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Expected return</label>
                    <input type="date" class="form-control" name="borrowings[${index}][expected_return_date]">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="borrowings[${index}][status]">
                        <option value="">Select</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="returned">Returned</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-link text-danger ps-0 removeBorrowingBtn">Remove</button>
                </div>
            </div>
        `;

        borrowingsContainer.appendChild(wrapper);
    });

    borrowingsContainer.addEventListener('click', (event) => {
        if (event.target.classList.contains('removeBorrowingBtn')) {
            const row = event.target.closest('.borrowing-row');
            if (row) {
                row.remove();
            }
        }
    });
</script>
</body>
</html>
