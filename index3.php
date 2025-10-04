<?php
session_start();

$message = $_SESSION['status_message'] ?? null;
$message_type = $_SESSION['status_type'] ?? null;
unset($_SESSION['status_message']);
unset($_SESSION['status_type']);


$user_id = $_GET['user_id'] ?? null;


if (!$user_id) {
    header("Location: index.php");
    exit();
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
        .progress-container::before {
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
            width: 100%;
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
        h2 { text-align: center; }
        form { display: flex; flex-direction: column; }
        label { margin-top: 10px; }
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
        .continue-btn, .previous-btn {
            width: 100%;
            padding: 10px;
            background-color: black;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .continue-btn:hover, .previous-btn:hover {
            background-color: #0056b3;
        }
        .actions {
            margin-top: 20px;
            text-align: center;
        }
        .actions form {
            display: inline;
        }
        .actions button {
            background: none;
            border: none;
            color: #007BFF;
            text-decoration: underline;
            cursor: pointer;
            font-size: 14px;
            padding: 0;
            margin: 0;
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
        /* Custom Modal CSS */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 400px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .modal-close-btn {
            background-color: black;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 15px;
        }
        .modal-close-btn:hover {
            background-color: #0056b3;
        }
        .success-message {
            color: #28a745;
            font-weight: bold;
        }
        .error-message {
            color: #dc3545;
            font-weight: bold;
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
            <div class="progress-step active" data-label=""></div>
        </div>
        <h2>VERIFY OTP</h2>
        <p><strong>Step 3:</strong> Enter the OTP sent to your Email</p>
        <form action="process_otp.php" method="POST">
            <label for="otp">One-Time Password</label>
            <input type="text" id="otp" name="otp" maxlength="6" required placeholder="123456">
            <input type="hidden" name="action" value="verify_otp">
            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
            <div style="margin: 15px 0;">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">By clicking this, you agree to the collection and processing of your personal data in accordance with the Data Privacy Act of 2012.</label>
            </div>
            <div class="button-group">
                <button type="button" class="previous-btn" onclick="window.location.href='index2.php'">Previous</button>
                <button type="submit" class="continue-btn">Verify</button>
            </div>
        </form>
        <div class="actions">
            <form action="process_otp.php" method="POST">
                <input type="hidden" name="action" value="resend_otp">
                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                <button type="submit">Resend OTP</button>
            </form>
            <a href="hp.php">Back to Home</a>
        </div>
    </div>

    <div id="customModal" class="modal">
        <div class="modal-content">
            <h4 id="modalTitle"></h4>
            <p id="modalMessage"></p>
            <button class="modal-close-btn" id="modalCloseBtn">OK</button>
        </div>
    </div>
    <script>
        function showModal(title, message, type) {
            const modal = document.getElementById('customModal');
            document.getElementById('modalTitle').textContent = title;
            const messageElement = document.getElementById('modalMessage');
            messageElement.innerHTML = message;
            if (type === 'success') {
                messageElement.className = 'success-message';
            } else if (type === 'error') {
                messageElement.className = 'error-message';
            } else {
                messageElement.className = '';
            }
            modal.style.display = 'flex';
        }
        function hideModal() {
            document.getElementById('customModal').style.display = 'none';
        }
        document.getElementById('modalCloseBtn').addEventListener('click', hideModal);
        window.onload = function() {
            const message = `<?php echo addslashes($message); ?>`;
            const type = `<?php echo addslashes($message_type); ?>`;
            if (message) {
                const title = type === 'success' ? 'Success' : 'Error';
                showModal(title, message, type);
            }
        };
    </script>
</body>
</html>