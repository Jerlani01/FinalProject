<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Welcome</title>
  
  <style>
    :root {
      --bg: #141417;
      --card: #1e1e22;
      --accent: #00d4ff;
      --accent-dark: #00a0c7;
      --text: #e0e0e0;
      --gray: #888;
      --border: #333;
      --input-bg: #2a2a2f;
      --input-border: #444;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .auth-container {
      background: var(--card);
      border-radius: 20px;
      padding: 48px 40px;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.6);
      border: 1px solid var(--border);
      transition: all 0.4s ease;
    }

    .logo {
      font-size: 42px;
      font-weight: bold;
      color: var(--accent);
      text-align: center;
      margin-bottom: 12px;
      letter-spacing: 3px;
    }

    .form-title {
      text-align: center;
      font-size: 28px;
      margin-bottom: 32px;
      color: white;
    }

    .input-group {
      position: relative;
      margin-bottom: 24px;
    }

    .input-group i {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray);
      font-size: 18px;
      pointer-events: none;
    }

    .input-group input {
      width: 100%;
      padding: 16px 16px 16px 48px;
      background: var(--input-bg);
      border: 1px solid var(--input-border);
      border-radius: 10px;
      color: white;
      font-size: 16px;
      transition: all 0.2s;
    }

    .input-group input:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.15);
    }

    .input-group label {
      position: absolute;
      left: 48px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray);
      font-size: 15px;
      pointer-events: none;
      transition: all 0.25s ease;
    }

    .input-group input:focus + label,
    .input-group input:not(:placeholder-shown) + label {
      top: -8px;
      left: 16px;
      font-size: 12px;
      background: var(--card);
      padding: 0 6px;
      color: var(--accent);
    }

    .btn {
      width: 100%;
      padding: 16px;
      background: var(--accent);
      color: #000;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.25s;
      margin: 20px 0 24px;
    }

    .btn:hover {
      background: var(--accent-dark);
      transform: translateY(-1px);
    }

    .or {
      text-align: center;
      color: var(--gray);
      margin: 24px 0;
      font-size: 14px;
    }

    .icons {
      display: flex;
      justify-content: center;
      gap: 24px;
      margin: 20px 0 32px;
    }

    .icons i {
      font-size: 28px;
      color: var(--gray);
      cursor: pointer;
      transition: all 0.2s;
    }

    .icons i:hover {
      color: var(--accent);
      transform: scale(1.15);
    }

    .links {
      text-align: center;
      font-size: 14px;
      color: var(--gray);
    }

    .links p {
      margin-bottom: 8px;
    }

    .links button {
      background: none;
      border: none;
      color: var(--accent);
      font-weight: 500;
      cursor: pointer;
      font-size: 15px;
    }

    .links button:hover {
      text-decoration: underline;
    }

    .recover {
      text-align: right;
      margin: 12px 0 24px;
      font-size: 14px;
    }

    .recover a {
      color: var(--accent);
      text-decoration: none;
    }

    .recover a:hover {
      text-decoration: underline;
    }

    .container {
      opacity: 0;
      transform: translateY(20px);
      transition: all 0.4s ease;
      pointer-events: none;
    }

    .container.active {
      opacity: 1;
      transform: translateY(0);
      pointer-events: auto;
    }

    @media (max-width: 480px) {
      .auth-container {
        padding: 36px 24px;
      }
    }
  </style>
</head>
<body>

  <div class="auth-container container" id="signup">
    <div class="logo">XUEN</div>
    <h1 class="form-title">Create Account</h1>

    <form method="post" action="register.php">
      <div class="input-group">
        <i class="fas fa-user"></i>
        <input type="text" name="fName" id="fName" placeholder=" " required>
        <label for="fName">First Name</label>
      </div>

      <div class="input-group">
        <i class="fas fa-user"></i>
        <input type="text" name="lName" id="lName" placeholder=" " required>
        <label for="lName">Last Name</label>
      </div>

      <div class="input-group">
        <i class="fas fa-envelope"></i>
        <input type="email" name="email" id="email-signup" placeholder=" " required>
        <label for="email-signup">Email</label>
      </div>

      <div class="input-group">
        <i class="fas fa-lock"></i>
        <input type="password" name="password" id="password-signup" placeholder=" " required>
        <label for="password-signup">Password</label>
      </div>

      <input type="submit" class="btn" value="Sign Up" name="signUp">
    </form>

    <p class="or">──────────── or ────────────</p>

    <div class="icons">
      <i class="fab fa-google"></i>
      <i class="fab fa-facebook"></i>
    </div>

    <div class="links">
      <p>Already have an account?</p>
      <button id="signInButton">Sign In</button>
    </div>
  </div>

  <div class="auth-container container active" id="signIn">
    <div class="logo">XUEN</div>
    <h1 class="form-title">Welcome Back</h1>

    <form method="post" action="register.php">
      <div class="input-group">
        <i class="fas fa-envelope"></i>
        <input type="email" name="email" id="email-login" placeholder=" " required>
        <label for="email-login">Email</label>
      </div>

      <div class="input-group">
        <i class="fas fa-lock"></i>
        <input type="password" name="password" id="password-login" placeholder=" " required>
        <label for="password-login">Password</label>
      </div>

      <p class="recover">
        <a href="#">Forgot Password?</a>
      </p>

      <input type="submit" class="btn" value="Sign In" name="signIn">
    </form>

    <p class="or">──────────── or ────────────</p>

    <div class="icons">
      <i class="fab fa-google"></i>
      <i class="fab fa-facebook"></i>
    </div>

    <div class="links">
      <p>Don't have an account yet?</p>
      <button id="signUpButton">Sign Up</button>
    </div>
  </div>

  <script>
    const signInContainer = document.getElementById('signIn');
    const signUpContainer = document.getElementById('signup');
    const signInBtn = document.getElementById('signInButton');
    const signUpBtn = document.getElementById('signUpButton');

    signUpBtn.addEventListener('click', () => {
      signInContainer.classList.remove('active');
      signUpContainer.classList.add('active');
    });

    signInBtn.addEventListener('click', () => {
      signUpContainer.classList.remove('active');
      signInContainer.classList.add('active');
    });
  </script>

</body>
</html>