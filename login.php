<?php
session_start(); 
include ("database.php");

$error = ''; 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ''); 
    $password = $_POST['password'] ?? ''; 
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
       
        $stmt = $conn->prepare("SELECT uid, password, status FROM accounts WHERE email = ?"); 
        $stmt->bind_param("s", $email); 
        $stmt->execute(); 
        $result = $stmt->get_result(); 

        if ($user = $result->fetch_assoc()) { 
            if (password_verify($password, $user['password'])) {

                $user_status = strtoupper($user['status'] ?? ''); 

               
                if ($user_status === 'ADMIN') {
                    $_SESSION['user_id'] = $user['uid']; 
                    header("Location: ad.php"); 
                    exit;
                } elseif ($user_status === 'SECURITY') {
                    $_SESSION['user_id'] = $user['uid']; 
                    header("Location: sd.php"); 
                    exit;
                } elseif ($user_status === 'USER') { 
                    $_SESSION['user_id'] = $user['uid']; 
                    header("Location: ui.php"); 
                    exit;
                } elseif ($user_status === 'PENDING_VERIFICATION') { 
                    $error = "Your account has not been activated yet. Please complete the OTP verification process.";
                } else {
                    
                    $error = "Your account is not yet activated. Please contact support if you believe this is an error.";
                }
            } else {
               
                $error = "Wrong password."; 
            }
        } else {
           
            $error = "Incorrect email or password."; 
        }
        $stmt->close(); 
    }
}

$conn->close(); 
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
      width: 50%; /* 2 out of 3 steps = 66%, adjust as needed */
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

    .login-btn,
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

     
@media (max-width: 500px) {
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


    <h3>LOG IN</h3>

    
    <form action="login.php" method="post">

      <label for="email">Email</label>
      <input type="text" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="off" />

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>

      <div style="text-align: center; margin-top: 5px;">
        <a href="RS.php" style="font-size: 14px; color: #007BFF; text-decoration: none;">Forgot Password?</a>
      </div>

      <div class="button-group">
        <button type="submit" class="login-btn">LOG IN</button>
      </div>
    </form>

    <div class="actions">
      <a href="hp.php"><strong>Back to Home</strong></a>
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
    function showNotification(error) {
        document.getElementById('notificationMessage').textContent = error;
        document.getElementById('notificationOverlay').style.display = 'flex';
        document.getElementById('notificationBox').classList.add('show');
    }

    function hideNotification() {
        document.getElementById('notificationBox').classList.remove('show');
        document.getElementById('notificationOverlay').style.display = 'none';
    }

    document.getElementById('notificationOkBtn').addEventListener('click', hideNotification);

    <?php if ($error): ?>
        showNotification("<?php echo htmlspecialchars($error, ENT_QUOTES); ?>");
    <?php endif; ?>

    </script>
</body>
</html>
