
<!DOCTYPE html>
<html lang="en">

<head>

    <!-- Page settings -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Page title -->
    <title>SmartIMS | Login</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Custom CSS -->
   <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <!-- Main container -->
    <div class="container">

        <!-- Login card layout -->
        <div class="row justify-content-center align-items-center vh-100">

       <div class="col-lg-8 col-xl-7">

                <!-- Login card -->
                <div class="card shadow-lg border-0 rounded-4 overflow-hidden">

                    <div class="row g-0">

                        <!-- Left section -->
                        <div class="col-md-5 left-side">

                            <!-- Company logo -->
                           <img src="../assets/images/logo.png"
                            alt="SmartIMS Logo"
                              class="logo">
                              
                            <!-- Project name -->
                            <h2 class="mt-4 fw-bold">
                                SmartIMS
                            </h2>

                            <!-- Project description -->
                            <p class="mt-3">
                                Smart Inventory & Sales Management System
                            </p>

                        </div>

                        <!-- Right section -->
                        <div class="col-md-7">

                            <div class="login-area">

                                <!-- Login heading -->
                                <h3 class="text-center mb-4">
                                    Login
                                </h3>

                                <?php


                                // Show login error message
                            if (isset($_GET["error"])) {
                            ?>

                            <div class="alert alert-danger">

                            <?php echo htmlspecialchars($_GET["error"]); ?>

                            </div>

                            <?php
                            }
                                ?>
                                
                                <!-- Login form -->
                                <form action="authenticate.php" method="POST">

                                    <!-- Username field -->
                                    <div class="mb-3">

                                        <label class="form-label">
                                            Username
                                        </label>

                                        <div class="input-group">

                                            <span class="input-group-text">
                                                <i class="fa-solid fa-user"></i>
                                            </span>

                                            <input
                                                type="text"
                                                name="username"
                                                class="form-control"
                                                placeholder="Enter Username"
                                                required>

                                        </div>

                                    </div>

                                    <!-- Password field -->
                                    <div class="mb-3">

                                        <label class="form-label">
                                            Password
                                        </label>

                                        <div class="input-group">

                                            <span class="input-group-text">
                                                <i class="fa-solid fa-lock"></i>
                                            </span>

                                            <input
                                                type="password"
                                                id="password"
                                                name="password"
                                                class="form-control"
                                                placeholder="Enter Password"
                                                required>

                                        </div>

                                    </div>

                                    <!-- Show password option -->
                                    <div class="form-check mb-4">

                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            id="showPassword">

                                        <label class="form-check-label">

                                            Show Password

                                        </label>

                                    </div>

                                    <!-- Login button -->
                                    <button
                                        type="submit"
                                        class="btn btn-primary w-100 login-btn">

                                        <i class="fa-solid fa-right-to-bracket"></i>

                                        Login

                                    </button>

                                </form>

                            </div>

                        </div>
                        <!-- Right section ends -->

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript -->
    <script src="../assets/js/script.js"></script>

</body>

</html>
