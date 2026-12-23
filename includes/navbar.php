<!-- SmartIMS Top Navbar -->

<nav class="top-navbar">

    <!-- Sidebar button -->
    <button class="sidebar-toggle">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Search box -->
    <div class="search-box">

        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            type="text"
            placeholder="Search products, sales, suppliers..."
        >

    </div>

    <!-- Navbar right section -->
    <div class="navbar-right">

        <!-- Notifications -->
        <button class="notification-btn">

            <i class="fa-regular fa-bell"></i>

            <span class="notification-badge">
                3
            </span>

        </button>

        <!-- Date and time -->
        <div class="text-center">

            <strong>
                <?php echo date("d M Y"); ?>
            </strong>

            <br>

            <small class="text-muted">
                <?php echo date("l"); ?>
            </small>

        </div>

        <!-- User profile -->
        <div class="profile">

            <div class="profile-avatar">

                <i class="fa-solid fa-user"></i>

            </div>

            <div class="profile-info">

                <strong>

                    <?php
                    echo $_SESSION["full_name"];
                    ?>

                </strong>

                <span>

                    <?php
                    echo $_SESSION["role"];
                    ?>

                </span>

            </div>

        </div>

    </div>

</nav>