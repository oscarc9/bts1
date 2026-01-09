# 🛒 Système de Panier E-commerce

## ✅ Fonctionnalités implémentées

### 🔐 **Gestion des utilisateurs**
- ✅ **Utilisateurs connectés** : Panier sauvegardé avec leur ID utilisateur
- ✅ **Utilisateurs invités** : Session temporaire avec ID unique (`guest_xxxxx`)
- ✅ **Transfert automatique** : Le panier invité est transféré lors de la connexion
- ✅ **Fusion intelligente** : Les quantités sont additionnées si produits identiques

### 🛍️ **Gestion du panier**
- ✅ **Ajout produits** : Bouton "Ajouter au panier" dans x60.php, souris.php, micro.php
- ✅ **Quantités dynamiques** : +1 à chaque clic ou cumul si produit déjà présent
- ✅ **Sauvegarde en base** : Tous les paniers stockés dans la table `panier`
- ✅ **Product_ID corrects** : 1=Clavier, 2=Souris, 3=Micro

### 📱 **Interface utilisateur**
- ✅ **Panier amélioré** : Design moderne avec totaux et messages
- ✅ **Messages contextuels** : Confirmation d'ajout, invitation à se connecter
- ✅ **Navigation cohérente** : Liens corrigés vers connexion.php

## 🗄️ **Structure de la base de données**

```sql
-- Table products
CREATE TABLE products (
    id_products INT PRIMARY KEY,
    nom_produit VARCHAR(255),
    prix VARCHAR(50)
);

-- Table users  
CREATE TABLE users (
    id_users INT PRIMARY KEY AUTO_INCREMENT,
    mail VARCHAR(255),
    password VARCHAR(255)
);

-- Table panier
CREATE TABLE panier (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id VARCHAR(50),
    user_id VARCHAR(255),
    quantity VARCHAR(50)
);
```

## 🚀 **Installation et configuration**

1. **Importez les données** :
   ```sql
   -- Exécutez le fichier insert_products.sql dans votre base de données
   ```

2. **Configuration base de données** :
   - Vérifiez les paramètres dans `connexion_pdo.php`
   - Host: localhost
   - Database: monsite
   - User: root
   - Password: (vide)

3. **Test du système** :
   - Visitez x60.php, souris.php ou micro.php
   - Ajoutez des produits au panier
   - Vérifiez panier.php
   - Testez connexion/déconnexion

## 📋 **Flux utilisateur**

### **Utilisateur invité** :
1. Visite un produit → Ajoute au panier
2. Session temporaire créée automatiquement
3. Panier visible dans panier.php
4. Invitation à se connecter pour commander

### **Utilisateur connecté** :
1. Se connecte via connexion.php
2. Son panier est récupéré depuis la base
3. Si panier invité existant → fusion automatique
4. Peut procéder au paiement

## 🔧 **Fichiers modifiés/créés**

### **Nouveaux fichiers** :
- `connexion_pdo.php` - Connexion base de données
- `connexion.php` - Connexion utilisateurs + transfert panier
- `deconnexion.php` - Déconnexion propre
- `insert_products.sql` - Script d'insertion données

### **Fichiers modifiés** :
- `add_to_cart.php` - Gestion invités + connectés
- `panier.php` - Interface améliorée
- `x60.php, souris.php, micro.php` - Product_ID corrigés + liens connexion
- `login.php` - Table 'users' au lieu de 'user'

## 🎯 **Points clés du système**

### **Identifiants utilisateur** :
- **Connecté** : `$_SESSION['user_id']` = ID réel depuis table users
- **Invité** : `$_SESSION['guest_id']` = "guest_uniqid_timestamp"

### **Logique d'ajout au panier** :
```php
// Si produit existe déjà: quantity = ancienne_qty + nouvelle_qty
// Sinon: nouvel enregistrement dans panier
```

### **Transfert de panier** :
```php
// Lors de la connexion:
// 1. Récupérer panier invité
// 2. Fusionner avec panier utilisateur
// 3. Supprimer données invité
```

## ✨ **Avantages du système**

1. **Expérience fluide** : L'utilisateur peut ajouter au panier sans compte
2. **Pas de perte** : Le panier est préservé lors de la connexion
3. **Base de données** : Tout est persistant, pas de cookies
4. **Évolutif** : Facile d'ajouter produits, fonctionnalités
5. **Sécurisé** : Sessions PHP + requêtes préparées PDO

## 🎉 **Test recommandé**

1. Ajoutez produits en tant qu'invité
2. Créez un compte (login.php)
3. Connectez-vous (connexion.php)
4. Vérifiez que le panier est toujours là
5. Déconnectez-vous (deconnexion.php)
6. Reconnectez-vous → panier toujours présent !

---
*Système développé pour une gestion complète du panier e-commerce avec support utilisateurs connectés et invités.* 