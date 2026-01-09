<?php
session_start();
include 'connexion_pdo.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Vérification si l'email existe déjà
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE mail = ?");
    $stmt->execute([$email]);
    $emailExists = $stmt->fetchColumn();

    if ($emailExists) {
        $message = "Cet email est déjà utilisé. Veuillez en choisir un autre.";
    } else {
        try {
            // Hashage du mot de passe
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insertion du nouvel utilisateur
            $stmt = $pdo->prepare("INSERT INTO users (mail, password) VALUES (?, ?)");
            $stmt->execute([$email, $hashedPassword]);
            
            // Récupérer l'ID du nouvel utilisateur
            $user_id = $pdo->lastInsertId();
            
            // Sauvegarder l'ID de l'invité s'il existe
            $old_guest_id = isset($_SESSION['guest_id']) ? $_SESSION['guest_id'] : null;
            
            // Connecter automatiquement l'utilisateur
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_email'] = $email;
            
            // Transférer le panier de l'invité vers le compte utilisateur
            if ($old_guest_id) {
                transferGuestCartToUser($pdo, $old_guest_id, $user_id);
                unset($_SESSION['guest_id']);
            }
            
            $message = "Compte créé avec succès ! Vous êtes maintenant connecté.";
            
            // Redirection vers la page d'accueil après un court délai
            header("refresh:2;url=acceuil.php");
            
        } catch(PDOException $e) {
            $message = "Erreur lors de la création du compte : " . $e->getMessage();
        }
    }
}

// Fonction pour transférer le panier d'un invité vers un utilisateur connecté
function transferGuestCartToUser($pdo, $guest_id, $user_id) {
    try {
        // Récupérer les articles du panier invité
        $stmt = $pdo->prepare("SELECT product_id, quantity FROM panier WHERE user_id = ?");
        $stmt->execute([$guest_id]);
        $guest_items = $stmt->fetchAll();
        
        foreach ($guest_items as $item) {
            // Vérifier si l'article existe déjà dans le panier utilisateur
            $check_stmt = $pdo->prepare("SELECT quantity FROM panier WHERE user_id = ? AND product_id = ?");
            $check_stmt->execute([$user_id, $item['product_id']]);
            $existing = $check_stmt->fetch();
            
            if ($existing) {
                // Fusionner les quantités
                $new_qty = $existing['quantity'] + $item['quantity'];
                $update_stmt = $pdo->prepare("UPDATE panier SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $update_stmt->execute([$new_qty, $user_id, $item['product_id']]);
            } else {
                // Transférer l'article
                $insert_stmt = $pdo->prepare("UPDATE panier SET user_id = ? WHERE user_id = ? AND product_id = ?");
                $insert_stmt->execute([$user_id, $guest_id, $item['product_id']]);
            }
        }
        
        // Supprimer les articles invités restants
        $delete_stmt = $pdo->prepare("DELETE FROM panier WHERE user_id = ?");
        $delete_stmt->execute([$guest_id]);
        
    } catch (PDOException $e) {
        // En cas d'erreur, on continue sans bloquer la connexion
        error_log("Erreur transfert panier : " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte</title>
    <link rel="stylesheet" href="connexion.css">
</head>
<body>
    <div class="connexion">
        <h2>Créer un compte</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo (strpos($message, 'succès') !== false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>

            <button type="submit">Créer mon compte</button>
        </form>
        
        <div class="links">
            <p>Déjà un compte ? <a href="connexion.php">Se connecter</a></p>
            <p><a href="acceuil.php">Retour à l'accueil</a></p>
        </div>
    </div>
</body>
</html>