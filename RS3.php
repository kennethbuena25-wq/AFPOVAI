<?php
session_start();
include("database.php");

$message = ""; 
$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    header("Location: rs.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } else {
       
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

       
        $sql = "UPDATE accounts SET password = ?, otp = NULL WHERE uid = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ss", $hashed_password, $user_id);
            if ($stmt->execute()) {
            
                $message = "Password reset successfully!";
            } else {
                $message = "Failed to update password.";
            }
            $stmt->close();
        } else {
            $message = "Database error.";
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Password</title>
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
      margin: 0 auto;
      padding: 20px;
      border: 1px solid #ccc;
      border-radius: 8px;
      background-color: #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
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


    .previous-btn,
    .recover-btn {
     width: 100%;
      padding: 10px;
      background-color: black;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 16px;
    }

    .previous-btn:hover,
    .recover-btn:hover {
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

  @media (max-width: 300px) {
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

      <header style="margin-bottom: 20px;">
        <img src="al.png" alt="AFPOVAI Logo" />
        <h1 style="margin: 0; font-size: 20px; text-align: left; color: white;">AFP Officers Village Association Inc.</h1>
      </header>

      <h3>RESET PASSWORD</h3>

     

      <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?user_id=" . htmlspecialchars($user_id); ?>" method="POST">

        <label for="password">New Password</label>
        <input type="password" id="password" name="password" required>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <label class="show-password">
        <input type="checkbox" id="showPassword" onclick="togglePasswordVisibility()"> Show Passwords </label>

        <div class="button-group">
            <button type="button" class="previous-btn" onclick="window.history.back()">Previous</button>
            <button type="submit" class="recover-btn">Recover Account</button>
        </div>
      </form>

      <div class="actions">
        <div style="margin-top: 8px; text-align: center;">
          <a href="hp.php"><strong>Back to Home</strong></a>
        </div>
      </div>
    </div>


    <div id="notificationOverlay" class="notification-overlay">
        <div id="notificationBox" class="notification-box">
            <h4 id="notificationTitle"></h4>
            <p id="notificationMessage"></p>
            <button id="notificationOkBtn">OK</button>
        </div>
    </div>

     <script>

       function showNotification(message, redirect = null) {
        document.getElementById('notificationMessage').textContent = message;
        document.getElementById('notificationOverlay').style.display = 'flex';
        document.getElementById('notificationBox').classList.add('show');
	
        window.notificationRedirect = redirect;
    }

    function hideNotification() {
        document.getElementById('notificationBox').classList.remove('show');
        document.getElementById('notificationOverlay').style.display = 'none';

        if (window.notificationRedirect) {
            window.location.href = window.notificationRedirect;
        }
    }

    document.getElementById('notificationOkBtn').addEventListener('click', hideNotification);

    function togglePasswordVisibility() {
          var passwordInput = document.getElementById("password");
          var confirmPasswordInput = document.getElementById("confirm_password");
          var showPasswordCheckbox = document.getElementById("showPassword");

          if (passwordInput.type === "password") {
            passwordInput.type = "text";
            confirmPasswordInput.type = "text";
          } else {
            passwordInput.type = "password";
            confirmPasswordInput.type = "password";
          }
        }

	 <?php if ($message): ?>
		<?php if ($message === "Password reset successfully!"): ?>
        	showNotification("<?php echo htmlspecialchars($message, ENT_QUOTES); ?>", "hp.php");
		<?php else: ?>
			showNotification("<?php echo htmlspecialchars($message, ENT_QUOTES); ?>");
		<?php endif; ?>
    <?php endif; ?>
    
  </script>
  </body>
</html>