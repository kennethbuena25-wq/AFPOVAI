   <?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


include("database.php");
include('smtp/PHPMailerAutoload.php');


function resend_otp_email($email, $otp) {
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
    $mail->Subject = "AFPOVAI Account Verification OTP";
    $mail->Body = "Your 6-Digit OTP Code for AFPOVAI account verification is: <strong>" . $otp . "</strong><br><br>Please enter this code on the verification page.";
    $mail->AddAddress($email);
    $mail->SMTPOptions=array('ssl'=>array(
        'verify_peer'=>false,
        'verify_peer_name'=>false,
        'allow_self_signed'=>false
    ));
    return $mail->Send();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? null;

    if ($user_id) {
        $user_id = htmlspecialchars($user_id, ENT_QUOTES, 'UTF-8');
        
        if ($action == 'verify_otp') {
            $otp_input = htmlspecialchars($_POST['otp'], ENT_QUOTES, 'UTF-8');
            
         
            $sql = "SELECT otp FROM accounts WHERE uid = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user_data = $result->fetch_assoc();
                    $stored_otp = $user_data['otp'];

                    if ($otp_input === $stored_otp) {
                
                        $update_sql = "UPDATE accounts SET status = 'pending for verification' WHERE uid = ?";
                        if ($update_stmt = $conn->prepare($update_sql)) {
                            $update_stmt->bind_param("s", $user_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                            
                            $_SESSION['status_message'] = "OTP verification successful! Please wait for your account to be verified by an administrator.";
                            $_SESSION['status_type'] = "success";
                        } else {
                            $_SESSION['status_message'] = "Database error. Please try again.";
                            $_SESSION['status_type'] = "error";
                        }
                    } else {
                  
                        $_SESSION['status_message'] = "The OTP you entered is incorrect. Please try again.";
                        $_SESSION['status_type'] = "error";
                    }
                } else {
                    $_SESSION['status_message'] = "Invalid user ID.";
                    $_SESSION['status_type'] = "error";
                }
                $stmt->close();
            } else {
                $_SESSION['status_message'] = "Database error. Please try again.";
                $_SESSION['status_type'] = "error";
            }
        } elseif ($action == 'resend_otp') {
          
            $sql = "SELECT email FROM accounts WHERE uid = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user_data = $result->fetch_assoc();
                    $email = $user_data['email'];

        
                    $new_otp = rand(100000, 999999);
                    $update_sql = "UPDATE accounts SET otp = ? WHERE uid = ?";
                    if ($update_stmt = $conn->prepare($update_sql)) {
                        $update_stmt->bind_param("ss", $new_otp, $user_id);
                        $update_stmt->execute();
                        $update_stmt->close();

                    
                        if (resend_otp_email($email, $new_otp)) {
                            $_SESSION['status_message'] = "A new OTP has been sent to your email.";
                            $_SESSION['status_type'] = "success";
                        } else {
                            $_SESSION['status_message'] = "Failed to resend OTP. Please try again.";
                            $_SESSION['status_type'] = "error";
                        }
                    } else {
                        $_SESSION['status_message'] = "Database error. Please try again.";
                        $_SESSION['status_type'] = "error";
                    }
                } else {
                    $_SESSION['status_message'] = "Invalid user ID.";
                    $_SESSION['status_type'] = "error";
                }
                $stmt->close();
            } else {
                $_SESSION['status_message'] = "Database error. Please try again.";
                $_SESSION['status_type'] = "error";
            }
        }
        
   
        header("Location: index3.php?user_id=" . urlencode($user_id));
        exit();
    } else {
   
        header("Location: index.php");
        exit();
    }
}
$conn->close();
?>
