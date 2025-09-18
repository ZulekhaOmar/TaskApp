<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Load database credentials securely from the .env file
$servername = $_SERVER['DB_HOST'] ?? getenv('DB_HOST');
$username   = $_SERVER['DB_USER'] ?? getenv('DB_USER');
$password   = $_SERVER['DB_PASS'] ?? getenv('DB_PASS');
$port       = (int) ($_SERVER['DB_PORT'] ?? getenv('DB_PORT'));
$dbname     = $_SERVER['DB_NAME'] ?? getenv('DB_NAME');

// ✅ Create MySQLi connection (requires mysqli extension enabled in php.ini)
$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// --- Fetch Users ---
// ⚠️ Change "created_at" to match the actual column name in your users table
$sql = "SELECT id, name, email, reg_date FROM users ORDER BY id ASC";
$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registered Users</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        ol { list-style-type: decimal; }
        li { margin-bottom: 8px; }
    </style>
</head>
<body>

    <h1>List of Registered Users</h1>

    <ol>
        <?php
        if ($result) {
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo "<li>Name: " . htmlspecialchars($row["name"]) .
                         " - Email: " . htmlspecialchars($row["email"]) .
                         " - Registered: " . $row["created_at"] . "</li>";
                }
            } else {
                echo "<li>No users found.</li>";
            }
        } else {
            echo "<li>❌ SQL Error: " . $conn->error . "</li>";
        }
        $conn->close();
        ?>
    </ol>

</body>
</html>
