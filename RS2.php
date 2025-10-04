<?php
session_start();
include("database.php");

$message = ""; 
$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    header("Location: reset_password.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = htmlspecialchars($_POST["otp"], ENT_QUOTES, 'UTF-8');

   
    $sql = "SELECT uid FROM accounts WHERE uid = ? AND otp = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ss", $user_id, $otp);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            
            header("Location: rs3.php?user_id=" . urlencode($user_id));
            exit();
        } else {
            $message = "Invalid OTP.";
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
  <title>Verify OTP</title>
  <style>
        * { box-sizing: border-box; }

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
      margin: 0 auto; 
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

    h2 {
      text-align: center;
    }

    form {
      display: flex;
      flex-direction: column;
    }

    label {
      margin-top: 10px;
    }

    input[type="text"] {
      padding: 8px;
      margin-top: 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 16px;
      text-align: center;
      letter-spacing: 4px;
    }

    .button-group {
	  display: flex;
      justify-content: space-between;
      gap: 10px;
      margin-top: 20px;
    }


    .continue-btn, 
	.previous-btn {
      width: 100%;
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

 <header style="margin-bottom: 20px; ">
<img src="al.png" alt="AFPOVAI Logo" />
    <h1 style="margin: 0; font-size: 20px; text-align: left; color: white;">AFP Officers Village Association Inc.</h1>
  </header>


    <h2>RESET PASSWORD</h2>
    <p> Enter the One Time Password to confirm the email address of this account.</p>

    


        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?user_id=" . htmlspecialchars($user_id); ?>" method="POST">
            <label for="otp">OTP:</label>
            <input type="text" id="otp" name="otp" maxlength="6" required placeholder="123456">

   

      <div class="button-group">
	<button type="button" class="previous-btn" onclick="window.location.href='RS.php'">Previous</button>
	<button type="submit" class="continue-btn" >Next</button>
      </div>
    </form>


    <div class="actions">
<a href="resend_otp.php?user_id=<?php echo htmlspecialchars($user_id, ENT_QUOTES); ?>">Resend OTP</a>      <a href="hp.php">Back to Home</a>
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

     <?php if ($message): ?>
        showNotification("<?php echo htmlspecialchars($message, ENT_QUOTES); ?>");
    <?php endif; ?>
        <?php if (isset($_SESSION['message'])): ?>
        showNotification("<?php echo htmlspecialchars($_SESSION['message'], ENT_QUOTES); ?>");
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
</script>
</body>
</html>