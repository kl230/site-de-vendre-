<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$product_id = $_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if(!$product) {
        header("Location: dashboard.php");
        exit();
    }
} catch(PDOException $e) {
    $error = "Erreur lors de la récupération du produit";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - Détails</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Notre Boutique</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Accueil</a>
                <a class="nav-link" href="cart.php">
                    <i class="bi bi-cart"></i> Panier
                    <?php if(!empty($_SESSION['cart'])): ?>
                        <span class="badge bg-danger"><?php echo count($_SESSION['cart']); ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link" href="logout.php">Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php else: ?>
            <div class="row">
                <div class="col-md-6">
                    <?php if(!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                        <img src="<?php echo $product['image_path']; ?>" class="img-fluid rounded" alt="<?php echo $product['name']; ?>">
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 400px;">
                            <i class="bi bi-image" style="font-size: 4rem; color: #6c757d;"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <h1><?php echo $product['name']; ?></h1>
                    <p class="h3 text-primary"><?php echo $product['price']; ?> $</p>
                    
                    <div class="mb-3">
                        <span class="badge bg-secondary"><?php echo $product['category']; ?></span>
                        <span class="badge bg-info"><?php echo $product['brand']; ?></span>
                    </div>
                    
                    <p class="text-muted">Quantité disponible: <?php echo $product['quantity']; ?></p>
                    
                    <?php if($product['quantity'] > 0 && $_SESSION['role'] == 'client'): ?>
                        <form action="cart.php" method="POST" class="mt-4">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <label for="quantity" class="form-label">Quantité</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" 
                                           value="1" min="1" max="<?php echo $product['quantity']; ?>" required>
                                </div>
                                <div class="col-md-8">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-lg w-100">
                                        <i class="bi bi-cart-plus"></i> Ajouter au panier
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php elseif($product['quantity'] <= 0): ?>
                        <div class="alert alert-warning">Produit en rupture de stock</div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <h4>Description</h4>
                        <p><?php echo !empty($product['description']) ? $product['description'] : 'Aucune description disponible.'; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Retour aux produits
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>