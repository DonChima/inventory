<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Management System | Unique Heights School</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Define a consistent color scheme */
        :root {
            --primary-color: #17a2b8; /* Teal/Cyan */
            --secondary-color: #6c757d; /* Grey */
            --dark-color: #343a40;
            --light-color: #f8f9fa;
        }

        /* --- Global Styles --- */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-color);
        }
        .text-primary-brand {
            color: var(--primary-color) !important;
        }
        .bg-primary-brand {
            background-color: var(--primary-color) !important;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .btn-primary:hover {
            background-color: #138496;
            border-color: #138496;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
        }
        
        /* --- Hero Section --- */
        #hero {
            background: linear-gradient(135deg, var(--primary-color), #20c997);
            padding: 80px 0;
            color: white;
        }
        #hero .display-4 {
            font-weight: 700;
        }
        .hero-img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        /* --- Features Section --- */
        #features {
            padding: 60px 0;
            background-color: var(--light-color);
        }
        .feature-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        /* --- Footer --- */
        footer {
            padding: 20px 0;
            background-color: var(--dark-color);
            color: var(--light-color);
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary-brand sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-university"></i> Unique Heights AMS
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm ml-lg-3" href="login.php">
                            <i class="fas fa-sign-in-alt"></i> Staff Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <header id="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <h1 class="display-4">Inventory control system</h1>
                    <p class="lead mt-3 mb-4">
                        This definitive Inventory System for Unique Heights Junior & Senior High School. Track, organize, and report on all school assets with precision.
                    </p>
                    <a href="login.php" class="btn btn-lg btn-warning mr-2">
                        <i class="fas fa-arrow-circle-right"></i> Get Started Now
                    </a>
                    <a href="#features" class="btn btn-lg btn-outline-light">
                        Explore Features
                    </a>
                </div>
                <div class="col-lg-6 text-center">
                    <img src="logo.png" alt="System Dashboard Screenshot" class="hero-img">
                    



                </div>
            </div>
        </div>
    </header>

    ---
    
    <section id="features">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="font-weight-bold">Features </h2>
                <p class="lead text-secondary">Simple, accurate, and built specifically for a school environment.</p>
            </div>

            <div class="row text-center">
                
                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-boxes feature-icon"></i>
                        <h4 class="font-weight-bold">Real-Time Stock Control</h4>
                        <p class="text-muted">Instantly view current quantities, locations (classroom, lab, storage), and status of all items.</p>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-qrcode feature-icon"></i>
                        <h4 class="font-weight-bold">Easy Auditing & Tracking</h4>
                        <p class="text-muted">Utilize **QR codes** or item IDs for quick check-in/check-out processes and annual auditing.</p>
                    </div>
                </div>

                <div class="col-md-4 mb-4">
                    <div class="p-3">
                        <i class="fas fa-chart-line feature-icon"></i>
                        <h4 class="font-weight-bold">Insightful Reporting</h4>
                        <p class="text-muted">Generate comprehensive reports on usage, depreciation, and future replenishment needs for budgeting.</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    ---

    <section id="contact" class="bg-primary-brand text-white text-center py-5">
        <div class="container">
            <h2>Click on the Access Login to start</h2>
            <p class="lead mb-4">
                Access the system now to ensure resources are available when and where they are needed most.
            </p>
            <a href="login.php" class="btn btn-lg btn-warning">
                <i class="fas fa-lock"></i> Access Login
            </a>
        </div>
    </section>

    <footer>
        <div class="container text-center small">
            &copy; 2025 Unique Heights Junior & Senior High School | Asset Management System.
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>