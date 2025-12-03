<?php
// 1. Define the password you want to hash (e.g., 'YourSecretPassword123')
$password = '1234567'; 

// 2. Generate the hash using the recommended default algorithm (Bcrypt)
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 3. Output the hash (This is the string you will insert into the 'password_hash' column in your 'users' table)
echo "The plaintext password is: " . $password . "\n";
echo "The secure hash is: " . $hashed_password . "\n";
?>