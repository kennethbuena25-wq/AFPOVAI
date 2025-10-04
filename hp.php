<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>AFPOVAI Vehicle Management System</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      padding: 0;
      background-color: #f0f4f8;
    }

    header {
      background-color: #003366;
      padding: 20px;
      color: white;
      display: flex;
      align-items: center;
    }

    header img {
      max-width: 60px;
      height: auto;
      margin-right: 20px;
    }

    header h2 {
      margin: 0;
      font-size: 1.5em;
    }

    main {
      padding: 40px 20px;
      text-align: center;
    }

    h1 {
      color: #003366;
      font-size: 3.5em;
      margin-bottom: 100px;
    }

    p {
      color: #555;
      font-size: 20px;
      margin-bottom: 150px;
      max-width: 500px;
      margin-left: auto;
      margin-right: auto;
    }

    .button-group {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-top: 40px;
      flex-wrap: wrap;
    }

    .btn {
      width: 100%;
      max-width: 300px;
      padding: 20px;
      font-size: 20px;
      border: none;
      border-radius: 15px;
      background-color: black;
      color: white;
      text-decoration: none;
      transition: background 0.3s ease;
    }

    .btn:hover {
      background-color: #0056b3;
    }

 .actions {
      margin-top: 30px;
      text-align: center;
      font-size: 18px;
    }

    footer {
      margin-top: 230px;
      text-align: center;
      font-size: 13px;
      color: #888;
      padding-bottom: 20px;
    }

    @media (min-width: 600px) {
      .button-group {
        flex-direction: row;
      }
    }
  </style>
</head>
<body>

  <header>
    <img src="al.png" alt="AFPOVAI Logo" />
    <h2>AFP Officers Village Association Inc.</h2>
  </header>

  <main>
    <h1>Welcome to the AFPOVAI Vehicle Management System!</h1>
    <p>Manage your Vehicles, sign up for vehicle stickers, and request gate passes—everything you need in one place. It’s simple, fast, and made to help you get around easier. Join today and enjoy a smooth and secure experience in our community!</p>

    <div class="button-group">
      <a href="index.php" class="btn">Create Account</a>
      <a href="login.php" class="btn">Log In</a>
    </div>

<div class="actions">
  <a href="gate_pass.php">For gate pass only, Click here.</a>
</div>


  </main>

  <footer>
    &copy; 2025 AFPOVAI. All rights reserved.
  </footer>

</body>
</html>
