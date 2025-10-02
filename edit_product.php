<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header("Location: products.php");
        exit();
    }
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des informations du produit : " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $name = $_POST['name'];
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $category = $_POST['category'];
    $brand = $_POST['brand'];
    $description = $_POST['description'];
    
    if (empty($name) || empty($price) || empty($quantity)) {
        $error = "Le nom, le prix et la quantité sont des champs obligatoires";
    } elseif ($price <= 0) {
        $error = "Le prix doit être supérieur à zéro";
    } elseif ($quantity < 0) {
        $error = "La quantité ne peut pas être négative";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, quantity = ?, category = ?, brand = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $price, $quantity, $category, $brand, $description, $product_id]);
            
            $success = "Produit mis à jour avec succès";
            
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = "Erreur lors de la mise à jour du produit : " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_product'])) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $order_count = $stmt->fetchColumn();
        
        if ($order_count > 0) {
            $error = "Impossible de supprimer le produit car il est associé à des commandes existantes";
        } else {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            
            $_SESSION['success_msg'] = "Produit supprimé avec succès";
            header("Location: products.php");
            exit();
        }
    } catch (PDOException $e) {
        $error = "Erreur lors de la suppression du produit : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le produit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <img class="image" src="12.jpg"><a class="navbar-brand" href="index.php">Notre Boutique en Ligne</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">Bonjour, <?php echo $_SESSION['username']; ?> (Admin)</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Gestion des produits</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Déconnexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Modifier le produit</h4>
                        <a href="products.php" class="btn btn-secondary btn-sm">Retour à la liste des produits</a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Nom du produit <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($product['name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="price" class="form-label">Prix ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="price" name="price" 
                                           value="<?php echo $product['price']; ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="quantity" class="form-label">Quantité <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" 
                                           value="<?php echo $product['quantity']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label">Catégorie</label>
                                    <input type="text" class="form-control" id="category" name="category" 
                                           value="<?php echo htmlspecialchars($product['category']); ?>">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="brand" class="form-label">Marque</label>
                                    <input type="text" class="form-control" id="brand" name="brand" 
                                           value="<?php echo htmlspecialchars($product['brand']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($product['description']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="row mt-4">
                                <div class="col-12">
                                    <button type="submit" name="update_product" class="btn btn-primary">
                                        <i class="bi bi-check-lg"></i> Mettre à jour le produit
                                    </button>
                                    
                                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                        <i class="bi bi-trash"></i> Supprimer le produit
                                    </button>
                                    
                                    <a href="products.php" class="btn btn-secondary">Annuler</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Informations supplémentaires</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Numéro du produit:</strong> <?php echo $product['id']; ?></p>
                                <p><strong>Ajouté par:</strong> <?php echo $product['added_by']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Date d'ajout:</strong> <?php echo $product['added_at']; ?></p>
                                <p><strong>Statut:</strong> 
                                    <span class="badge <?php echo $product['quantity'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $product['quantity'] > 0 ? 'Disponible' : 'Non disponible'; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmation de suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le produit "<?php echo htmlspecialchars($product['name']); ?>" ?</p>
                    <p class="text-danger"><strong>Attention:</strong> Cette action est irréversible.</p>
                </div>
                <div class="modal-footer">
                    <form method="POST" class="d-inline">
                        <button type="submit" name="delete_product" class="btn btn-danger">Oui, supprimer</button>
                    </form>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const price = document.getElementById('price').value;
                const quantity = document.getElementById('quantity').value;
                
                if (price <= 0) {
                    e.preventDefault();
                    alert('Le prix doit être supérieur à zéro');
                    return false;
                }
                
                if (quantity < 0) {
                    e.preventDefault();
                    alert('La quantité ne peut pas être négative');
                    return false;
                }
            });
        });
    </script>
</body>
</html>