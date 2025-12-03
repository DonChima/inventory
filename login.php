<?php
// Start session management
session_start();

// --- Configuration Variables for Branding (Easy to Replace) ---
$org_name = "Institution Name"; 
$org_logo_class = "fas fa-university"; // Suggesting a more appropriate icon for a school
$logo_img_path = "log.jpg"; // Path to the logo image
// -----------------------------------------------------------------

// Check if the user is already logged in, if so, redirect them
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: dashboard.php");
    exit;
}

// Include database configuration file
require_once "config.php";

$username = $password = "";
$username_err = $password_err = $login_err = "";

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Validate input fields
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }
    
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }

    // 2. Validate credentials
    if (empty($username_err) && empty($password_err)) {
        // SQL Injection prevention using Prepared Statement
        $sql = "SELECT user_id, username, password_hash FROM users WHERE username = :username";
        
        if ($stmt = $pdo->prepare($sql)) {
            // Bind parameters
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username = $username;
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() == 1) {
                    $row = $stmt->fetch();
                    $hashed_password = $row["password_hash"];
                    
                    // Verify the password using the built-in PHP function
                    if (password_verify($password, $hashed_password)) {
                        
                        // Password is correct, start a new session
                        session_regenerate_id(); // Security best practice
                        $_SESSION["loggedin"] = true;
                        $_SESSION["user_id"] = $row["user_id"];
                        $_SESSION["username"] = $row["username"];
                        
                        // Redirect user to the dashboard page
                        header("location: dashboard.php");
                        exit;
                    } else {
                        // Password is not valid
                        $login_err = "Invalid username or password.";
                    }
                } else {
                    // Username doesn't exist
                    $login_err = "Invalid username or password.";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            unset($stmt); // Close statement
        }
    }
    unset($pdo);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory System</title>
    
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* --- Color Variables (Scalable & Professional) --- */
        :root {
            --primary-color: #17a2b8; /* Teal/Cyan */
            --secondary-color: #343a40; /* Dark Grey */
            --bg-body-color: #e9ecef; /* Light Grey Background */
            --bg-container-color: #ffffff; /* White Container */
            --text-color: #343a40; /* Dark text */
            --input-bg-color: #ffffff;
            --info-bg-color: var(--primary-color);
            --info-text-color: #ffffff;
        }

        /* --- Dark Mode Variables (Toggled by JS) --- */
        .dark-mode {
            --bg-body-color: #212529; /* Dark Body */
            --bg-container-color: #343a40; /* Dark Container */
            --text-color: #f8f9fa; /* Light Text */
            --input-bg-color: #495057;
            --info-bg-color: #17a2b8; /* Keep brand color prominent */
            --info-text-color: #ffffff;
        }

        /* --- Base Styles --- */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-body-color);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s ease; /* Smooth mode transition */
            color: var(--text-color);
        }
        .login-container {
            max-width: 900px;
            width: 90%;
            margin: auto;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15); /* Softened shadow */
            overflow: hidden;
            background: var(--bg-container-color);
            transition: background-color 0.3s ease;
        }
        .login-form-area {
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-info-area {
            background-color: var(--info-bg-color); 
            color: var(--info-text-color);
            padding: 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .login-info-area img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin-top: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        .login-logo-img {
            /* Style for your school's actual logo (log.jpg) */
            width: 100px; 
            height: 100px; 
            object-fit: contain;
            /* In dark mode, you might want to adjust the logo's filter if it's too bright */
        }
        .form-control {
            background-color: var(--input-bg-color);
            color: var(--text-color);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #138496; 
            border-color: #138496;
            transform: translateY(-1px); 
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.15);
        }

        /* Dark Mode Button Styling */
        #theme-toggle {
            position: absolute;
            top: 15px;
            right: 15px;
            cursor: pointer;
            z-index: 10;
            font-size: 1.25rem;
            color: var(--secondary-color);
            transition: color 0.3s ease;
        }
        .dark-mode #theme-toggle {
            color: #f8f9fa; 
        }

        /* Responsive adjustments for smaller screens */
        @media (max-width: 768px) {
            .login-container {
                box-shadow: none; 
                border-radius: 0;
                width: 100%;
            }
            .login-info-area {
                display: none; 
            }
        }
    </style>
</head>
<body>
    
    <i id="theme-toggle" class="fas fa-moon" aria-label="Toggle dark mode"></i>

    <div class="login-container">
        <div class="row no-gutters">
            
            <div class="col-md-6 login-form-area">
                <div class="text-center mb-4">
                    <img src="<?php echo htmlspecialchars($logo_img_path); ?>" alt="<?php echo htmlspecialchars($org_name); ?> Logo" class="login-logo-img mb-3">
                    
                    <h3 class="font-weight-bold mb-1 text-info"><?php echo htmlspecialchars($org_name); ?></h3>
                    
                    <h2 class="h5 text-secondary">Asset Management System Login</h2>
                    
                    <p class="text-muted">Securely manage school inventory.</p>
                </div>
                
                <?php 
                if(!empty($login_err)){
                    echo '<div class="alert alert-danger">' . $login_err . '</div>';
                }      
                ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                               value="<?php echo htmlspecialchars($username); ?>" 
                               placeholder="Enter your unique ID or username" 
                               autocomplete="username" required>
                        <span class="invalid-feedback"><?php echo $username_err; ?></span>
                    </div>    
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                               placeholder="Enter your password" 
                               autocomplete="current-password" required>
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    </div>
                    
                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Log In
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <a href="main1.php" class="text-muted big"><<< Back to Main Page</a>
                    </div>
                    
                </form>
            </div>

            <div class="col-md-6 login-info-area">
                <h3 class="mb-3">Comprehensive Asset Oversight</h3>
                <p class="lead mb-4">
                    Track stock levels, conditions, and locations across all departments with instant, accurate data.
                </p>
                <img src="https://placehold.co/400x250/138496/ffffff?text=Inventory+Control" alt="Inventory Management Graphic">
            </div>

        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggleButton = document.getElementById('theme-toggle');
            const body = document.body;
            
            // 1. Check for stored preference or system preference
            const preferredMode = localStorage.getItem('theme') || 
                                 (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            if (preferredMode === 'dark') {
                body.classList.add('dark-mode');
                toggleButton.classList.remove('fa-moon');
                toggleButton.classList.add('fa-sun');
            }

            // 2. Add event listener for toggling
            toggleButton.addEventListener('click', () => {
                const isDarkMode = body.classList.toggle('dark-mode');
                
                // Update icon
                if (isDarkMode) {
                    toggleButton.classList.remove('fa-moon');
                    toggleButton.classList.add('fa-sun');
                    localStorage.setItem('theme', 'dark'); // Save preference
                } else {
                    toggleButton.classList.remove('fa-sun');
                    toggleButton.classList.add('fa-moon');
                    localStorage.setItem('theme', 'light'); // Save preference
                }
            });
        });
    </script>
</body>
</html>