<?php
session_start();
include 'connexion_pdo.php';

// Définir le taux de TVA
$taux_tva = 0.20; // 20%

// Afficher message de succès si présent
$message = '';
$error_message = '';
if (isset($_SESSION['cart_message'])) {
    $message = $_SESSION['cart_message'];
    unset($_SESSION['cart_message']);
}
if (isset($_SESSION['cart_error'])) {
    $error_message = $_SESSION['cart_error'];
    unset($_SESSION['cart_error']);
}

// Déterminer l'identifiant utilisateur (connecté ou invité)
if (isset($_SESSION['user_id'])) {
    $identifier = $_SESSION['user_id'];
    $is_guest = false;
} else {
    $identifier = $_SESSION['guest_id'] ?? null;
    $is_guest = true;
}

$items = [];
$total_ht = 0;
$total_tva = 0;
$total_ttc = 0;

if ($identifier) {
    try {
        $stmt = $pdo->prepare(
          'SELECT p.id, p.product_id, p.quantity, pr.nom_produit, pr.prix
           FROM panier p
           JOIN products pr ON p.product_id = pr.id_products
           WHERE p.user_id = ?'
        );
        $stmt->execute([$identifier]);
        $items = $stmt->fetchAll();
        
        // Calculer les totaux
        foreach ($items as $item) {
            $prix_ht = $item['prix'];
            $montant_ht = $prix_ht * $item['quantity'];
            $montant_tva = $montant_ht * $taux_tva;
            $montant_ttc = $montant_ht + $montant_tva;
            
            $total_ht += $montant_ht;
            $total_tva += $montant_tva;
            $total_ttc += $montant_ttc;
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors du chargement du panier : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre panier</title>
    <link rel="stylesheet" href="panier.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet"/>
    <style>
        .cart-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .message {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        .error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .cart-table th,
        .cart-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .cart-table th {
            background-color: #f5f5f5;
        }
        .total-section {
            text-align: right;
            font-size: 1.1em;
            margin-top: 20px;
            border-top: 2px solid #ddd;
            padding-top: 15px;
        }
        .total-section p {
            margin: 5px 0;
        }
        .total-ttc {
            font-size: 1.3em;
            font-weight: bold;
            color: #4CAF50;
            margin-top: 10px !important;
        }
        .empty-cart {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .continue-shopping {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
        .continue-shopping:hover {
            background-color: #45a049;
        }
        .auth-info {
            background-color: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }
        .delete-btn {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        .delete-btn:hover {
            background-color: #d32f2f;
        }
        .delete-form {
            display: inline;
            margin: 0;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .quantity-btn {
            background-color: #2196F3;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
        }
        .quantity-btn:hover {
            background-color: #1976D2;
        }
        .quantity-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .quantity-input {
            width: 50px;
            text-align: center;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .update-quantity-form {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .price-details {
            font-size: 0.9em;
            color: #666;
        }
        .price-ht {
            font-weight: normal;
        }
        .price-ttc {
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="cart-container">
        <h1><i class="ri-shopping-cart-line"></i> Votre Panier</h1>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <?php if ($is_guest && !empty($items)): ?>
            <div class="auth-info">
                <i class="ri-info-circle-line"></i>
                Vous naviguez en tant qu'invité. <a href="connexion.php">Connectez-vous</a> ou <a href="login.php">créez un compte</a> pour sauvegarder votre panier.
            </div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
            <div class="empty-cart">
                <i class="ri-shopping-cart-line" style="font-size: 64px; color: #ddd;"></i>
                <h2>Votre panier est vide</h2>
                <p>Découvrez nos produits et ajoutez-les à votre panier !</p>
                <a href="Produits.php" class="continue-shopping">Continuer les achats</a>
            </div>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix unitaire HT</th>
                        <th>TVA (20%)</th>
                        <th>Prix unitaire TTC</th>
                        <th>Quantité</th>
                        <th>Total TTC</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): 
                        $prix_ht = $item['prix'];
                        $tva_unitaire = $prix_ht * $taux_tva;
                        $prix_ttc = $prix_ht + $tva_unitaire;
                        $total_ligne_ttc = $prix_ttc * $item['quantity'];
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nom_produit']) ?></td>
                        <td class="price-ht"><?= number_format($prix_ht, 2) ?> €</td>
                        <td class="price-details"><?= number_format($tva_unitaire, 2) ?> €</td>
                        <td class="price-ttc"><?= number_format($prix_ttc, 2) ?> €</td>
                        <td>
                            <div class="quantity-controls">
                                <form method="POST" action="update_cart_quantity.php" class="update-quantity-form" id="quantity-form-<?= $item['id'] ?>">
                                    <input type="hidden" name="cart_item_id" value="<?= $item['id'] ?>">
                                    <button type="button" class="quantity-btn" onclick="decrementQuantity(<?= $item['id'] ?>)" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>
                                        <i class="ri-subtract-line"></i>
                                    </button>
                                    <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="quantity-input" id="quantity-<?= $item['id'] ?>" onchange="document.getElementById('quantity-form-<?= $item['id'] ?>').submit()">
                                    <button type="button" class="quantity-btn" onclick="incrementQuantity(<?= $item['id'] ?>)">
                                        <i class="ri-add-line"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <td class="price-ttc"><?= number_format($total_ligne_ttc, 2) ?> €</td>
                        <td>
                            <form method="POST" action="remove_from_cart.php" class="delete-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet article ?');">
                                <input type="hidden" name="cart_item_id" value="<?= $item['id'] ?>">
                                <button type="submit" class="delete-btn">
                                    <i class="ri-delete-bin-line"></i> Supprimer
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="total-section">
                <p>Total HT : <?= number_format($total_ht, 2) ?> €</p>
                <p>TVA (20%) : <?= number_format($total_tva, 2) ?> €</p>
                <p class="total-ttc">Total TTC : <?= number_format($total_ttc, 2) ?> €</p>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="Produits.php" class="continue-shopping" style="margin-right: 10px;">Continuer les achats</a>
                <?php if (!$is_guest): ?>
                    <a href="#" class="continue-shopping" style="background-color: #ff9800;">Procéder au paiement</a>
                <?php else: ?>
                    <a href="connexion.php" class="continue-shopping" style="background-color: #ff9800;">Se connecter pour commander</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="acceuil.php">← Retour à l'accueil</a>
        </div>
    </div>
    
    <script>
        function incrementQuantity(itemId) {
            const input = document.getElementById('quantity-' + itemId);
            input.value = parseInt(input.value) + 1;
            document.getElementById('quantity-form-' + itemId).submit();
        }
        
        function decrementQuantity(itemId) {
            const input = document.getElementById('quantity-' + itemId);
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
                document.getElementById('quantity-form-' + itemId).submit();
            }
        }
    </script>
</body>
</html>
