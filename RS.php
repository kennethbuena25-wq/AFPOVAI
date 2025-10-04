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

$message = ""; 
$email_found = true; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars($_POST["email"], ENT_QUOTES, 'UTF-8');

    
    $sql = "SELECT uid FROM accounts WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user_id = $user['uid'];
            $email_found = true; 

           
            $otp = rand(100000, 999999);

     
            $update_sql = "UPDATE accounts SET otp = ? WHERE uid = ?";
            if ($update_stmt = $conn->prepare($update_sql)) {
                $update_stmt->bind_param("ss", $otp, $user_id);
                if ($update_stmt->execute()) {
                  
                    $email_subject = "Password Reset OTP";
                    $email_body = "Your OTP for password reset is: <strong>" . $otp . "</strong>";
                    if (smtp_mailer($email, $email_subject, $email_body)) {
                        
                        header("Location: RS2.php?user_id=" . urlencode($user_id));
                        exit();
                    } else {
                        $message = "Failed to send email.";
                    }
                } else {
                    $message = "Failed to update OTP.";
                }
                $update_stmt->close();
            } else {
                $message = "Database error.";
            }
        } else {
            $message = "Email address not found.";
            $email_found = false; 
        }
        $stmt->close();
    } else {
        $message = "Database error.";
    }
    $conn->close();
}
?>


  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Create Account</title>
    <style>
              * {
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica Neue;
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #f9f9f9;
        }

        .form-container {
            width: 50%;
            max-width: 800px;
            margin: 0 auto; /* Center the form */
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            box-sizing: border-box;
        }

        header {
            background-color: #003366;
            padding: 10px;
            color: white;
            display: flex;
            align-items: center;
        }

        header img {
            max-width: 60px;
            height: auto;
            margin-right: 20px;

        }


        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo img {
            width: 100px;
        }

        h3 {
            text-align: center;
            font-size: 30px;
            margin-bottom: 20px;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-top: 10px;
        }

        input[type="text"],

        input[type="email"],
        input[type="password"] {
            padding: 8px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }


        .button-group {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
        }

        .continue-btn,
        .previous-btn {
            flex: 1;
            padding: 10px;
            background-color: black;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .continue-btn:hover,
        .previous-btn:hover {
            background-color: #0056b3;
        }

        .actions {
            margin-top: 20px;
            text-align: center;
        }

        .actions a {
            display: block;
            text-decoration: none;
            color: #007BFF;
            margin-top: 8px;
            font-size: 14px;
        }
        @media (max-width: 400px) {
            .form-container {
                padding: 15px;
            }
        }

        .notification-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none; /* Hidden by default */
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .notification-box {
            background: #fff;
            padding: 20px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            text-align: center;
            transform: scale(0.95);
            transition: transform 0.2s ease-in-out;
        }
        .notification-box.show {
            transform: scale(1);
        }
        .notification-box h4 {
            margin-top: 0;
            color: #d9534f;
        }
        .notification-box p {
            margin-bottom: 20px;
            font-size: 16px;
        }
        .notification-box button {
            background-color: #003366;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .notification-box button:hover {
            background-color: #002244;
        }


    </style>
  </head>
    <body>
    <div class="form-container">

      <header style="margin-bottom: 20px; ">
        <img src="al.png" alt="AFPOVAI Logo" />
        <h1 style="margin: 0; font-size: 20px; text-align: left; color: white;">AFP Officers Village Association Inc.</h1>
      </header>

      <h3>RESET PASSWORD</h3>

      <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <label for="email">Email Address:</label>
            <input type="email" id="email" name="email" required>


        <div class="button-group">
          <button type="submit" class="continue-btn" name="continue">Continue</button>
        </div>
      </form>

      <div class="actions">
        <a href="#"><strong>Have an account? Login instead.</strong></a>
        <a href="#"><strong>Back to Home</strong></a>
      </div>
    </div>

    <!-- Notification Overlay -->
    <div id="notificationOverlay" class="notification-overlay">
        <div id="notificationBox" class="notification-box">
            <h4 id="notificationTitle"></h4>
            <p id="notificationMessage"></p>
            <button id="notificationOkBtn">OK</button>
        </div>
    </div>

<script>
    function showNotification(message) {
        document.getElementById('notificationMessage').textContent = message;
        document.getElementById('notificationOverlay').style.display = 'flex';
        document.getElementById('notificationBox').classList.add('show');
    }

    function hideNotification() {
        document.getElementById('notificationBox').classList.remove('show');
        document.getElementById('notificationOverlay').style.display = 'none';
    }

    document.getElementById('notificationOkBtn').addEventListener('click', hideNotification);

        <?php if ($message && !$email_found): ?>
            showNotification("<?php echo htmlspecialchars($message, ENT_QUOTES); ?>");
        <?php endif; ?>
</script>
  </body>
</html>