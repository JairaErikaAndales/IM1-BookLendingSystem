<?php
require 'db.php';

$db = new Database();
$pdo = $db->getConnection();

// Add Loan
if (isset($_POST['add'])) {
    $book_id = $_POST['book_id'];
    $borrower_id = $_POST['borrower_id'];

    // Check book availability
    $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = :id");
    $stmt->execute(['id' => $book_id]);
    $book = $stmt->fetch();

    // Check borrow limit
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE borrower_id = :borrower_id");
    $stmt->execute(['borrower_id' => $borrower_id]);
    $loan_count = $stmt->fetchColumn();

    if ($loan_count >= 5) {
        $error_message = "⚠️ Borrower already has 5 books. Cannot borrow more.";
    } elseif ($book && $book['available_copies'] > 0) {
        $stmt = $pdo->prepare("INSERT INTO loans (book_id, borrower_id, borrowed_date, return_date)
            VALUES (:book_id, :borrower_id, :borrowed_date, :return_date)");
        $stmt->execute([
            'book_id' => $book_id,
            'borrower_id' => $borrower_id,
            'borrowed_date' => $_POST['borrowed_date'],
            'return_date' => $_POST['return_date']
        ]);
        $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = :id")
            ->execute(['id' => $book_id]);
        header("Location: loans.php");
        exit;
    } else {
        $error_message = "⚠️ No available copies left for this book.";
    }
}

// Return Loan
if (isset($_POST['return'])) {
    $stmt = $pdo->prepare("SELECT book_id FROM loans WHERE id = :id");
    $stmt->execute(['id' => $_POST['loan_id']]);
    $loan = $stmt->fetch();

    $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = :book_id")
        ->execute(['book_id' => $loan['book_id']]);
    $pdo->prepare("DELETE FROM loans WHERE id = :id")->execute(['id' => $_POST['loan_id']]);

    header("Location: loans.php");
    exit;
}

// Update Loan
if (isset($_POST['update_dates'])) {
    $loan_id = $_POST['loan_id'];
    $new_book_id = $_POST['book_id'];
    $new_borrower_id = $_POST['borrower_id'];

    // Get current book_id and borrower_id
    $stmt = $pdo->prepare("SELECT book_id, borrower_id FROM loans WHERE id = :id");
    $stmt->execute(['id' => $loan_id]);
    $oldLoan = $stmt->fetch();
    $oldBookId = $oldLoan['book_id'];
    $oldBorrowerId = $oldLoan['borrower_id'];

    // If book is changed, check availability
    if ($oldBookId != $new_book_id) {
        $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = :id");
        $stmt->execute(['id' => $new_book_id]);
        $newBook = $stmt->fetch();

        if ($newBook['available_copies'] <= 0) {
            $error_message = "⚠️ No available copies for selected book.";
        } else {
            $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = :id")
                ->execute(['id' => $oldBookId]);
            $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = :id")
                ->execute(['id' => $new_book_id]);
        }
    }

    // If borrower is changed, check their loan count
    if ($oldBorrowerId != $new_borrower_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE borrower_id = :borrower_id");
        $stmt->execute(['borrower_id' => $new_borrower_id]);
        $loan_count = $stmt->fetchColumn();

        if ($loan_count >= 5) {
            $error_message = "⚠️ New borrower already has 5 books.";
        }
    }

    if (!isset($error_message)) {
        $stmt = $pdo->prepare("UPDATE loans 
            SET book_id = :book_id, borrower_id = :borrower_id, borrowed_date = :borrowed_date, return_date = :return_date 
            WHERE id = :id");
        $stmt->execute([
            'book_id' => $new_book_id,
            'borrower_id' => $new_borrower_id,
            'borrowed_date' => $_POST['borrowed_date'],
            'return_date' => $_POST['return_date'],
            'id' => $loan_id
        ]);
        header("Location: loans.php");
        exit;
    }
}

$loans = $pdo->query("SELECT loans.id, loans.book_id, loans.borrower_id, books.title, borrowers.name AS borrower_name, loans.borrowed_date, loans.return_date 
                      FROM loans 
                      JOIN books ON loans.book_id = books.id 
                      JOIN borrowers ON loans.borrower_id = borrowers.id")->fetchAll();

$books = $pdo->query("SELECT * FROM books")->fetchAll();
$borrowers = $pdo->query("SELECT * FROM borrowers")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Loans</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f8f9fa; }
        .container { margin-top: 50px; }
        h2 { color: #007bff; }
        .loan-item { padding: 15px; background: white; border-radius: 10px; margin-bottom: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .edit-section { margin-top: 15px; padding: 10px; background: #f1f1f1; border-radius: 8px; }
    </style>
</head>
<body>
<div class="container">
    <h2 class="mb-4 text-center">📚 Manage Loans</h2>

    <?php if (isset($error_message)) : ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3 mb-4">
        <div class="col-md-3">
            <select name="book_id" class="form-control" required>
                <option value="">Select Book</option>
                <?php foreach ($books as $book): ?>
                    <option value="<?= $book['id'] ?>"><?= $book['title'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="borrower_id" class="form-control" required>
                <option value="">Select Borrower</option>
                <?php foreach ($borrowers as $borrower): ?>
                    <option value="<?= $borrower['id'] ?>"><?= $borrower['name'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <input name="borrowed_date" type="date" class="form-control" required>
        </div>
        <div class="col-md-2">
            <input name="return_date" type="date" class="form-control" required>
        </div>
        <div class="col-md-2">
            <button name="add" class="btn btn-primary w-100">Add Loan</button>
        </div>
    </form>

    <?php foreach ($loans as $loan): ?>
        <div class="loan-item">
            <strong><?= $loan['borrower_name'] ?></strong> borrowed <em>"<?= $loan['title'] ?>"</em><br>
            Borrowed on: <strong><?= $loan['borrowed_date'] ?></strong> | Return by: <strong><?= $loan['return_date'] ?></strong>
            <div class="mt-2">
                <button class="btn btn-sm btn-warning" onclick="toggleEdit(<?= $loan['id'] ?>)">Edit</button>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                    <button name="return" class="btn btn-sm btn-danger">Return</button>
                </form>
            </div>

            <form method="post" id="edit-<?= $loan['id'] ?>" class="edit-section" style="display:none;">
                <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label>📘 Book:</label>
                        <select name="book_id" class="form-control" required>
                            <?php foreach ($books as $book): ?>
                                <option value="<?= $book['id'] ?>" <?= $book['id'] == $loan['book_id'] ? 'selected' : '' ?>>
                                    <?= $book['title'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>👤 Borrower:</label>
                        <select name="borrower_id" class="form-control" required>
                            <?php foreach ($borrowers as $borrower): ?>
                                <option value="<?= $borrower['id'] ?>" <?= $borrower['id'] == $loan['borrower_id'] ? 'selected' : '' ?>>
                                    <?= $borrower['name'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>📅 Borrowed:</label>
                        <input type="date" name="borrowed_date" class="form-control" value="<?= $loan['borrowed_date'] ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label>📅 Return:</label>
                        <input type="date" name="return_date" class="form-control" value="<?= $loan['return_date'] ?>" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button name="update_dates" class="btn btn-success w-100">Update</button>
                    </div>
                </div>
            </form>
        </div>
    <?php endforeach; ?>

    <a href="index.php" class="btn btn-secondary mt-4">Back</a>
</div>

<script>
function toggleEdit(id) {
    const form = document.getElementById('edit-' + id);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}
</script>
</body>
</html>
