<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin SignIn | Taster Hub</title>

    <link rel="stylesheet" href="bootstrap.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css" />

    <link rel="icon" href="resources/logo.png" />

    <style>
    /* Custom CSS */
    </style>
</head>

<body class="ad-body">
    <div class="container-fluid d-flex align-items-center justify-content-center min-vh-100  ">
        <div class="row justify-content-center w-100">

            <div class="col-lg-6 text-center ">
                <div class="adminlogo mx-auto"></div>
                <p class="title01 ">Hi, Welcome to Taster Hub Admins</p>
            </div>

            <div class="col-12 col-lg-8 p-4">
                <div class="row shadow-lg rounded-4 bg-white">
                    <div class="col-lg-6 d-none d-lg-block p-0">
                        <div class="background"></div>
                    </div>

                    <div class="col-12 col-lg-6 p-5 d-flex flex-column justify-content-center  ">
                        <p class="title02">Sign In to your Account.</p>
                        <form>
                            <div class="mb-3">
                                <label for="email" class="form-label ">Email</label>
                                <input type="email" class="form-control" id="email" placeholder="ex: john@gmail.com" />
                            </div>
                            <div class="d-grid gap-2 d-md-block">
                                <button type="button" class="btn btn-primary mb-2" onclick="adminVerification();">Send
                                    Verification Code</button>
                                <button type="button" class="btn btn-danger" onclick="location.href='signin.php';">Back
                                    to Customer Log In</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Verification Modal -->
            <div class="modal fade " id="verificationModal" tabindex="-1" aria-labelledby="verificationModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="verificationModalLabel">Admin Verification</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label for="vcode" class="form-label">Enter Your Verification Code</label>
                            <input type="text" class="form-control" id="vcode">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" onclick="verify();">Verify</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End of Modal -->

            <div class="col-12 fixed-bottom text-center mt-3 ">
                <p>&copy; 2024 Taster Hub | All Rights Reserved</p>
            </div>

        </div>
    </div>

    <script src="bootstrap.bundle.js"></script>
    <script src="script.js"></script>
</body>

</html>