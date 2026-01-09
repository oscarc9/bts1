<?php
session_start();
include 'connexion_pdo.php';

$message = '';
$error = '';

// Traitement du formulaire de connexion
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        try {
            // Recherche de l'utilisateur par email avec mot de passe en clair
            $stmt = $pdo->prepare("SELECT id_users, mail, password FROM users WHERE mail = ? AND password = ?");
            $stmt->execute([$email, $password]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Connexion réussie
                $old_guest_id = isset($_SESSION['guest_id']) ? $_SESSION['guest_id'] : null;
                
                // Définir la session utilisateur
                $_SESSION['user_id'] = $user['id_users'];
                $_SESSION['user_email'] = $user['mail'];
                
                // Transférer le panier de l'invité vers le compte utilisateur
                if ($old_guest_id) {
                    transferGuestCartToUser($pdo, $old_guest_id, $user['id_users']);
                    unset($_SESSION['guest_id']);
                }
                
                $message = "Connexion réussie ! Bienvenue.";
                header("Location: acceuil.php");
                exit();
            } else {
                $error = "Email ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion : " . $e->getMessage();
        }
    }
}

// Fonction pour transférer le panier d'un invité vers un utilisateur connecté
function transferGuestCartToUser($pdo, $guest_id, $user_id) {
    try {
        // Commencer une transaction pour garantir l'intégrité
        $pdo->beginTransaction();
        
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
                // Insérer le nouvel article
                $insert_stmt = $pdo->prepare("INSERT INTO panier (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert_stmt->execute([$user_id, $item['product_id'], $item['quantity']]);
            }
        }
        
        // Supprimer tous les articles du panier invité
        $delete_stmt = $pdo->prepare("DELETE FROM panier WHERE user_id = ?");
        $delete_stmt->execute([$guest_id]);
        
        // Valider la transaction
        $pdo->commit();
        
    } catch (PDOException $e) {
        // En cas d'erreur, annuler la transaction
        $pdo->rollBack();
        error_log("Erreur transfert panier : " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="connexion.css">
</head>
<body>
    <div class="connexion">
        <h2>Connexion</h2>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required>
            </div>

            <button type="submit">Se connecter</button>
        </form>
        
        <div class="links">
            <p>Pas encore de compte ? <a href="login.php">Créer un compte</a></p>
            <p><a href="acceuil.php">Retour à l'accueil</a></p>
        </div>
    </div>
</body>
</html>