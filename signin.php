<?php

include "connection.php";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taster Hub Sign-In</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="bootstrap.css">

    <link rel="icon" href="resources/logo.png">

</head>

<body class="si-body">

    <div class="carousel-container">
        <div class="carousel-slide">
            <div class="carousel-image"></div>
            <div class="carousel-image"></div>
            <div class="carousel-image"></div>
        </div>
        <div class="overlay"></div>
    </div>

    <div class="login-container col-lg-4 ">
        <h2>Sign In</h2>
        <form onsubmit="signIn(event)">

            <div class="col-12 d-none" id="msgdiv1">
                <div class="alert alert-danger" role="alert" id="msg1"></div>
            </div>

            <?php
            $email = "";
            $password = "";

            if (isset($_COOKIE["email"])) {
                $email = $_COOKIE["email"];
            }

            if (isset($_COOKIE["password"])) {
                $password = $_COOKIE["password"];
            }
            ?>

            <div class="form-group">
                <label class="form-label">Email address</label>
                <input type="email" id="email2" value="<?php echo $email; ?>" placeholder="Enter email">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" id="password2" value="<?php echo $password; ?>" placeholder="Password">
            </div>
            <button type="submit" class="btn btn-primary col-lg-12 col-12 " onclick="signIn();">Sign In</button>
        </form>
        <div class="col-6 mt-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="rememberme" />
                <label class="form-check-label">Remember Me</label>
            </div>
        </div>
        <div class="col-12 text-end ">
            <a href="#" class="link-primary" onclick="forgotPassword();">Forgot Password?</a>
        </div>
        <div class="container mt-3">
            <div class="row">
                <button class="btn btn-warning" onclick="location.href='signup.php'">Sign Up</button>
            </div>
        </div>
        <div class="container mt-3">
            <div class="row">
                <button class="btn btn-info" onclick="location.href='adminSignin.php'">Go to Admin</button>
            </div>
        </div>
    </div>

    <!-- modal -->
    <div class="modal" tabindex="-1" id="fpmodal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Forgot Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-6">
                            <label class="form-label">New Password</label>
                            <div class="input-group mb-3">
                                <input type="password" class="form-control" id="np" />
                                <button id="npb" class="btn btn-outline-secondary" type="button"
                                    onclick="showPassword1();">Show</button>
                            </div>
                        </div>

                        <div class="col-6">
                            <label class="form-label">Re-type Password</label>
                            <div class="input-group mb-3">
                                <input type="password" class="form-control" id="rnp" />
                                <button id="rnpb" class="btn btn-outline-secondary" type="button"
                                    onclick="showPassword2();">Show</button>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Verification Code</label>
                            <input type="text" class="form-control" id="vcode" />
                        </div>

                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="resetpass();">Reset</button>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script src="bootstrap.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>