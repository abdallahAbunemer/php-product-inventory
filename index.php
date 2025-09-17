<?php
session_start();

// --- Part 1: Initialize ---
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        ["id" => 1, "name" => "Laptop", "description" => "A fast laptop", "price" => 1200, "category" => "Electronics", "image" => "https://via.placeholder.com/80"],
        ["id" => 2, "name" => "Book", "description" => "PHP Programming Guide", "price" => 25, "category" => "Books", "image" => "https://via.placeholder.com/80"],
    ];
}
$products = &$_SESSION['products'];

$errors = [];
$successMessage = "";
$editId = $_GET['edit_id'] ?? null;
$submittedData = ["name"=>"","description"=>"","price"=>"","category"=>"","image"=>""];

// --- Editing ---
if ($editId) {
    foreach ($products as $p) {
        if ($p['id'] == $editId) {
            $submittedData = $p;
        }
    }
}

// --- Deleting ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $deleteId = $_POST['delete_id'];
    $products = array_filter($products, fn($p) => $p['id'] != $deleteId);
    $_SESSION['products'] = array_values($products);
    $successMessage = "Product deleted successfully!";
}

// --- Add/Edit ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['delete_id'])) {
    $submittedData["name"] = trim($_POST["name"]);
    $submittedData["description"] = trim($_POST["description"]);
    $submittedData["price"] = trim($_POST["price"]);
    $submittedData["category"] = trim($_POST["category"]);
    $submittedData["image"] = trim($_POST["image"]);

    // Validation
    if ($submittedData["name"] === "") $errors["name"] = "Product name is required.";
    if ($submittedData["description"] === "") $errors["description"] = "Description is required.";
    if ($submittedData["price"] === "" || !is_numeric($submittedData["price"]) || $submittedData["price"] <= 0) $errors["price"] = "Price must be a positive number.";
    if ($submittedData["category"] === "") $errors["category"] = "Please select a category.";
    if ($submittedData["image"] === "") $errors["image"] = "Image URL is required.";

    if (empty($errors)) {
        if ($editId) {
            // Update
            foreach ($products as &$p) {
                if ($p['id'] == $editId) {
                    $p = $submittedData;
                    $successMessage = "Product updated successfully!";
                }
            }
        } else {
            // Add
            $newId = count($products) + 1;
            $submittedData["id"] = $newId;
            $products[] = $submittedData;
            $successMessage = "Product added successfully!";
        }
        $submittedData = ["name"=>"","description"=>"","price"=>"","category"=>"","image"=>""];
        $editId = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Product Inventory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container my-4">
  <h1 class="mb-4">Product Inventory</h1>

  <!-- Success Message -->
  <?php if ($successMessage): ?>
    <div class="alert alert-success"><?= $successMessage ?></div>
  <?php endif; ?>

  <!-- Form -->
  <div class="card mb-4 shadow">
    <div class="card-body">
      <h4 class="card-title"><?= $editId ? "Edit Product" : "Add New Product" ?></h4>
      <form method="POST">
        <!-- Name -->
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-tag"></i> Product Name</label>
          <input type="text" name="name" placeholder="Enter product name"
                 class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($submittedData['name']) ?>">
          <div class="invalid-feedback"><?= $errors['name'] ?? '' ?></div>
        </div>

        <!-- Price -->
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-cash"></i> Price</label>
          <div class="input-group">
            <span class="input-group-text">$</span>
            <input type="text" name="price" placeholder="0.00"
                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                   value="<?= htmlspecialchars($submittedData['price']) ?>">
          </div>
          <div class="invalid-feedback"><?= $errors['price'] ?? '' ?></div>
        </div>

        <!-- Image -->
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-image"></i> Image URL</label>
          <input type="text" name="image" placeholder="https://example.com/image.jpg"
                 class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($submittedData['image']) ?>">
          <div class="invalid-feedback"><?= $errors['image'] ?? '' ?></div>
        </div>

        <!-- Category -->
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-list"></i> Category</label>
          <select name="category" class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>">
            <option value="">-- Select --</option>
            <?php foreach (["Electronics","Books","Clothes","Home"] as $cat): ?>
              <option value="<?= $cat ?>" <?= $submittedData['category']===$cat?'selected':'' ?>><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= $errors['category'] ?? '' ?></div>
        </div>

        <!-- Description -->
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-pencil-square"></i> Description</label>
          <textarea name="description" class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" placeholder="Write product description"><?= htmlspecialchars($submittedData['description']) ?></textarea>
          <div class="invalid-feedback"><?= $errors['description'] ?? '' ?></div>
        </div>

        <button type="submit" class="btn btn-<?= $editId ? 'warning' : 'primary' ?>">
          <i class="bi <?= $editId ? 'bi-pencil-square' : 'bi-plus-circle' ?>"></i>
          <?= $editId ? "Update Product" : "Add Product" ?>
        </button>
      </form>
    </div>
  </div>

  <!-- Product Table -->
  <h4>Product List</h4>
  <table class="table table-striped align-middle">
    <thead class="table-dark">
      <tr>
        <th>ID</th><th>Image</th><th>Name</th><th>Description</th><th>Price</th><th>Category</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td><?= $p['id'] ?></td>
        <td><img src="<?= $p['image'] ?>" width="60" class="rounded"></td>
        <td><?= $p['name'] ?></td>
        <td><?= $p['description'] ?></td>
        <td>$<?= $p['price'] ?></td>
        <td><?= $p['category'] ?></td>
        <td>
          <a href="?edit_id=<?= $p['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
          <!-- Delete with modal -->
          <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $p['id'] ?>"><i class="bi bi-trash"></i> Delete</button>
          <div class="modal fade" id="deleteModal<?= $p['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
              <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Confirm Delete</h5></div>
                <div class="modal-body">Are you sure you want to delete <b><?= $p['name'] ?></b>?</div>
                <div class="modal-footer">
                  <form method="POST">
                    <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
