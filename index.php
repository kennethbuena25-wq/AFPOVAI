<?php

session_start();


if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!empty($_POST['capturedImage'])) {
     
        $imageData = $_POST['capturedImage'];

   
        list($type, $imageData) = explode(';', $imageData);
        list(, $imageData) = explode(',', $imageData);

    
        $imageData = base64_decode($imageData);

        
        if ($imageData === false) {
            die('Base64 decode failed.');
        }

    
        $filename = 'uploads/profile_pictures/' . uniqid() . '.png';

   
        if (file_put_contents($filename, $imageData) === false) {
            die('File could not be saved.');
        }

       
        $_SESSION['capturedImage'] = $filename;
    } else {
     
        $_SESSION['capturedImage'] = null;
    }

   
    $_SESSION['user-type'] = $_POST['user-type'];
    $_SESSION['first-name'] = $_POST['first-name'];
    

    header("Location: index2.php");
    exit();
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
    select,
    input[type="file"] {
      padding: 8px;
      margin-top: 5px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-size: 16px;
    }

    .continue-btn {
      width: 100%;
      padding: 10px;
      background-color: black;
      color: white;
      border: none;
      margin-top: 20px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 16px;
    }

    .continue-btn:hover {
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

    #imagePreview {
      display: none;
      width: 150px;
      margin-top: 10px;
      border-radius: 8px;
      border: 1px solid #ccc;
    }

    #retakeBtn {
      display: none;
      margin-top: 10px;
      padding: 5px 10px;
      border: none;
      background-color: #888;
      color: white;
      border-radius: 4px;
      cursor: pointer;
    }

    video, canvas {
      width: 300px;
      height: 225px;
      border-radius: 8px;
      border: 1px solid #ccc;
      background: black;
      display: block;
      margin: 10px auto;
    }
    #capture-btn, #retake-btn {
      display: block;
      margin: 10px auto;
      padding: 10px 20px;
      font-size: 16px;
      cursor: pointer;
      border-radius: 5px;
      border: none;
      background-color: black;
      color: white;
    }
    #retake-btn {
      display: none;
      background-color: #888;
    }

    @media (max-width: 600px) {
      .form-container {
        padding: 15px;
      }
    }
  </style>
</head>
<body>
  <div class="form-container">
    <header style="margin-bottom: 20px;">
      <img src="al.png" alt="AFPOVAI Logo" />
      <h1 style="margin: 0; font-size: 20px;">AFP Officers Village Association Inc.</h1>
    </header>

    <div class="progress-container">
      <div class="progress-step active" data-label=""></div>
      <div class="progress-step" data-label=""></div>
      <div class="progress-step" data-label=""></div>
    </div>

    <h3>CREATE ACCOUNT</h3>
    <p><strong>Step 1:</strong> Enter your name</p>

    <form id="createAccountForm" action="index.php" method="POST" enctype="multipart/form-data">
      <label for="user-type">Type</label>
      <select id="user-type" name="user-type" required>
        <option value="">Select type</option>
        <option value="Retired">Retired</option>
        <option value="Active">Active</option>
        <option value="Civillian">Civillian</option>
        <option value="Associate">Associate</option>
        <option value="Affiliate">Affiliate</option>
      </select>

      <label for="first-name">Full Name</label>
      <input type="text" id="first-name" name="first-name" required>

      <label>Take Profile Picture</label>
      <video id="video" autoplay playsinline></video>
      <canvas id="canvas" style="display:none;"></canvas>

      <button type="button" id="capture-btn">Capture Photo</button>
      <button type="button" id="retake-btn">Retake Photo</button>

      <!-- Hidden input to store captured image as base64 -->
      <input type="hidden" id="capturedImage" name="capturedImage" />

      <button type="submit" class="continue-btn">Continue</button>
    </form>

    <div class="actions">
      <a href="login.php"><strong>Have an account? Log in.</strong></a>
      <a href="hp.php"><strong>Back to Home</strong></a>
    </div>
  </div>

  <script>
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const captureBtn = document.getElementById('capture-btn');
    const retakeBtn = document.getElementById('retake-btn');
    const capturedImageInput = document.getElementById('capturedImage');
    const form = document.getElementById('createAccountForm');

    async function startCamera() {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
        video.srcObject = stream;
      } catch (err) {
       
        document.body.insertAdjacentHTML('beforeend', `
            <div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;justify-content:center;align-items:center;">
                <div style="background:#fff;padding:20px;border-radius:8px;text-align:center;">
                    <h4>Error Accessing Camera</h4>
                    <p>${err.message}</p>
                    <button onclick="this.parentNode.parentNode.remove()">OK</button>
                </div>
            </div>
        `);
      }
    }


    captureBtn.addEventListener('click', () => {
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      const context = canvas.getContext('2d');
      context.drawImage(video, 0, 0, canvas.width, canvas.height);


      video.style.display = 'none';
      canvas.style.display = 'block';

    
      retakeBtn.style.display = 'inline-block';
      captureBtn.style.display = 'none';

      
      capturedImageInput.value = canvas.toDataURL('image/png');
    });

   
    retakeBtn.addEventListener('click', () => {
      canvas.style.display = 'none';
      video.style.display = 'block';
      captureBtn.style.display = 'inline-block';
      retakeBtn.style.display = 'none';

      capturedImageInput.value = '';
    });

    
    form.addEventListener('submit', function(e) {
      if (!capturedImageInput.value) {
        e.preventDefault();
       
        document.body.insertAdjacentHTML('beforeend', `
            <div style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;justify-content:center;align-items:center;">
                <div style="background:#fff;padding:20px;border-radius:8px;text-align:center;">
                    <h4>Missing Profile Picture</h4>
                    <p>Please capture a profile picture before continuing.</p>
                    <button onclick="this.parentNode.parentNode.remove()">OK</button>
                </div>
            </div>
        `);
      }
    });

   
    window.onload = startCamera;
  </script>
</body>
</html>