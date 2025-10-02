<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

if(isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND quantity > 0");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if($product && $quantity > 0 && $quantity <= $product['quantity']) {
            if(!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            if(isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $quantity,
                    'image' => $product['image_path']
                ];
            }
            
            $_SESSION['success'] = "Produit ajouté au panier avec succès!";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Erreur lors de l'ajout au panier";
    }
}

if(isset($_GET['remove'])) {
    $product_id = $_GET['remove'];
    if(isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['success'] = "Produit retiré du panier";
    }
}

if(isset($_GET['clear'])) {
    unset($_SESSION['cart']);
    $_SESSION['success'] = "Panier vidé";
}

if(isset($_POST['update_cart'])) {
    foreach($_POST['quantities'] as $product_id => $quantity) {
        if(isset($_SESSION['cart'][$product_id])) {
            if($quantity > 0) {
                $_SESSION['cart'][$product_id]['quantity'] = $quantity;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
        }
    }
    $_SESSION['success'] = "Panier mis à jour";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Panier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Notre Boutique</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Continuer mes achats</a>
                <a class="nav-link" href="logout.php">Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Mon Panier</h2>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if(!empty($_SESSION['cart'])): ?>
            <form action="cart.php" method="POST">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_panier = 0;
                            foreach($_SESSION['cart'] as $product_id => $item): 
                                $total_produit = $item['price'] * $item['quantity'];
                                $total_panier += $total_produit;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if(!empty($item['image']) && file_exists($item['image'])): ?>
                                            <img src="<?php echo $item['image']; ?>" class="img-thumbnail me-3" style="width: 80px; height: 80px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center me-3" style="width: 80px; height: 80px;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                        <span><?php echo $item['name']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $item['price']; ?> $</td>
                                <td>
                                    <input type="number" name="quantities[<?php echo $product_id; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" class="form-control" style="width: 80px;">
                                </td>
                                <td><?php echo $total_produit; ?> $</td>
                                <td>
                                    <a href="cart.php?remove=<?php echo $product_id; ?>" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Total du panier:</strong></td>
                                <td colspan="2"><strong><?php echo $total_panier; ?> $</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="d-flex justify-content-between">
                    <button type="submit" name="update_cart" class="btn btn-warning">Mettre à jour le panier</button>
                    <a href="cart.php?clear=1" class="btn btn-danger">Vider le panier</a>
                    <a href="checkout.php" class="btn btn-success">Passer la commande</a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-info">
                Votre panier est vide. <a href="dashboard.php">Découvrez nos produits</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>