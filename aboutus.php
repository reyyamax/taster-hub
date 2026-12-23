<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taster Hub</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="style.css">

    <link rel="icon" href="resources/logo.png">

    <style>

    </style>


</head>

<body class="a-body">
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
                        <a class="nav-link  " href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link active " href="aboutus.php">About Us</a>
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

    <!-- Hero Section -->
    <section class="hero-section h-section">
        <div class="overlay"></div>
        <div class="hero-content h-content">
            <h1>Welcome to Taster Hub</h1>
            <p>Discover the story behind our culinary journey</p>
            <a href="index.php" class="btn btn-primary">Learn More</a>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about-section text-center">
        <div class="container">
            <h2>About Us</h2>
            <p>At Taster Hub, we're passionate about providing you with the best dining experience. Our story began with
                a love for food and a mission to bring gourmet flavors to your table.</p>
        </div>
    </section>

    <!-- Team Section -->
    <section id="team" class="team-section text-center">
        <div class="container">
            <h2>Meet Our Team</h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="resources/chef2.jpg" alt="Chef 1" class="img-fluid">
                        <h5>Chef John Doe</h5>
                        <p>Executive Chef</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="resources/chef1.jpeg" alt="Chef 2" class="img-fluid">
                        <h5>Chef Jane Smith</h5>
                        <p>Pastry Chef</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="resources/chef3.jpg" alt="Chef 3" class="img-fluid">
                        <h5>Chef Emily Brown</h5>
                        <p>Sous Chef</p>
                    </div>
                </div>
            </div>
        </div>
    </section>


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