# inventory
A web-based Inventory &amp; Asset Management System built with PHP &amp; MySQL. Includes a secure login system with password hashing, session protection, dark mode UI, and responsive Bootstrap interface for easy tracking and monitoring of institutional assets.

A modern web-based application designed to help schools, institutions, and organizations track, manage, and monitor assets efficiently.
Built with PHP, MySQL, Bootstrap, and Font Awesome, this system includes secure authentication, dynamic UI with Dark Mode, and a scalable structure prepared for future expansion.

🚀 Features
Category	Features
🔐 Security	Password hashing (password_hash), session handling, prepared SQL statements
🎨 UI/UX	Clean responsive interface, Bootstrap styling, Font Awesome icons
🌙 User Experience	Light/Dark mode toggle with saved preferences
📦 Asset Handling	Designed for asset inventory, tracking, classification & status monitoring
🔎 Usability	Login validation, error handling, user sessions
🏗 Extendable	Ready for dashboard, CRUD modules, reports, user roles
🖥 Tech Stack

PHP (PDO for database interaction & security)

MySQL database

HTML5, CSS3, JavaScript

Bootstrap 4.5 UI Framework

Font Awesome Icons

Optional: jQuery (included via CDN for UI interaction)

📸 Screenshot Preview

(Replace when ready — drop images inside /assets/screenshots/)

/assets/screenshots/login.png
/assets/screenshots/dashboard.png


Example format:

⚙ Installation & Setup
1. Clone the repository
git clone https://github.com/yourusername/Inventory-Management-System.git
cd Inventory-Management-System

2. Create Database

Open phpMyAdmin

Create a new database (example):

inventory_system


Import SQL structure (if included) or create manually:

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
);


Add an admin user (example):

<?php
echo password_hash("yourpassword", PASSWORD_DEFAULT);
?>


Copy output hash into SQL:

INSERT INTO users (username, password_hash)
VALUES ('admin', 'HASH_HERE');

3. Configure Database Connection

Locate config.php and update with your credentials:

<?php
$host = "localhost";
$db = "inventory_system";
$user = "root";
$pass = "";

$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
?>

4. Run the Application

Place project inside your web directory:

htdocs/Inventory-Management-System  (XAMPP)
www/Inventory-Management-System    (WAMP)


Then open in browser:

http://localhost/Inventory-Management-System/login.php

🛠 Development Roadmap

 Full Dashboard module

 Asset CRUD (add, update, dispose)

 QR/Barcode Tagging

 Department-based inventory mapping

 User roles (Admin / Staff / Viewer)

 Activity logs & reports

 Backup & Export CSV

🤝 Contributing

Contributions, issues, and feature requests are welcome!

To contribute:

Fork this repository

Create a new branch (feature-new or fix-bug)

Commit your changes

Create a Pull Request

📄 License

This project is licensed under MIT License - feel free to modify and use it.

⭐ Support the Project

If you find this useful:

🌟 Star this repo — it motivates development!

🙌 Credits

Developed by: Don Chima <img width="1146" height="641" alt="verify4" src="https://github.com/user-attachments/assets/610999b0-3e8d-41e3-9a1f-accd90f819c8" />
<img width="1146" height="634" alt="verify2" src="https://github.com/user-attachments/assets/36f86a4d-8295-4493-8625-0449758843e8" />
<img width="1146" height="634" alt="verify" src="https://github.com/user-attachments/assets/83303034-4876-4612-aee3-28613f0c643b" />
<img width="1153" height="660" alt="user6yu" src="https://github.com/user-attachments/assets/695c6f06-8250-4766-ba97-b1f525ab805d" />
<img width="1153" height="660" alt="user6" src="https://github.com/user-attachments/assets/778b9eb0-fb50-491b-b89b-fe51f3e28418" />
<img width="1153" height="660" alt="user" src="https://github.com/user-attachments/assets/e2a920a0-6685-4c4b-bb20-394609a9d826" />
<img width="1139" height="601" alt="login3" src="https://github.com/user-attachments/assets/9c41cffe-6f9d-48b5-834d-38ad937aa0b1" />
<img width="1139" height="601" alt="login2" src="https://github.com/user-attachments/assets/37ba6330-e71d-44ca-a64b-2414439932f1" />
<img width="1098" height="595" alt="login1" src="https://github.com/user-attachments/assets/42fbe25c-cf05-428e-895f-72b18e85432b" />
<img width="1128" height="601" alt="login" src="https://github.com/user-attachments/assets/1fb242a2-e11c-404f-8579-22385ba5c11a" />
<img width="1146" height="634" alt="list4" src="https://github.com/user-attachments/assets/8091b561-91ff-4663-b62f-227ae6b5a65e" />
<img width="1146" height="634" alt="list2" src="https://github.com/user-attachments/assets/516539ce-f990-4ee8-b269-4c3faad1a5d5" />
<img width="1146" height="634" alt="list" src="https://github.com/user-attachments/assets/24f3b766-fd4d-41ba-b557-3e51e080d41a" />
<img width="1153" height="660" alt="item4" src="https://github.com/user-attachments/assets/e48f1b7b-506d-4ae3-82bb-86954571011e" />
<img width="1153" height="660" alt="item" src="https://github.com/user-attachments/assets/b1861a05-bd09-4e04-9f8b-631f0234b159" />
<img width="1146" height="634" alt="edit3" src="https://github.com/user-attachments/assets/f80072e0-a0c3-4081-a08d-78dc0cf76cd7" />
<img width="1146" height="634" alt="edit" src="https://github.com/user-attachments/assets/1eba915b-c11f-4f31-aa2c-e957c0197fb5" />
<img width="1153" height="660" alt="dept4" src="https://github.com/user-attachments/assets/baa2e895-105f-4481-8451-77a75fb9495b" />
<img width="1153" height="660" alt="dept" src="https://github.com/user-attachments/assets/02bedcc7-9488-41c0-b8e8-9a47eb3361e4" />
<img width="1153" height="660" alt="dashboard6" src="https://github.com/user-attachments/assets/e4e04c2b-77e7-420a-869f-ab48df8e8c28" />
<img width="1146" height="601" alt="dahsbord" src="https://github.com/user-attachments/assets/daba31cb-2bd0-4f49-812d-84e557979bac" />
<img width="1153" height="660" alt="cond" src="https://github.com/user-attachments/assets/39a7cc02-8f18-45e3-a80e-4ca3b0b4b3e3" />
 / Organization
Powered by: PHP · MySQL · Bootstrap · Font Awesome<img width="1153" height="660" alt="add375" src="https://github.com/user-attachments/assets/c98f74b1-60ad-4085-98db-e4484394ec07" />
<img width="1153" height="660" alt="add37" src="https://github.com/user-attachments/assets/47e1fcae-f43e-478c-b7a2-9cc6287c001a" />
<img width="1153" height="660" alt="add3" src="https://github.com/user-attachments/assets/56b2f8d8-44f7-40bf-9b2c-80521ec8eeee" />
<img width="1153" height="660" alt="add" src="https://github.com/user-attachments/assets/d8366510-a71d-48bc-a759-264194c1b581" />
![Asset management](https://github.com/user-attachments/assets/62db16c5-f7b8-4c70-a314-7f0d1dd2d4b6)
