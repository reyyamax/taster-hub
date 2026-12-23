<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taster Hub</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="style.css">

    <link rel="icon" href="resources/logo.png">


</head>

<body class="h-body">
    <!-- Header -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
            <a class="navbar-brand hs " href="index.php">
                <img src="resources/logo.png" alt="Taste Hub Logo" class="logo"> Taster Hub
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse hs " id="navbarNav">
                <ul class=" col-lg-11 navbar-nav hs ">
                    <li class="nav-item  ">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link active " href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="aboutus.php">About Us</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="contact.php">Contact Us </a>
                    </li>
                </ul>
                <button class="btn btn-primary c" onclick="location.href='signup.php';"> SIGN UP</button>
            </div>
        </nav>
    </header>
    <!-- Header -->

    <!-- menu card -->
    <div class="container my-5">
        <div class="row">
            <h1 class="mh5">Our Top Selling</h1>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/food/chiken burger.jpeg" alt="Menu Item 1"
                        class="menu-img img-fluid w-100 h-100">
                    <div class="menu-details">
                        <h4 class="menu-title">Chiken Burger</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1500.00</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/desert/Galaxy Macarons.jpeg" alt="Menu Item 2"
                        class="menu-img img-fluid w-100 h-100">
                    <div class="menu-details">
                        <h4 class="menu-title">Galaxy Macarons</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1000.00</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/drinks/fresh-cool-lemonade-.jpg" alt="Menu Item 3"
                        class="menu-img img-fluid w-100 h-100 ">
                    <div class="menu-details">
                        <h4 class="menu-title">Fresh-cool-lemonade</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1000.00</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/food/Jollof Rice With Chicken.jpeg" alt="Menu Item 3"
                        class="menu-img img-fluid w-100 h-100 ">
                    <div class="menu-details">
                        <h4 class="menu-title">Jollof Rice With Chicken</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1500.00</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/desert/Dragon Fruit Panna Cotta Shooters.jpeg" alt="Menu Item 3"
                        class="menu-img img-fluid w-100 h-100 ">
                    <div class="menu-details">
                        <h4 class="menu-title">Dragon Fruit Panna Cotta Shooters</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1400.00</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="menu-item">
                    <img src="resources/drinks/Strawberry Freakshakes .jpeg" alt="Menu Item 3"
                        class="menu-img img-fluid w-100 h-100 ">
                    <div class="menu-details">
                        <h4 class="menu-title">Strawberry Freakshakes</h4>
                        <p class="menu-description">A brief description of the menu item goes here.</p>
                        <p class="menu-price">Rs.1400.00</p>
                    </div>
                </div>
            </div>
            <!-- menu card -->
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer bg-dark text-light text-center py-3">
        <div class="container">
            <p>&copy; 2024 Taster Hub. All Rights Reserved.</p>
            <div class="social-media">
                <a href="#" class="text-light mx-2">Facebook</a>
                <a href="#" class="text-light mx-2">Twitter</a>
                <a href="#" class="text-light mx-2">Instagram</a>
            </div>
        </div>
    </footer>
    <!-- Footer -->


    <script src="script.js"></script>
    <script src="bootstrap.js"></script>
</body>

</html>