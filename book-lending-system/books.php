<?php
require 'db.php';

$db = new Database();
$pdo = $db->getConnection();

// Handle adding a new book
if (isset($_POST['add'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $copies = $_POST['copies'];

    $stmt = $pdo->prepare("INSERT INTO books (title, author, available_copies) VALUES (:title, :author, :copies)");
    $stmt->execute(['title' => $title, 'author' => $author, 'copies' => $copies]);
    header("Location: books.php");
    exit;
}

// Handle deleting a book
if (isset($_POST['delete'])) {
    $book_id = $_POST['book_id'];
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
    $stmt->execute(['id' => $book_id]);
    header("Location: books.php");
    exit;
}

// Handle updating a book
if (isset($_POST['update'])) {
    $book_id = $_POST['book_id'];
    $title = $_POST['edit_title'];
    $author = $_POST['edit_author'];
    $copies = $_POST['edit_copies'];

    $stmt = $pdo->prepare("UPDATE books SET title = :title, author = :author, available_copies = :copies WHERE id = :id");
    $stmt->execute([
        'title' => $title,
        'author' => $author,
        'copies' => $copies,
        'id' => $book_id
    ]);
    header("Location: books.php");
    exit;
}

// Fetch all books
$stmt = $pdo->query("SELECT * FROM books");
$books = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Books</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fa; font-family: 'Arial', sans-serif; }
        .container { margin-top: 50px; }
        h2 { color: #007bff; }
        .list-group-item { font-size: 1.1rem; }
        .edit-form { background: #e9ecef; padding: 10px; border-radius: 8px; margin-top: 10px; }
    </style>
</head>
<body>

<div class="container">
    <h2 class="text-center mb-4">📖 Manage Books</h2>

    <!-- Add Book Form -->
    <form method="post" class="row g-3 mb-4">
        <div class="col-md-4">
            <input name="title" class="form-control" placeholder="Book Title" required>
        </div>
        <div class="col-md-4">
            <input name="author" class="form-control" placeholder="Book Author" required>
        </div>
        <div class="col-md-2">
            <input name="copies" type="number" class="form-control" placeholder="Copies" required>
        </div>
        <div class="col-md-2">
            <button name="add" class="btn btn-primary w-100">Add Book</button>
        </div>
    </form>

    <!-- List of Books -->
    <ul class="list-group">
        <?php foreach ($books as $book): ?>
            <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($book['title']) ?></strong> by <?= htmlspecialchars($book['author']) ?> 
                        (<?= $book['available_copies'] ?> copies)
                    </div>
                    <div>
                        <button class="btn btn-sm btn-warning" onclick="toggleEdit(<?= $book['id'] ?>)">Edit</button>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                            <button name="delete" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </div>
                </div>

                <!-- Edit Form -->
                <form method="post" class="edit-form" id="edit-form-<?= $book['id'] ?>" style="display: none;">
                    <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input name="edit_title" class="form-control" value="<?= htmlspecialchars($book['title']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <input name="edit_author" class="form-control" value="<?= htmlspecialchars($book['author']) ?>" required>
                        </div>
                        <div class="col-md-2">
                            <input name="edit_copies" type="number" class="form-control" value="<?= $book['available_copies'] ?>" required>
                        </div>
                        <div class="col-md-2">
                            <button name="update" class="btn btn-success w-100">Update</button>
                        </div>
                    </div>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <a href="index.php" class="btn btn-secondary mt-4">Back</a>
</div>

<script>
    function toggleEdit(id) {
        const form = document.getElementById('edit-form-' + id);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
</script>

</body>
</html>
