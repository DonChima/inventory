<?php
// user_management.php

// Start session management
session_start();

// Check if the user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Line 12 (Corrected Super Admin Check)
// Assuming only User ID 1 (Super Admin) should access this page
if (($_SESSION["user_id"] ?? 0) != 1) { 
    // Redirect non-admin users or show access denied message
    // ...
    header("location: index.php");
    exit;
}

require_once "config.php";

// CORRECTION 1: Changed $_SESSION["id"] to $_SESSION["user_id"]
// Use null coalescing for safety just in case
$is_admin = (($_SESSION["user_id"] ?? 0) == 1); 

$message = $message_type = "";
$username = $password = $confirm_password = "";
$username_err = $password_err = $confirm_password_err = "";

// --- 1. Handle New User Registration (Add User) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_user'])) {
    
    // Validate username
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter a username.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', trim($_POST["username"]))) {
        $username_err = "Username can only contain letters, numbers, and underscores.";
    } else {
        // Prepare a select statement
        // NOTE: Assuming your users table uses 'id' for the primary key (user_id)
        $sql = "SELECT user_id FROM users WHERE username = :username"; 
        
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username = trim($_POST["username"]);
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() == 1) {
                    $username_err = "This username is already taken.";
                } else {
                    $username = trim($_POST["username"]);
                }
            } else {
                $message = "Database error: Could not check username availability.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    }

    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "Password must have at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validate confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm the password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Password did not match.";
        }
    }
    
    // Check input errors before inserting into database
    if (empty($username_err) && empty($password_err) && empty($confirm_password_err)) {
        
        // Prepare an insert statement
        // NOTE: Assuming your users table uses 'password_hash' for the hash
        $sql = "INSERT INTO users (username, password_hash) VALUES (:username, :password_hash)";
          
        if ($stmt = $pdo->prepare($sql)) {
            // Bind parameters
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $stmt->bindParam(":password_hash", $param_password_hash, PDO::PARAM_STR);
            
            // Hash the password
            $param_password_hash = password_hash($password, PASSWORD_DEFAULT); // Creates a password hash
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                $message = "User '{$username}' was added successfully!";
                $message_type = "success";
                // Clear inputs on success
                $username = $password = $confirm_password = "";
            } else {
                $message = "Database Error: Something went wrong. Please try again later.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    } else {
         $message = "Form validation failed. Check errors below.";
         $message_type = "warning";
    }
}

// --- 2. Handle User Deletion ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_user_id']) && $is_admin) {
    
    $delete_id = filter_var(trim($_POST["delete_user_id"]), FILTER_SANITIZE_NUMBER_INT);
    
    // Safety check: Prevent deleting the super admin (ID 1) and the currently logged-in user
    if ($delete_id == 1) {
        $message = "Security Policy: The primary administrator account (ID 1) cannot be deleted.";
        $message_type = "danger";
    // CORRECTION 2: Changed $_SESSION["id"] to $_SESSION["user_id"]
    } elseif ($delete_id == $_SESSION["user_id"]) {
        $message = "You cannot delete your own active account from this panel.";
        $message_type = "danger";
    } else {
        // NOTE: Assuming your users table uses 'user_id' for the primary key
        $sql = "DELETE FROM users WHERE user_id = :user_id";
        
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":user_id", $delete_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    $message = "User ID {$delete_id} successfully deleted.";
                    $message_type = "success";
                } else {
                    $message = "User ID {$delete_id} not found.";
                    $message_type = "warning";
                }
            } else {
                $message = "Database error: Could not delete the user.";
                $message_type = "danger";
            }
            unset($stmt);
        }
    }
}

// --- 3. Fetch All Users ---
$users = [];
try {
    // NOTE: Assuming your users table uses 'user_id' for the primary key
    $sql_users = "SELECT user_id AS id, username, created_at FROM users ORDER BY user_id ASC";
    $stmt_users = $pdo->query($sql_users);
    $users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching users: " . $e->getMessage();
    $message_type = "danger";
}

unset($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Inventory System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { font: 16px sans-serif; background-color: #f8f9fa; }
        .main-container { padding: 20px; max-width: 1200px; margin: auto; }
        .card-header-custom { background-color: #343a40; color: white; }
        .form-control-sm { border-radius: 0.2rem; }
    </style>
</head>
<body>
    <?php // include 'nav_menu.php'; // Placeholder for sidebar/top nav ?>
    
    <div class="main-container">
        <h2 class="mb-4"><i class="fas fa-users-cog"></i> User Management Panel</h2>
        
        <?php 
        // Display Flash Messages (from POST operations)
        if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endif; ?>

        <div class="card shadow mb-5">
            <div class="card-header card-header-custom">
                <h5 class="mb-0"><i class="fas fa-user-plus"></i> Register New User Account</h5>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <input type="hidden" name="add_user" value="1">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="username">Username</label>
                            <input type="text" name="username" id="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($username); ?>" placeholder="Unique username">
                            <span class="invalid-feedback"><?php echo $username_err; ?></span>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="password">Password</label>
                            <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="" placeholder="Min 6 characters">
                            <span class="invalid-feedback"><?php echo $password_err; ?></span>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" value="" placeholder="Re-enter password">
                            <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success mt-2"><i class="fas fa-plus-circle"></i> Create User</button>
                </form>
            </div>
        </div>
        <a href="dashboard.php"><button  class="btn btn-success mt-2"><i class="fas fa-plus-circle"></i> Back to Dashboard</button></a>
        <div class="card shadow">
            <div class="card-header card-header-custom">
                <h5 class="mb-0"><i class="fas fa-list-ul"></i> Existing System Users (Total: <?php echo count($users); ?>)</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($users)): ?>
                    <div class="alert alert-info m-3">
                        No users found in the system.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Status</th>
                                    <th>Date Created</th>
                                    <th style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                        <?php if ($user['id'] == 1): ?>
                                            <span class="badge badge-dark ml-2">Super Admin</span>
                                        <?php endif; ?>
                                        <?php if ($user['id'] == ($_SESSION['user_id'] ?? 0)): ?>
                                            <span class="badge badge-primary ml-2">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['id'] == ($_SESSION['user_id'] ?? 0)): ?>
                                            <span class="badge badge-success">Active Session</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date("Y-m-d H:i:s", strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($is_admin && $user['id'] != 1 && $user['id'] != ($_SESSION['user_id'] ?? 0)): ?>
                                            <button type="button" 
                                                class="btn btn-sm btn-outline-danger" 
                                                data-toggle="modal" 
                                                data-target="#deleteUserModal"
                                                data-user-id="<?php echo $user['id']; ?>"
                                                data-user-name="<?php echo htmlspecialchars($user['username']); ?>"
                                                title="Delete User">
                                                <i class="fas fa-user-minus"></i> Delete
                                            </button>
                                        <?php elseif ($user['id'] == 1): ?>
                                            <button class="btn btn-sm btn-outline-secondary" disabled title="Cannot delete Super Admin">Locked</button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-secondary" disabled title="Only Administrator (ID 1) can delete users">No Permission</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title text-danger" id="deleteUserModalLabel"><i class="fas fa-exclamation-triangle"></i> Confirm User Deletion</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          </div>
          <div class="modal-body">
            <p>Are you sure you want to permanently delete the user account:</p>
            <p class="h5 text-primary"><strong id="modalUserName"></strong> (ID: <span id="modalUserIdDisplay"></span>)?</p>
            <p class="text-danger mt-3">This action cannot be undone. The user will lose all access immediately.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <form id="deleteUserForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display:inline;">
                <input type="hidden" name="delete_user_id" id="modalUserIdInput">
                <button type="submit" class="btn btn-danger"><i class="fas fa-user-minus"></i> Delete User</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
    // JavaScript to populate the modal with correct data before showing it
    $('#deleteUserModal').on('show.bs.modal', function (event) {
      const button = $(event.relatedTarget); // Button that triggered the modal
      const userId = button.data('user-id');
      const userName = button.data('user-name');
      
      const modal = $(this);
      
      // Update modal text fields
      modal.find('#modalUserName').text(userName);
      modal.find('#modalUserIdDisplay').text(userId);
      modal.find('#modalUserIdInput').val(userId);
    });
    </script>
</body>
</html>