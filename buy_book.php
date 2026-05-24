<?php
session_start();
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';
require 'PHPMailer-master/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Get user details and order info
$customer_name = $_SESSION['user_name'] ?? 'Valued Customer';
$customer_email = $_SESSION['user_email'] ?? 'user@example.com';
$order_number = uniqid('ORD-');
$order_date = date('Y-m-d H:i');
$books = $_SESSION['cart'] ?? []; // Assuming cart is stored in session

// Create book list for email body
$book_list_html = "";
foreach ($books as $book) {
    $book_list_html .= "<li>" . htmlspecialchars($book['title']) . "</li>";
}

// Create the email
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'janam2833@gmail.com';
    $mail->Password = 'bzfw jrix txye nubo'; // Use App Password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Recipients
    $mail->setFrom('janam2833@gmail.com', 'Bookito');
    $mail->addAddress($customer_email, $customer_name);

    // Content
    $mail->isHTML(true);
    $mail->Subject = "📚 Order Confirmation - Bookito";

    $mail->Body = "
        <h2>Hi {$customer_name},</h2>
        <p>Thank you for choosing <strong>Bookito</strong>, where stories live and readers belong.</p>
        <p>We’re thrilled to inform you that your order has been successfully received and is now being processed. Whether buying or renting, you've just taken a beautiful step into another world. ✨</p>
        <h3>Here’s a quick summary of your order:</h3>
        <ul>
            <li><strong>Order Number:</strong> {$order_number}</li>
            <li><strong>Order Date:</strong> {$order_date}</li>
        </ul>
        <h4>Items:</h4>
        <ul>
            {$book_list_html}
        </ul>
        <p>We’ll notify you once your books are on the way!</p>
        <p>If you have any questions or need help with your order, feel free to reach out to our friendly team at <a href='mailto:support@bookito.com'>support@bookito.com</a>.</p>
        <p>Until then, happy reading —<br>The Bookito Team<br><em>Turning pages, one heart at a time.</em></p>
    ";

    $mail->send();
    echo "Order confirmation email sent!";
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
?>
