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

<body class="main-body">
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
                        <a class="nav-link active " href="#">Home</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="aboutus.php">About Us</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="contact.php">Contact Us</a>
                    </li>
                </ul>
                <button class="btn btn-primary c" onclick="location.href='signup.php';"> SIGN UP</button>
            </div>
        </nav>
    </header>
    <!-- Header -->

    <!-- Hero Section -->
    <section class="hero bg-primary text-white text-center hs">
        <div class="container">
            <h1 class="display-4">Welcome to Taster Hub!</h1>
            <p class="lead">Your ultimate destination for delicious dining experiences.</p>
            <button type="button" class="btn btn-light btn-lg" onclick="location.href='signup.php';">
                Get Started</button>
        </div>
    </section>
    <!-- Hero Section -->

    <!-- Testimonials -->
    <section class="testimonials text-center py-5 ts">
        <div class="container">
            <h2 class="display-4 th2 ">What Our Customers Say</h2>
            <div class="row">
                <div class="col-md-4">
                    <blockquote class="blockquote">
                        <p class="mb-0">"The best dining experience I've ever"</p>
                    </blockquote>
                </div>
                <div class="col-md-4">
                    <blockquote class="blockquote">
                        <p class="mb-0">"Incredible food and amazing service."</p>
                    </blockquote>
                </div>
                <div class="col-md-4">
                    <blockquote class="blockquote">
                        <p class="mb-0">"A must-visit for food lovers!"</p>
                    </blockquote>
                </div>
            </div>
        </div>
    </section>
    <!-- Testimonials -->

    <!-- cards -->
    <div class="container">
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <img src="resources/food/Jack Daniels Burgers .jpeg" class="card-img-top">
                    <div class="card-body">
                        <h5 class="card-title ch5 ">Jack Daniels Burgers</h5>
                        <p class="card-text cp ">Burgers with a smoky, whiskey-infused glaze.</p>
                    </div>
                    <div class="card-footer">
                        <small class="text-body-secondary">Last updated 3 mins ago</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <img src="resources/desert/Chocolate Strawberry Cake.jpeg" class="card-img-top">
                    <div class="card-body">
                        <h5 class="card-title ch5 ">Chocolate Strawberry Cake</h5>
                        <p class="card-text cp ">A rich chocolate cake layered with fresh strawberry filling</p>
                    </div>
                    <div class="card-footer">
                        <small class="text-body-secondary">Last updated 3 mins ago</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <img src="resources/drinks/Cocktail.jpeg" class="card-img-top">
                    <div class="card-body">
                        <h5 class="card-title ch5 ">Cocktail</h5>
                        <p class="card-text cp ">A mixed drink with spirits and various mixers, offering diverse
                            flavors.</p>
                    </div>
                    <div class="card-footer">
                        <small class="text-body-secondary">Last updated 3 mins ago</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- cards -->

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