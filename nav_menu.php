<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-warehouse"></i> 
        </a>
        
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item">
                    <a class="nav-link" href="view_inventory.php">
                        <i class="fas fa-list-ul"></i> Audit and Verification
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link" href="add_inventory.php">
                        <i class="fas fa-plus-circle"></i> Add Item
                    </a>
                </li>
              <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-plus-circle"></i> Back to Dashboard
                    </a>
                </li>
                <?php 
                // We'll use the corrected check for the Super Admin (User ID 1)
                $is_admin = (($_SESSION["user_id"] ?? 0) == 1);
                if ($is_admin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_departments.php">
                            <i class="fas fa-boxes"></i> Manage Departments
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-user-circle"></i> 
                        Hello, **<?php echo htmlspecialchars($_SESSION["username"] ?? "Guest"); ?>**
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item" href="reset_password.php"><i class="fas fa-key"></i> Reset Password</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>