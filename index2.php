<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Redirect if required session variables are not set
if (!isset($_SESSION['user-type']) || !isset($_SESSION['first-name']) || !isset($_SESSION['capturedImage'])) {
    header("Location: index.php");
    exit();
}

$email_exists_error = ''; // Variable to hold the error message if email exists

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    include("database.php"); // Database connection script
    include('smtp/PHPMailerAutoload.php'); // PHPMailer library

    // --- Email Sending Function (smtp_mailer) ---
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

        if(!$mail->Send()){
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
            return "Email sending failed: " . $mail->ErrorInfo;
        }else{
            return "Email sent successfully to: " . $to;
        }
    }
    // ---------------------------------------------


    // Sanitize and retrieve POST and SESSION data
    $user_type = htmlspecialchars($_SESSION['user-type'], ENT_QUOTES, 'UTF-8');
    $full_name = htmlspecialchars($_SESSION['first-name'], ENT_QUOTES, 'UTF-8');
    $captured_image = $_SESSION['capturedImage']; // Base64 string
    $classification = htmlspecialchars($_POST['classification'], ENT_QUOTES, 'UTF-8');
    $address = htmlspecialchars($_POST['address'], ENT_QUOTES, 'UTF-8');
    $phase = htmlspecialchars($_POST['phase'], ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8');
    $phone_number = htmlspecialchars($_POST['phone-number'], ENT_QUOTES, 'UTF-8');
    $password_raw = $_POST['password']; // Get the raw password for hashing
    $password = password_hash($password_raw, PASSWORD_DEFAULT); // Hash the password


    // --- 1. Check if email already exists ---
    $check_sql = "SELECT uid FROM accounts WHERE email = ?";
    if ($check_stmt = $conn->prepare($check_sql)) {
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            // Email already exists!
            $email_exists_error = "An account with this email address already exists. Please use a different email or log in.";
            $check_stmt->close();
            // Important: Do NOT proceed with the rest of the POST logic.
            // The form will be displayed again with the error message.
        } else {
            // Email is unique, proceed with insertion
            $check_stmt->close();

            // --- 2. Generate OTP and setup email body ---
            $otp = rand(100000, 999999);
            $email_subject = "AFPOVAI Account Verification OTP";
            $email_body = "Your 6-Digit OTP Code for AFPOVAI account verification is: <strong>" . $otp . "</strong><br><br>Please enter this code on the verification page.";

            // --- 3. Insert new account into the database ---
            $sql = "INSERT INTO accounts (type, fullname, picture, classification, address, phase, email, phonenumber, password, otp, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

            if ($stmt = $conn->prepare($sql)) {

                $stmt->bind_param("ssssssssss", $user_type, $full_name, $captured_image, $classification, $address, $phase, $email, $phone_number, $password, $otp);
                if ($stmt->execute()) {
                    $user_id = $conn->insert_id;

                    // --- 4. Send the verification email ---
                    $mail_status = smtp_mailer($email, $email_subject, $email_body);
                    error_log("Email Status: " . $mail_status);

                    // --- 5. Clean up session and redirect ---
                    session_unset();
                    session_destroy();

                    header("Location: index3.php?user_id=" . urlencode($user_id));
                    exit();
                } else {
                    error_log("Error executing statement: " . $stmt->error);
                    echo "Error: Could not create account. Please try again. " . $stmt->error;
                }
                $stmt->close();
            } else {
                error_log("Error preparing statement: " . $conn->error);
                echo "Error: A database error occurred. " . $conn->error;
            }
        }
    } else {
        error_log("Error preparing email check statement: " . $conn->error);
        echo "Error: A database error occurred during email check. " . $conn->error;
    }

    // Close database connection if it was opened
    if (isset($conn) && $conn) {
        $conn->close();
    }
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
      width: 90%;
      max-width: 1000px;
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


    .progress-container {
      display: flex;
      justify-content: space-between;
      margin-bottom: 20px;
      position: relative;
    }

    progress-container::before {
      content: '';
      position: absolute;
      top: 35%;
      left: 0;
      width: 100%;
      height: 4px;
      background-color: #ccc;
      transform: translateY(-50%);
      z-index: 0;
      border-radius: 2px;
    }

    .progress-container::after {
      content: '';
      position: absolute;
      top: 35%;
      left: 0;
      width: 50%;
      height: 4px;
      background-color: black;
      transform: translateY(-50%);
      z-index: 0;
      border-radius: 2px;
    }

    .progress-step {
      z-index: 1;
      width: 20px;
      height: 20px;
      background-color: #ccc;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      color: white;
      font-weight: bold;
      position: relative;
    }

    .progress-step.active {
      background-color: black;
    }

    .progress-step::after {
      content: attr(data-label);
      position: absolute;
      top: 40px;
      font-size: 12px;
      color: #333;
      text-align: center;
      width: 50px;
      left: 50%;
      transform: translateX(-50%);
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
    }

    form {
      display: flex;
      flex-direction: column;
    }

    label {
      margin-top: 10px;
    }

    input[type="text"],
    input[type="tel"],
    input[type="password"],
    input[type="email"] { /* Added email type */
      padding: 8px;
      margin-top: 5px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 16px;
    }

select {
  padding: 6px;
  margin-top: 5px;
  border: 1px solid #ccc;
  border-radius: 2px;
  font-size: 14px;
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
@media (max-width: 600px) {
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
            display: none;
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

        <div class="progress-container">
            <div class="progress-step active" data-label=""></div>
            <div class="progress-step active" data-label=""></div>
            <div class="progress-step" data-label=""></div>
        </div>

        <h3>CREATE ACCOUNT</h3>
        <p><strong>Step 2:</strong> Credentials</p>

        <form action="index2.php" method="POST" id="credentialsForm">
            <label for="classification">Classification</label>
            <select id="classification" name="classification" required>
                <option value="">Select</option>
                <option value="resident">Resident</option>
                <option value="non-resident">Non-Resident</option>
                <option value="employee">Security</option>
            </select>

            <div style="display: flex; align-items: center; gap: 10px; margin-top: 15px;">
                <label for="address">Address</label>
                <input type="text" id="address" name="address" required size="35">

                <label for="phase">Phase</label>
                <select id="phase" name="phase" required>
                    <option value="">Select Phase</option>
                    <option value="N/A">N/A</option>
                    <option value="I">I</option>
                    <option value="II">II</option>
                    <option value="III">III</option>
                    <option value="IV">IV</option>
                    <option value="V">V</option>
                    <option value="VI">VI</option>
                    <option value="678">678</option>
                </select>
            </div>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required> <label for="phone-number">Phone Number</label>
            <input type="tel" id="phone-number" name="phone-number">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm-password" required>

            <div class="button-group">
                <button type="button" class="previous-btn" onclick="window.history.back();">Previous</button>
                <button type="submit" class="continue-btn">Continue</button>
            </div>
        </form>

        <div class="actions">
            <a href="hp.php"><strong>Back to Home</strong></a>
        </div>
    </div>

    <div id="notificationOverlay" class="notification-overlay">
        <div id="notificationBox" class="notification-box">
            <h4 id="notificationTitle">Warning!</h4>
            <p id="notificationMessage">This is a sample message.</p>
            <button id="notificationOkBtn">OK</button>
        </div>
    </div>

    <script>
        // PHP-injected error message handling
        const phpError = "<?php echo $email_exists_error; ?>";
        if (phpError) {
             showNotification(phpError);
        }

        function showNotification(message) {
            const overlay = document.getElementById('notificationOverlay');
            const messageElement = document.getElementById('notificationMessage');

            messageElement.textContent = message;
            overlay.style.display = 'flex';
            document.getElementById('notificationBox').classList.add('show');
        }


        function hideNotification() {
            const overlay = document.getElementById('notificationOverlay');
            document.getElementById('notificationBox').classList.remove('show');

            setTimeout(() => {
                overlay.style.display = 'none';
            }, 200);
        }


        document.getElementById('notificationOkBtn').addEventListener('click', hideNotification);


        document.getElementById('credentialsForm').addEventListener('submit', function(event) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;

            // Client-side password match check
            if (password !== confirmPassword) {
                showNotification('Passwords do not match. Please try again.');
                event.preventDefault();
                return; // Stop the form submission
            }
            // Other client-side checks can go here
        });
    </script>
</body>
</html>