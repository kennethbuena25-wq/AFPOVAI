<?php
session_start();
include("database.php");
include('smtp/PHPMailerAutoload.php');

function smtp_mailer($to, $subject, $msg){
    $mail = new PHPMailer();
    $mail->IsSMTP();
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = 'tls';
    $mail->Host = "smtp.gmail.com";
    $mail->Port = 587;
    $mail->IsHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Username = "kennethbuena25@gmail.com"; 
    $mail->Password = "pusn ljvu vlhr sxqc"; 
    $mail->SetFrom("kennethbuena25@gmail.com", "AFPOVAI Admin");
    $mail->Subject = $subject;
    $mail->Body = $msg;
    $mail->AddAddress($to);
    $mail->SMTPOptions=array('ssl'=>array(
        'verify_peer'=>false,
        'verify_peer_name'=>false,
        'allow_self_signed'=>false
    ));
    return $mail->Send();
}

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    header("Location: reset_password.php"); 
    exit();
}


$sql = "SELECT email FROM accounts WHERE uid = ?";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $email = $user['email'];

 
        $otp = rand(100000, 999999);


        $update_sql = "UPDATE accounts SET otp = ? WHERE uid = ?";
        if ($update_stmt = $conn->prepare($update_sql)) {
            $update_stmt->bind_param("ss", $otp, $user_id);
            if ($update_stmt->execute()) {
        
                $email_subject = "Password Reset OTP (Resend)";
                $email_body = "Your new OTP for password reset is: <strong>" . $otp . "</strong>";
                if (smtp_mailer($email, $email_subject, $email_body)) {
                 
                    header("Location: RS2.php?user_id=" . urlencode($user_id));
                    exit();
                } else {
                    $_SESSION['message'] = "Failed to resend email.";
                }
            } else {
                $_SESSION['message'] = "Failed to update OTP.";
            }
            $update_stmt->close();
        } else {
            $_SESSION['message'] = "Database error.";
        }
    } else {
        $_SESSION['message'] = "User not found.";
    }
    $stmt->close();
} else {
    $_SESSION['message'] = "Database error.";
}
$conn->close();


if(isset($_SESSION['message'])){
    header("Location: RS2.php?user_id=" . urlencode($user_id));
    exit;
}
?>