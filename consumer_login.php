<?php

include 'serviceconnection.php';

session_set_cookie_params([
    'lifetime' => 3600,          // 1 hour
    'path' => '/',
    'domain' => '127.0.0.1',     // OR 'localhost' depending on your URL
    'secure' => false,           // Use false for HTTP (not HTTPS)
    'httponly' => true,
]);
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ? AND user_type = 'consumer'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = 'consumer';
        header("Location: consumer.php");
        exit;
    } else {
        $error = "Invalid email or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Login | Service Portal</title>
    <style>
       :root {
  --primary: #2563eb;       /* Professional blue */
  --primary-dark: #1d4ed8;  /* Darker blue */
  --primary-light: #3b82f6; /* Lighter blue */
  --secondary: #10b981;     /* Success green */
  --danger: #ef4444;        /* Alert red */
  --warning: #f59e0b;       /* Warning amber */
  --light: #f8fafc;         /* Light background */
  --dark: #1e293b;          /* Dark text */
  --gray: #64748b;          /* Secondary text */
  --white: #ffffff;
  --border: #e2e8f0;        /* Border color */
  --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
  --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
  --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
  --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

body {
  background-color: var(--light);
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 1rem;
  line-height: 1.5;
  color: var(--dark);
}

.login-container {
  background-color: var(--white);
  border-radius: 0.75rem;
  box-shadow: var(--shadow-lg);
  padding: 2.5rem;
  width: 100%;
  max-width: 28rem;
  position: relative;
  overflow: hidden;
  transition: var(--transition);
  border: 1px solid var(--border);
}

.login-container::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 0.375rem;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
}

h2 {
  color: var(--dark);
  text-align: center;
  margin-bottom: 2rem;
  font-weight: 600;
  font-size: 1.5rem;
  position: relative;
}

h2::after {
  content: '';
  position: absolute;
  bottom: -0.75rem;
  left: 50%;
  transform: translateX(-50%);
  width: 3rem;
  height: 0.25rem;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  border-radius: 0.125rem;
}

form {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.input-group {
  position: relative;
}

.input-group i {
  position: absolute;
  left: 1rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--gray);
  font-size: 1rem;
}

input {
  padding: 0.875rem 1rem 0.875rem 2.5rem;
  border: 1px solid var(--border);
  border-radius: 0.5rem;
  font-size: 0.9375rem;
  transition: var(--transition);
  outline: none;
  width: 100%;
  background-color: var(--white);
  color: var(--dark);
}

input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

input::placeholder {
  color: var(--gray);
  opacity: 0.7;
}

button {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  color: var(--white);
  border: none;
  padding: 0.875rem 1rem;
  border-radius: 0.5rem;
  font-size: 0.9375rem;
  font-weight: 500;
  cursor: pointer;
  transition: var(--transition);
  box-shadow: var(--shadow-sm);
  letter-spacing: 0.025em;
  margin-top: 0.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

button:hover {
  background: linear-gradient(to right, var(--primary-dark), var(--primary));
  transform: translateY(-1px);
  box-shadow: var(--shadow-md);
}

button:active {
  transform: translateY(0);
}

.error-message {
  color: var(--danger);
  text-align: center;
  margin: 1rem 0;
  padding: 0.75rem;
  background-color: rgba(239, 68, 68, 0.05);
  border-radius: 0.5rem;
  border: 1px solid rgba(239, 68, 68, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.signup-link {
  text-align: center;
  margin-top: 1.5rem;
  color: var(--gray);
  font-size: 0.875rem;
}

.signup-link a {
  color: var(--primary);
  text-decoration: none;
  font-weight: 500;
  transition: var(--transition);
}

.signup-link a:hover {
  color: var(--primary-dark);
  text-decoration: underline;
}

.forgot-password {
  text-align: right;
  margin-top: -0.5rem;
}

.forgot-password a {
  color: var(--gray);
  text-decoration: none;
  font-size: 0.8125rem;
  transition: var(--transition);
}

.forgot-password a:hover {
  color: var(--primary);
  text-decoration: underline;
}

.security-notice {
  margin-top: 1.5rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border);
  color: var(--gray);
  font-size: 0.75rem;
  text-align: center;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
}

/* Animations */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(1rem);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes shake {
  0%, 100% {
    transform: translateX(0);
  }
  20%, 60% {
    transform: translateX(-0.25rem);
  }
  40%, 80% {
    transform: translateX(0.25rem);
  }
}

.login-container {
  animation: fadeInUp 0.3s ease-out;
}

.error-message {
  animation: shake 0.3s;
}

/* Responsive adjustments */
@media (max-width: 480px) {
  .login-container {
    padding: 1.5rem;
  }
  
  h2 {
    font-size: 1.25rem;
    margin-bottom: 1.5rem;
  }
}
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Consumer Login</h2>
        
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input name="email" type="email" placeholder="Email Address" required>
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input name="password" type="password" placeholder="Password" required>
            </div>

            <div class="forgot-password">
                <a href="forgot_password.php">Forgot password?</a>
            </div>
            
            <button type="submit" class="pulse">Login</button>
        </form>
        
        <p class="signup-link">Don't have an account? <a href="consumer_signup.php">Sign up here</a></p>
    </div>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</body>
</html>