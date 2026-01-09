<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="Produits.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css" rel="stylesheet"/>

    <link rel="stylesheet" href="https://unpkg.com/boxicons@latest/css/boxicons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&icon_names=shopping_bag" />
</head>

<body>
    <header>
        <a href="acceuil.php" class="logo"><img src="logo.png" alt="logo"></a>

        <input type="checkbox" id="menu-toggle">

        <ul class="navbar">
            <li><a href="acceuil.php">Acceuil</a></li>
            <li><a href="Produits.php">Produits</a></li>
            <li><a href="Logiciel.php">Logiciel</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>

        <div class="main">
            <a href="panier.php" class="panier"><span class="material-symbols-outlined">shopping_bag</span></i>Panier</a>
            <a href="connexion.php" class="user"><i class="ri-user-fill"></i>Connexion</a>
            <label for="menu-toggle" class="menu-icon"><i class="bx bx-menu"></i></label>
        </div>
    </header>

    <div class="titre">
        <h1>Produits <span>:</span></h1>
    </div>


    <div class="produits">
        <div class="clavier">
            <a href="x60.php">
            <img src="clavier.png" alt="clavier">
            </a>

            <h3>Logitech x60 pro</h3>
            <p>149.99€</p>
        </div>
        <div class="souris">
            <a href="souris.php">
            <img src="souris1.png" alt="souris">
            </a>
            <h3>Logitech pro X Superlight 2</h3>
            <p>129.99€</p>
        </div>
        <div class="micro">
            <a href="micro.php">
            <img src="micro.png" alt="micro">
            </a>
            <h3>Yeti Studio</h3>
            <p>349.99€</p>

        </div>
    </div>
    
</body>