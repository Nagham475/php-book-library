<?php

session_start();


// Allowed genres — used for dropdown, never hardcoded as <option>
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// Pre-loaded sample books (multi-dimensional associative array)
$books = [
    ["id" => 1, "title" => "The Great Gatsby",        "author" => "F. Scott Fitzgerald", "genre" => "Fiction",     "year" => 1925, "pages" => 180],
    ["id" => 2, "title" => "A Brief History of Time", "author" => "Stephen Hawking",     "genre" => "Science",     "year" => 1988, "pages" => 212],
    ["id" => 3, "title" => "Sapiens",                 "author" => "Yuval Noah Harari",   "genre" => "History",     "year" => 2011, "pages" => 443],
    ["id" => 4, "title" => "Clean Code",              "author" => "Robert C. Martin",    "genre" => "Technology",  "year" => 2008, "pages" => 431],
];

//PART 2: FORM HANDLING & VALIDATION LOGIC


$errors        = [];
$submittedData = [];
$editMode      = false;
$editId        = null;

// ---------- DELETE action ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $deleteId = (int) $_POST["delete_id"];
    // Remove matching book using array_filter, then re-index with array_values
    $books = array_values(array_filter($books, function ($book) use ($deleteId) {
        return $book["id"] !== $deleteId;
    }));
    $_SESSION["success"] = "Book deleted successfully.";
    header("Location: index.php");
    exit;
}

// ---------- EDIT — detect edit mode via GET parameter ----------
if (isset($_GET["edit_id"])) {
    $editId = (int) $_GET["edit_id"];
    // Find the book to edit and pre-populate $submittedData
    foreach ($books as $book) {
        if ($book["id"] === $editId) {
            $submittedData = $book;
            $editMode      = true;
            break;
        }
    }
}

// ---------- ADD / UPDATE — handle POST submission ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_book"])) {

    // Determine if this is an update operation
    $isUpdate   = isset($_POST["edit_id"]) && $_POST["edit_id"] !== "";
    $updateId   = $isUpdate ? (int) $_POST["edit_id"] : null;

    // --- Sanitize all inputs first ---
    $submittedData["title"]  = htmlspecialchars(trim($_POST["title"]  ?? ""));
    $submittedData["author"] = htmlspecialchars(trim($_POST["author"] ?? ""));
    $submittedData["genre"]  = htmlspecialchars(trim($_POST["genre"]  ?? ""));
    $submittedData["year"]   = htmlspecialchars(trim($_POST["year"]   ?? ""));
    $submittedData["pages"]  = htmlspecialchars(trim($_POST["pages"]  ?? ""));

    // --- Validation rules ---

    // title: required, 3–120 characters
    if ($submittedData["title"] === "") {
        $errors["title"] = "Title is required.";
    } elseif (strlen($submittedData["title"]) < 3 || strlen($submittedData["title"]) > 120) {
        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    // author: required, must contain at least two words
    if ($submittedData["author"] === "") {
        $errors["author"] = "Author is required.";
    } elseif (str_word_count($submittedData["author"]) < 2) {
        $errors["author"] = "Author must include at least a first and last name.";
    }

    // genre: required, must exist in $genres (validated with in_array)
    if ($submittedData["genre"] === "") {
        $errors["genre"] = "Genre is required.";
    } elseif (!in_array($submittedData["genre"], $genres)) {
        $errors["genre"] = "Selected genre is not valid.";
    }

    // year: required, 4-digit integer between 1000 and current year
    $currentYear = (int) date("Y");
    if ($submittedData["year"] === "") {
        $errors["year"] = "Year is required.";
    } elseif (!ctype_digit($submittedData["year"])) {
        $errors["year"] = "Year must be a numeric value.";
    } elseif ((int) $submittedData["year"] < 1000 || (int) $submittedData["year"] > $currentYear) {
        $errors["year"] = "Year must be a 4-digit number between 1000 and {$currentYear}.";
    }

    // pages: required, positive integer > 0
    if ($submittedData["pages"] === "") {
        $errors["pages"] = "Number of pages is required.";
    } elseif (!ctype_digit($submittedData["pages"]) || (int) $submittedData["pages"] < 1) {
        $errors["pages"] = "Pages must be a positive integer greater than 0.";
    }

    // --- On success ---
    if (empty($errors)) {
        if ($isUpdate) {
            // Update existing book in-place
            foreach ($books as &$book) {
                if ($book["id"] === $updateId) {
                    $book["title"]  = $submittedData["title"];
                    $book["author"] = $submittedData["author"];
                    $book["genre"]  = $submittedData["genre"];
                    $book["year"]   = (int) $submittedData["year"];
                    $book["pages"]  = (int) $submittedData["pages"];
                    break;
                }
            }
            unset($book); // break reference
            $_SESSION["success"] = "Book updated successfully!";
        } else {
            // Generate new id: max existing id + 1 (no count() used)
            $maxId = 0;
            foreach ($books as $book) {
                if ($book["id"] > $maxId) {
                    $maxId = $book["id"];
                }
            }
            $newBook = [
                "id"     => $maxId + 1,
                "title"  => $submittedData["title"],
                "author" => $submittedData["author"],
                "genre"  => $submittedData["genre"],
                "year"   => (int) $submittedData["year"],
                "pages"  => (int) $submittedData["pages"],
            ];
            $books[] = $newBook;
            $_SESSION["success"] = "Book \"" . $submittedData["title"] . "\" added successfully!";
        }

        // Clear submitted data and redirect (Post/Redirect/Get pattern)
        $submittedData = [];
        header("Location: index.php");
        exit;
    }

    // If we have errors during update, restore edit mode
    if ($isUpdate) {
        $editMode = true;
        $editId   = $updateId;
        $submittedData["id"] = $updateId;
    }
}

// ---------- Read & clear session success message ----------
$successMessage = "";
if (!empty($_SESSION["success"])) {
    $successMessage = $_SESSION["success"];
    unset($_SESSION["success"]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Book Library</title>
    <!-- Bootstrap 5 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .library-header { background: linear-gradient(135deg, #1a1a2e, #16213e); color: #fff; padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1.5rem; }
        .form-section { background: #fff; border-radius: 0.5rem; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .table-section { background: #fff; border-radius: 0.5rem; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .btn-edit { font-size: 0.8rem; }
        .btn-delete { font-size: 0.8rem; }
    </style>
</head>
<body>
<div class="container py-4">

    <!-- Page Header -->
    <div class="library-header">
        <h1 class="mb-0">📚 My Personal Book Library</h1>
        <p class="mb-0 mt-1 text-white-50">Manage your reading collection</p>
    </div>

    <!-- 
         SUCCESS ALERT (session-based, dismissible)
     -->
    <?php if ($successMessage !== ""): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($successMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Two-column layout: form (left) | table (right) -->
    <div class="row g-4">

        <!--
             PART 3: FORM SECTION (col-md-4)
         -->
        <div class="col-md-4">
            <div class="form-section">
                <h4 class="mb-3"><?= $editMode ? "✏️ Update Book" : "➕ Add New Book" ?></h4>

                <!-- General error alert -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        Please fix the errors below before submitting.
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php<?= $editMode ? "?edit_id=" . $editId : "" ?>">
                    <!-- Hidden field for edit mode -->
                    <?php if ($editMode): ?>
                        <input type="hidden" name="edit_id" value="<?= (int) $editId ?>">
                    <?php endif; ?>

                    <!-- Title -->
                    <div class="mb-3">
                        <label for="title" class="form-label">Book Title <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>"
                            placeholder="e.g. The Great Gatsby"
                        >
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Author -->
                    <div class="mb-3">
                        <label for="author" class="form-label">Author <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="author"
                            name="author"
                            class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>"
                            placeholder="First and Last name"
                        >
                        <?php if (isset($errors['author'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['author']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Genre (select, populated from $genres array) -->
                    <div class="mb-3">
                        <label for="genre" class="form-label">Genre <span class="text-danger">*</span></label>
                        <select
                            id="genre"
                            name="genre"
                            class="form-control <?= isset($errors['genre']) ? 'is-invalid' : '' ?>"
                        >
                            <option value="">-- Select a genre --</option>
                            <?php foreach ($genres as $g): ?>
                                <option
                                    value="<?= htmlspecialchars($g) ?>"
                                    <?= (isset($submittedData['genre']) && $submittedData['genre'] === $g) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($g) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['genre'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['genre']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Year -->
                    <div class="mb-3">
                        <label for="year" class="form-label">Publication Year <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            id="year"
                            name="year"
                            class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>"
                            placeholder="e.g. 2001"
                            min="1000"
                            max="<?= (int) date('Y') ?>"
                        >
                        <?php if (isset($errors['year'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['year']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Pages -->
                    <div class="mb-3">
                        <label for="pages" class="form-label">Number of Pages <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            id="pages"
                            name="pages"
                            class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>"
                            placeholder="e.g. 320"
                            min="1"
                        >
                        <?php if (isset($errors['pages'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['pages']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="submit_book" class="btn btn-primary">
                            <?= $editMode ? "Update Book" : "Add Book" ?>
                        </button>
                        <?php if ($editMode): ?>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!--
             PART 3: BOOKS TABLE SECTION (col-md-8)
         -->
        <div class="col-md-8">
            <div class="table-section">
                <h4 class="mb-3">📖 Book Collection
                    <span class="badge bg-secondary"><?= count($books) ?></span>
                </h4>

                <?php if (empty($books)): ?>
                    <p class="text-muted">No books in the library yet. Add your first book!</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Genre</th>
                                <th>Year</th>
                                <th>Pages</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?= (int) $book['id'] ?></td>
                                <td><?= htmlspecialchars($book['title']) ?></td>
                                <td><?= htmlspecialchars($book['author']) ?></td>
                                <td><?= htmlspecialchars($book['genre']) ?></td>
                                <td><?= (int) $book['year'] ?></td>
                                <td><?= (int) $book['pages'] ?></td>
                                <td>
                                    <!-- Edit button -->
                                    <a href="index.php?edit_id=<?= (int) $book['id'] ?>"
                                       class="btn btn-sm btn-warning btn-edit me-1">Edit</a>

                                    <!-- Delete button — triggers Bootstrap Modal -->
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger btn-delete"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-book-id="<?= (int) $book['id'] ?>"
                                        data-book-title="<?= htmlspecialchars($book['title']) ?>"
                                    >Delete</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div><!-- end .row -->

</div><!-- end .container -->

<!-- 
     BOOTSTRAP MODAL — Delete Confirmation
 -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">⚠️ Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete <strong id="modalBookTitle"></strong>?
                This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <!-- Hidden form — submitted only when user confirms -->
                <form method="POST" action="index.php" id="deleteForm">
                    <input type="hidden" name="delete_id" id="deleteBookId">
                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS bundle via CDN (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Populate modal with correct book id and title before showing
    const deleteModal = document.getElementById('deleteModal');
    deleteModal.addEventListener('show.bs.modal', function (event) {
        const button        = event.relatedTarget;
        const bookId        = button.getAttribute('data-book-id');
        const bookTitle     = button.getAttribute('data-book-title');
        document.getElementById('deleteBookId').value     = bookId;
        document.getElementById('modalBookTitle').textContent = bookTitle;
    });
</script>
</body>
</html>
