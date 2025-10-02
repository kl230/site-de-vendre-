<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'];
    $quantity = intval($_POST['quantity']);
    $address = $_POST['address'];
    $payment_method = $_POST['payment_method'];
    $client_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND quantity >= ? FOR UPDATE");
        $stmt->execute([$product_id, $quantity]);
        $product = $stmt->fetch();
        
        if ($product) {
            $total_price = $product['price'] * $quantity;
            
            $stmt = $pdo->prepare("INSERT INTO orders (client_id, product_id, quantity, total_price, address, payment_method) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$client_id, $product_id, $quantity, $total_price, $address, $payment_method]);
            
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $stmt->execute([$quantity, $product_id]);
            
            $pdo->commit();
            
            $_SESSION['success_msg'] = "Votre commande a été passée avec succès ! Numéro de commande : " . $pdo->lastInsertId();
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Produit non disponible ou quantité demandée non disponible";
            $pdo->rollBack();
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Une erreur s'est produite lors de la passation de la commande : " . $e->getMessage();
    }
} else {
    header("Location: dashboard.php");
    exit();
}

if (!empty($error)) {
    $_SESSION['error_msg'] = $error;
    header("Location: dashboard.php");
    exit();
}
?>