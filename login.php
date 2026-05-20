<?php
session_start();
include('includes/db_connect.php');

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
        SELECT user_id, full_name, email, password, role, status
        FROM users 
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['status'] !== 'active') {
            $error_message = "Your account is disabled. Please contact MIS.";
        } elseif (password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if (isset($_POST['remember'])) {
                setcookie("user_login", $email, time() + (86400 * 30), "/", "", false, true);
            } else {
                setcookie("user_login", "", time() - 3600, "/");
            }

            if ($user['role'] === 'student') {
                header("Location: student/dashboard.php");
                exit();
            } elseif ($user['role'] === 'nurse') {
                header("Location: nurse/dashboard.php");
                exit();
            } elseif ($user['role'] === 'doctor') {
                header("Location: doctor/dashboard.php");
                exit();
            } elseif ($user['role'] === 'mis') {
                header("Location: mis/dashboard.php");
                exit();
            } else {
                $error_message = "Invalid account role.";
            }

        } else {
            $error_message = "Invalid email or password.";
        }
    } else {
        $error_message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Asian College E-Consulta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap');

        :root {
            --primary-blue: #333dff;
            --red: #dc3545;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --bg: #f0f2f5;
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 20px;
        }

        .login-card {
            background: white;
            padding: 60px 40px;
            border-radius: 50px;
            box-shadow: var(--shadow);
            width: 92%;
            max-width: 430px;
            text-align: center;
            position: relative;
            margin: 80px auto 20px;
        }

        .logo-container {
            width: 105px;
            height: 105px;
            background: white;
            border-radius: 50%;
            margin: -115px auto 25px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.06);
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }

        .logo-container img {
            width: 80%;
            height: 80%;
            object-fit: contain;
        }

        h2 {
            font-size: 26px;
            font-weight: 700;
            margin: 0;
        }

        .text-red {
            color: #dc3545;
        }

        .text-blue {
            color: #333dff;
        }

        .subtitle {
            color: var(--text-gray);
            font-size: 14px;
            margin: 10px 0 30px;
            line-height: 1.7;
            font-weight: 500;
            letter-spacing: 0.2px;
        }

        .alert-banner {
            background: #fff5f5;
            color: #dc3545;
            border: 1px solid #fecaca;
            padding: 11px 13px;
            border-radius: 18px;
            font-size: 12px;
            margin-bottom: 18px;
            text-align: left;
        }

        .input-group {
            position: relative;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            border: 1px solid #eee;
            border-radius: 35px;
            overflow: hidden;
            background-color: #fafafa;
            transition: all 0.3s ease;
        }

        .input-group input {
            width: 100%;
            padding: 16px 45px 16px 25px;
            border: none;
            background: transparent;
            font-size: 15px;
            outline: none;
            color: var(--text-dark);
        }

        .input-group:focus-within {
            border-color: var(--primary-blue);
            background-color: white;
            box-shadow: 0 0 10px rgba(51, 61, 255, 0.1);
        }

        .toggle-password {
            position: absolute;
            right: 20px;
            cursor: pointer;
            color: #b8b8b8;
            z-index: 5;
        }

        .utility-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 12px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--text-gray);
            cursor: pointer;
        }

        .remember-me input {
            width: 17px;
            height: 17px;
        }

        .forgot-link {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 500;
        }

        .btn-login {
            width: 100%;
            height: 55px;
            background-color: var(--primary-blue);
            color: white;
            border: none;
            border-radius: 35px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-login:active {
            transform: scale(0.96);
            background-color: #222ccb;
        }

        .spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 3px solid rgba(255,255,255,0.4);
            border-top-color: white;
            border-radius: 50%;
            animation: spin .8s linear infinite;
            margin: auto;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .footer-links {
            margin-top: 28px;
        }

        .footer-links small {
            color: #aaa;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 1px;
        }

        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0px 1000px #fafafa inset;
        }
    </style>
</head>
<body>

<div class="login-card">

    <div class="logo-container">
        <img src="assets/logo.png" alt="Asian College Logo">
    </div>

    <h2>
        <span class="text-red">Asian</span>
        <span class="text-blue">College</span>
    </h2>

    <p class="subtitle">

        Campus E-Consulta & <br>
        Health Monitoring System
    </p>

    <?php if (!empty($error_message)): ?>
        <div class="alert-banner">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="loginForm">

        <div class="input-group">
            <input 
                type="email" 
                name="email" 
                placeholder="Email Address"
                value="<?= isset($_COOKIE['user_login']) ? htmlspecialchars($_COOKIE['user_login']) : '' ?>"
                required
            >
        </div>

        <div class="input-group">
            <input 
                type="password" 
                name="password" 
                id="passwordField" 
                placeholder="Password" 
                required
            >
            <i class="fas fa-eye-slash toggle-password" id="eyeIcon"></i>
        </div>

        <div class="utility-row">
            <label class="remember-me" for="remember">
                <input 
                    type="checkbox" 
                    name="remember" 
                    id="remember"
                    <?= isset($_COOKIE['user_login']) ? 'checked' : '' ?>
                >
                Remember Me
            </label>

            <a href="#" class="forgot-link">Forgot Password?</a>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
            <span id="btnText">Log in to Dashboard</span>
            <div class="spinner" id="btnSpinner"></div>
        </button>

    </form>

    <div class="footer-links">
        <small>Restricted Access Only</small>
    </div>

</div>

<script>
const passwordField = document.getElementById('passwordField');
const eyeIcon = document.getElementById('eyeIcon');

eyeIcon.addEventListener('click', () => {
    const isPassword = passwordField.getAttribute('type') === 'password';
    passwordField.setAttribute('type', isPassword ? 'text' : 'password');

    eyeIcon.classList.toggle('fa-eye');
    eyeIcon.classList.toggle('fa-eye-slash');
});

const loginForm = document.getElementById('loginForm');
const loginBtn = document.getElementById('loginBtn');
const btnText = document.getElementById('btnText');
const btnSpinner = document.getElementById('btnSpinner');

loginForm.addEventListener('submit', () => {
    btnText.style.display = 'none';
    btnSpinner.style.display = 'block';
    loginBtn.style.pointerEvents = 'none';
});
</script>

</body>
</html>