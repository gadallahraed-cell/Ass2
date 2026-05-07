<?php
session_start(); // Must be before any HTML output

// --------------------------------
// 1. Data Structure & Initialization
// --------------------------------
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    // Pre-load sample books
    $_SESSION['books'] = [
        ['id' => 1, 'title' => 'The Great Gatsby', 'author' => 'F. Scott Fitzgerald', 'genre' => 'Fiction', 'year' => 1925, 'pages' => 180, 'image_url' => 'https://via.placeholder.com/50?text=Gatsby'],
        ['id' => 2, 'title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'genre' => 'Science', 'year' => 1988, 'pages' => 256, 'image_url' => 'https://via.placeholder.com/50?text=Hawking'],
        ['id' => 3, 'title' => 'The Rise and Fall of the Third Reich', 'author' => 'William L. Shirer', 'genre' => 'History', 'year' => 1960, 'pages' => 1245, 'image_url' => 'https://via.placeholder.com/50?text=History']
    ];
}
$books = $_SESSION['books'];

// Helper: generate new ID (max existing + 1)
function getNextId($books) {
    $max = 0;
    foreach ($books as $book) {
        if ($book['id'] > $max) $max = $book['id'];
    }
    return $max + 1;
}

// --------------------------------
// 2. Form Handling & Validation
// --------------------------------
$errors = [];
$submittedData = [];
$update_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- DELETE (with modal confirmation) ----
    if (isset($_POST['delete_id'])) {
        $delete_id = (int)$_POST['delete_id'];
        $books = array_filter($books, function($book) use ($delete_id) {
            return $book['id'] !== $delete_id;
        });
        $books = array_values($books); // re-index
        $_SESSION['books'] = $books;
        $_SESSION['success'] = "Book deleted successfully.";
        header("Location: index.php");
        exit;
    }

    // ---- ADD / UPDATE ----
    // Sanitize inputs
    $title = trim(htmlspecialchars($_POST['title'] ?? ''));
    $author = trim(htmlspecialchars($_POST['author'] ?? ''));
    $genre = $_POST['genre'] ?? '';
    $year = trim($_POST['year'] ?? '');
    $pages = trim($_POST['pages'] ?? '');
    $image_url = trim(htmlspecialchars($_POST['image_url'] ?? ''));
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;

    $submittedData = [
        'title' => $title,
        'author' => $author,
        'genre' => $genre,
        'year' => $year,
        'pages' => $pages,
        'image_url' => $image_url
    ];

    // Validation
    // Title
    if (empty($title)) {
        $errors['title'] = "Title is required.";
    } elseif (strlen($title) < 3 || strlen($title) > 120) {
        $errors['title'] = "Title must be between 3 and 120 characters.";
    }

    // Author: at least two words (contains a space)
    if (empty($author)) {
        $errors['author'] = "Author is required.";
    } elseif (!preg_match('/\s/', $author)) {
        $errors['author'] = "Author must contain at least first and last name (two words).";
    }

    // Genre: must exist in $genres array
    if (empty($genre)) {
        $errors['genre'] = "Genre is required.";
    } elseif (!in_array($genre, $genres)) {
        $errors['genre'] = "Invalid genre selected.";
    }

    // Year: 4-digit, between 1000 and current year
    $currentYear = (int)date("Y");
    if (empty($year)) {
        $errors['year'] = "Year is required.";
    } elseif (!preg_match('/^\d{4}$/', $year)) {
        $errors['year'] = "Year must be a 4-digit number.";
    } else {
        $yearInt = (int)$year;
        if ($yearInt < 1000 || $yearInt > $currentYear) {
            $errors['year'] = "Year must be between 1000 and $currentYear.";
        }
    }

    // Pages: positive integer > 0
    if (empty($pages)) {
        $errors['pages'] = "Pages is required.";
    } elseif (!ctype_digit($pages) || (int)$pages <= 0) {
        $errors['pages'] = "Pages must be a positive integer greater than 0.";
    }

    // Optional: validate image_url extension if provided
    if (!empty($image_url)) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($image_url, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors['image_url'] = "Image URL must end with .jpg, .jpeg, .png, or .gif";
        }
    }

    // If no errors, save to session and redirect
    if (empty($errors)) {
        if ($update_id) {
            // Update existing book
            foreach ($books as &$book) {
                if ($book['id'] === $update_id) {
                    $book['title'] = $title;
                    $book['author'] = $author;
                    $book['genre'] = $genre;
                    $book['year'] = (int)$year;
                    $book['pages'] = (int)$pages;
                    $book['image_url'] = $image_url;
                    break;
                }
            }
            $_SESSION['books'] = $books;
            $_SESSION['success'] = "Book updated successfully.";
        } else {
            // Add new book
            $new_id = getNextId($books);
            $newBook = [
                'id' => $new_id,
                'title' => $title,
                'author' => $author,
                'genre' => $genre,
                'year' => (int)$year,
                'pages' => (int)$pages,
                'image_url' => $image_url
            ];
            $books[] = $newBook;
            $_SESSION['books'] = $books;
            $_SESSION['success'] = "Book added successfully.";
        }
        // Clear form data and redirect (Post/Redirect/Get)
        $submittedData = [];
        header("Location: index.php");
        exit;
    }
}

// --------------------------------
// 3. Handle Edit Mode (GET parameter ?edit_id=...)
// --------------------------------
$edit_book = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    foreach ($books as $book) {
        if ($book['id'] === $edit_id) {
            $edit_book = $book;
            $submittedData = $edit_book; // pre-populate form
            break;
        }
    }
}

// --------------------------------
// 4. Search / Filter (optional)
// --------------------------------
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filtered_books = $books;
if ($search !== '') {
    $filtered_books = array_filter($books, function($book) use ($search) {
        return stripos($book['title'], $search) !== false || stripos($book['author'], $search) !== false;
    });
}

// --------------------------------
// 5. Sorting (optional, clickable headers)
// --------------------------------
$sort_column = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'desc' : 'asc';
usort($filtered_books, function($a, $b) use ($sort_column, $sort_order) {
    $val1 = $a[$sort_column] ?? '';
    $val2 = $b[$sort_column] ?? '';
    if (is_numeric($val1) && is_numeric($val2)) {
        $cmp = $val1 <=> $val2;
    } else {
        $cmp = strcasecmp((string)$val1, (string)$val2);
    }
    return $sort_order === 'asc' ? $cmp : -$cmp;
});

// Helper to generate sort URL keeping existing parameters
function sortUrl($column) {
    $params = $_GET;
    $params['sort'] = $column;
    $params['order'] = (isset($params['sort']) && $params['sort'] == $column && isset($params['order']) && $params['order'] == 'asc') ? 'desc' : 'asc';
    unset($params['edit_id']); // remove edit mode when sorting
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <h1 class="mb-4 text-center">📚 Personal Book Library</h1>

        <!-- Success Alert (from session) -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="row">
            <!-- LEFT COLUMN: Form (Add / Edit) -->
            <div class="col-md-5 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><?= $edit_book ? '✏️ Edit Book' : '➕ Add New Book' ?></h5>
                    </div>
                    <div class="card-body">
                        <!-- Global error alert -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                Please correct the errors below.
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <?php if ($edit_book): ?>
                                <input type="hidden" name="update_id" value="<?= $edit_book['id'] ?>">
                            <?php endif; ?>

                            <!-- Title -->
                            <div class="mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                                       value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>">
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Author -->
                            <div class="mb-3">
                                <label class="form-label">Author *</label>
                                <input type="text" name="author" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" 
                                       value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>">
                                <?php if (isset($errors['author'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['author']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Genre (dropdown) -->
                            <div class="mb-3">
                                <label class="form-label">Genre *</label>
                                <select name="genre" class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>">
                                    <option value="">-- Select Genre --</option>
                                    <?php foreach ($genres as $g): ?>
                                        <option value="<?= htmlspecialchars($g) ?>" 
                                            <?= (($submittedData['genre'] ?? '') == $g) ? 'selected' : '' ?>>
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
                                <label class="form-label">Year *</label>
                                <input type="number" name="year" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" 
                                       value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>">
                                <?php if (isset($errors['year'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['year']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Pages -->
                            <div class="mb-3">
                                <label class="form-label">Pages *</label>
                                <input type="number" name="pages" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" 
                                       value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>">
                                <?php if (isset($errors['pages'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['pages']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Cover Image (optional) -->
                            <div class="mb-3">
                                <label class="form-label">Cover Image URL (optional)</label>
                                <input type="text" name="image_url" class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>" 
                                       value="<?= htmlspecialchars($submittedData['image_url'] ?? '') ?>" placeholder="https://... .jpg">
                                <?php if (isset($errors['image_url'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['image_url']) ?></div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <?= $edit_book ? 'Update Book' : 'Add Book' ?>
                            </button>
                            <?php if ($edit_book): ?>
                                <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: Book Table -->
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                        <span>📖 Book Collection</span>
                        <!-- Search form -->
                        <form method="GET" class="d-flex w-50">
                            <input type="text" name="search" class="form-control form-control-sm me-2" placeholder="Search by title or author..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-sm btn-light">🔍</button>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th><a href="<?= sortUrl('id') ?>" class="text-white text-decoration-none">#</a></th>
                                        <th>Cover</th>
                                        <th><a href="<?= sortUrl('title') ?>" class="text-white text-decoration-none">Title</a></th>
                                        <th><a href="<?= sortUrl('author') ?>" class="text-white text-decoration-none">Author</a></th>
                                        <th><a href="<?= sortUrl('genre') ?>" class="text-white text-decoration-none">Genre</a></th>
                                        <th><a href="<?= sortUrl('year') ?>" class="text-white text-decoration-none">Year</a></th>
                                        <th><a href="<?= sortUrl('pages') ?>" class="text-white text-decoration-none">Pages</a></th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($filtered_books)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No books found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($filtered_books as $index => $book): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td>
                                                    <?php if (!empty($book['image_url'])): ?>
                                                        <img src="<?= htmlspecialchars($book['image_url']) ?>" width="50" height="50" class="img-thumbnail" alt="Cover">
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($book['title']) ?></td>
                                                <td><?= htmlspecialchars($book['author']) ?></td>
                                                <td><?= htmlspecialchars($book['genre']) ?></td>
                                                <td><?= htmlspecialchars($book['year']) ?></td>
                                                <td><?= htmlspecialchars($book['pages']) ?></td>
                                                <td>
                                                    <a href="?edit_id=<?= $book['id'] ?>&search=<?= urlencode($search) ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
                                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?= $book['id'] ?>">🗑️ Delete</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal (Bootstrap 5) -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this book? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <form method="POST" id="deleteForm">
                        <input type="hidden" name="delete_id" id="delete_id">
                        <button type="button" class="btn btn-secondary" 