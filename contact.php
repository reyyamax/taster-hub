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

<body class="c-body">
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
                        <a class="nav-link" href="menu.php">Menu</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link" href="aboutus.php">About Us</a>
                    </li>
                    <li class="nav-item  ">
                        <a class="nav-link active " href="#">Contact </a>
                    </li>
                </ul>
                <button class="btn btn-primary c" onclick="location.href='signup.php';"> SIGN UP</button>
            </div>
        </nav>
    </header>
    <!-- Header -->

    <!-- content -->
    <div class="container contact-section c-section">
        <div class="row">
            <div class="col-md-12">
                <div class="form-section f-section">
                    <h3>Send Us a Message</h3>
                    <form action="#" method="post">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" placeholder="Enter your name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" placeholder="Enter your email" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" rows="5" placeholder="Write your message"
                                required></textarea>
                        </div>
                        <button type="submit" class="btn btn-custom  c-submit">Submit</button>
                    </form>
                </div>
            </div>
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