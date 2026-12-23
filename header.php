<?php

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taster Hub</title>

    <!-- Bootstrap & Fonts -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lora:wght@400&family=Montserrat:wght@400;700&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="resources/logo.png">

    <style>
    /* NAVBAR  */
    .royal-header {
        background-color: #2c3e50;
        border-bottom: 5px solid #f39c12;
        position: relative;
        animation: colorChange 15s infinite;
    }

    .royal-header .navbar-brand {
        font-family: 'Playfair Display', serif;
        font-size: 1.5rem;
        color: #f39c12;
    }

    .royal-header .navbar-nav .nav-link {
        font-family: 'Montserrat', sans-serif;
        font-size: 1.1rem;
        font-weight: bolder;
        color: #ecf0f1;
        transition: all 0.3s ease;
        position: relative;
        padding: 10px 15px;
    }

    .royal-header .navbar-nav .nav-link:hover {
        color: #fff;
        background-color: black;
        border-radius: 5px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .royal-header .navbar-nav .nav-item.active .nav-link {
        color: lightcyan;
        background-color: #e67e22;
        border-radius: 5px;
        font-weight: bold;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
    }

    .royal-header .navbar-nav .nav-item .icon {
        font-size: 1.5rem;
        color: lightcyan;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        background-color: #34495e;
        min-width: 160px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        border-radius: 5px;
        z-index: 1;
        top: 100%;
        left: 0;
    }

    .dropdown-content a {
        padding: 12px 16px;
        text-decoration: none;
        display: block;
        font-size: 1.1rem;
        font-weight: bolder;
        color: #ecf0f1;
    }

    .dropdown-content a:hover {
        background-color: black;
        color: #fff;
        border-radius: 5px;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    @keyframes colorChange {
        0% {
            background-color: #2c3e50;
        }

        20% {
            background-color: #34495e;
        }

        40% {
            background-color: #2ecc71;
        }

        60% {
            background-color: #e74c3c;
        }

        80% {
            background-color: #8e44ad;
        }

        100% {
            background-color: #2c3e50;
        }
    }

    /* Search bar */
    .search-bar {
        width: 100%;
        max-width: 400px;
        margin-left: auto;
        margin-right: auto;
        position: relative;
    }

    .search-bar input {
        border-radius: 20px;
        border: 2px solid #f39c12;
        padding: 5px 15px;
        width: 100%;
        outline: none;
        font-size: 1rem;
    }

    .search-bar input:focus {
        border-color: #e67e22;
        box-shadow: 0 0 10px rgba(230, 126, 34, 0.5);
    }

    .search-bar .btn-search {
        position: absolute;
        right: 5px;
        top: 5px;
        border: none;
        background: none;
        color: white;
        font-size: 1.2rem;
    }

    .search-bar .btn-search:hover {
        color: black;
    }
    </style>
</head>

<body>
    <header class="navbar navbar-expand-lg navbar-light royal-header col-12 p-3">
        <a class="navbar-brand text-light" href="home.php">
            <img src="resources/logo.png" alt="Taster Hub Logo" width="35" height="35" class="d-inline-block align-top">
            Taster Hub
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <form class="search-bar mx-auto my-2 d-flex" action="search.php" method="get">
                <input type="text" name="q" class="form-control"
                    placeholder="Search for food, categories, or products...">
                <button type="submit" class="btn btn-warning ml-2"><i class="fas fa-search"></i></button>
            </form>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item active"><a class="nav-link text-light" href="home.php">Home</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-light" href="#" id="navbarDropdown" role="button"
                        data-toggle="dropdown">Taster Hub</a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item" href="sellingHistory.php">My Selling</a>
                        <a class="dropdown-item" href="myProducts.php">My Products</a>
                        <a class="dropdown-item" href="purchasingHistory.php">Purchase History</a>
                        <a class="dropdown-item" href="adminSignin.php">Contact Admin</a>
                    </div>
                </li>
                <li class="nav-item"><a class="nav-link text-light" href="signup.php">Sign-out</a></li>
                <li class="nav-item"><a class="nav-link text-light" href="cart.php"><i
                            class="fas fa-shopping-cart icon"></i></a></li>
                <li class="nav-item"><a class="nav-link text-light" href="userProfile.php"><i
                            class="fas fa-user icon"></i></a></li>
            </ul>
        </div>
    </header>

    <!-- JS Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.10.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>