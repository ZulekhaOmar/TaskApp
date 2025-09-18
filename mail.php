<?php
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// FOR DEBUGGING ONLY: Remove these lines in a live environment
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Only run the script if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // FIX: Changed _DIR_ to __DIR__
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();

    // Load database credentials securely from the .env file
    $servername = $_ENV['DB_HOST'];
    $username   = $_ENV['DB_USER'];
    $password   = $_ENV['DB_PASS'];
    $port       = $_ENV['DB_PORT'];
    $dbname     = $_ENV['DB_NAME'];

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname, $port);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Get the email and name from the user's form submission
    $userEmail = $_POST['email'];
    $userName = $_POST['name'];

    // Use the validation logic
    if (filter_var($userEmail, FILTER_VALIDATE_EMAIL)) { 
        
        try {
            // --- DATABASE INSERTION FIRST ---
            // It's better to ensure the user is created before sending an email.
            $stmt = $conn->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
            $stmt->bind_param("ss", $userName, $userEmail);

            if (!$stmt->execute()) {
                // If database insert fails, throw an exception to stop the process
                throw new Exception("Error saving user to database: " . $stmt->error);
            }
            echo "User registered successfully in the database.";
            $stmt->close();


            // --- THEN SEND EMAIL ---
            $mail = new PHPMailer(true);

            //Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['SMTP_USER'];
            $mail->Password   = $_ENV['SMTP_PASS'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            //Recipients
            $mail->setFrom('ics2.2@noreply.com', 'ICS 2.2');
            $mail->addAddress($userEmail, $userName);

            //Content
            $mail->isHTML(true);
            $mail->Subject = 'Welcome to ICS 2.2! Account Verification';
            $mail->Body    = "Hello " . htmlspecialchars($userName) . ",<br><br>" .
                             "You requested an account on ICS 2.2.<br><br>" .
                             "In order to use this account you need to <a href='#'>Click Here</a> to complete the registration process.<br><br>" .
                             "Regards,<br>Systems Admin<br>ICS 2.2";
            
            $mail->send();
            echo '<br>Verification message has been sent successfully!';
            
        } catch (Exception $e) {
            // This will catch errors from both the database and the mailer
            echo "<br>Process failed. Error: {$e->getMessage()}";
            // If PHPMailer itself throws the error, you can still get its specific info
            if (isset($mail) && !empty($mail->ErrorInfo)) {
                echo "<br>Mailer Error: {$mail->ErrorInfo}";
            }
        }
        
    } else {
        echo "Invalid email address."; 
    }
    $conn->close(); // Close the database connection
}
?>