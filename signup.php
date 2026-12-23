<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Taster Hub</title>

    <link rel="icon" href="resources/logo.png">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="bootstrap.css">

</head>

<body class="s-body">

    <!-- Carousel start -->

    <div id="carouselExampleCaptions" class="carousel slide">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="resources/hbg1.jpg" class="d-block w-100  ">
                <div class="carousel-caption d-none d-md-block">
                    <h5 class="col-lg-12 sch5">Become a Member of Taster Hub: Explore Exclusive Dining Experiences</h5>
                    <p class="col-lg-12 scp ">Join Taster Hub to access exclusive dining experiences and special offers. Discover hidden gems and stay updated on new restaurants</p>
                </div>
            </div>
            <div class="carousel-item ">
                <img src="resources/bg.jpg" class="d-block w-100  ">
                <div class="carousel-caption d-none d-md-block">
                    <h5 class="col-lg-12 sch5 ">Sign Up for Taster Hub: Unlock a World of Flavors</h5>
                    <p class="col-lg-12 scp ">Sign up to explore top dining spots and enjoy exclusive deals. Dive into a world of flavors with Taster Hub</p>
                </div>
            </div>
            <div class="carousel-item">
                <img src="resources/hbg3.jpg" class="d-block w-100 ">
                <div class="carousel-caption d-none d-md-block">
                    <h5 class="col-lg-12 sch5 ">Join Taster Hub Today: Discover Your Next Favorite Restaurant</h5>
                    <p class="col-lg-12 scp ">Find your next favorite restaurant by joining Taster Hub. Explore curated dining options and enjoy special offers.</p>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
    <!-- Carousel end -->

    <!-- Sign Up Form -->
    <div class=" signup-form">
        <h2 class="text-center">Sign Up</h2>
        <form onsubmit="signup(event)" >

            <div class="col-12 d-none" id="msgdiv">
                <div class="alert alert-danger" role="alert" id="msg">

                </div>
            </div>

            <div class="form-group">
                <label class="form-label">first Name</label>
                <input type="text" class="form-control" id="fname" placeholder="Enter your First name">
            </div>
            <div class="form-group">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" id="lname" placeholder="Enter your Last name">
            </div>
            <div class="form-group">
                <label class="form-label">Email address</label>
                <input type="email" class="form-control" id="email" placeholder="Enter your email">
            </div>
            <div class="form-group">
                <label class="form-label">Mobile</label>
                <input class="form-control" id="mobile" placeholder="Enter your Mobile">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" id="password" placeholder="Enter your password">
            </div>
            <button class="col-lg-12 col-12 btn btn-primary" onclick="signup();">Sign Up</button>
        </form>
        <div class="container">
            <div class="row  mt-3 d-block ">
                <button class=" btn-primaryy" onclick="location.href='index.php'">Home</button>
                <button class="btn btn-warning mt-3" onclick="location.href='signin.php'">Sign In</button>
            </div>
            
        </div>
    </div>
    <!-- Sign Up Form -->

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

    <script src="bootstrap.js"></script>
    <script src="script.js"></script>
</body>

</html>