<?php
require 'db.php';

$db = new Database();
$pdo = $db->getConnection();

// Add new borrower
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $stmt = $pdo->prepare("INSERT INTO borrowers (name) VALUES (:name)");
    $stmt->execute(['name' => $name]);
    header("Location: borrowers.php");
    exit;
}

// Delete borrower
if (isset($_POST['delete'])) {
    $borrower_id = $_POST['borrower_id'];
    $stmt = $pdo->prepare("DELETE FROM borrowers WHERE id = :id");
    $stmt->execute(['id' => $borrower_id]);
    header("Location: borrowers.php");
    exit;
}

// Update borrower
if (isset($_POST['update'])) {
    $borrower_id = $_POST['borrower_id'];
    $edit_name = $_POST['edit_name'];
    $stmt = $pdo->prepare("UPDATE borrowers SET name = :name WHERE id = :id");
    $stmt->execute(['name' => $edit_name, 'id' => $borrower_id]);
    header("Location: borrowers.php");
    exit;
}

// Fetch all borrowers
$stmt = $pdo->query("SELECT * FROM borrowers");
$borrowers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Borrowers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7fa; font-family: 'Arial', sans-serif; }
        .container { margin-top: 50px; }
        h2 { color: #007bff; }
        .edit-form { background: #e9ecef; padding: 10px; border-radius: 8px; margin-top: 10px; }
    </style>
</head>
<body>

<div class="container">
    <h2 class="text-center mb-4">👤 Manage Borrowers</h2>

    <!-- Add Borrower -->
    <form method="post" class="row g-3 mb-4">
        <div class="col-md-8">
            <input name="name" class="form-control" placeholder="Borrower Name" required>
        </div>
        <div class="col-md-4">
            <button name="add" class="btn btn-primary w-100">Add Borrower</button>
        </div>
    </form>

    <!-- Borrower List -->
    <ul class="list-group">
        <?php foreach ($borrowers as $borrower): ?>
            <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div><?= htmlspecialchars($borrower['name']) ?></div>
                    <div>
                        <button class="btn btn-sm btn-warning" onclick="toggleEdit(<?= $borrower['id'] ?>)">Edit</button>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="borrower_id" value="<?= $borrower['id'] ?>">
                            <button name="delete" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </div>
                </div>

                <!-- Edit Form -->
                <form method="post" class="edit-form" id="edit-form-<?= $borrower['id'] ?>" style="display: none;">
                    <input type="hidden" name="borrower_id" value="<?= $borrower['id'] ?>">
                    <div class="row g-2">
                        <div class="col-md-8">
                            <input name="edit_name" class="form-control" value="<?= htmlspecialchars($borrower['name']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <button name="update" class="btn btn-success w-100">Update</button>
                        </div>
                    </div>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <a href="index.php" class="btn btn-secondary mt-3">Back</a>
</div>

<script>
    function toggleEdit(id) {
        const form = document.getElementById('edit-form-' + id);
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
</script>

</body>
</html>
