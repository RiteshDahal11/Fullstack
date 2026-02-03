<?php
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (
    strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    !preg_match('/[\W_]/', $password)
    ) {
    $error = "Password must be at least 8 characters and include one uppercase letter, one lowercase letter, one number, and one special character.";
    }
    else {
        // Check if username or email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Username or email already exists";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashed_password, $email);
            
            if ($stmt->execute()) {
                $success = "Registration successful! You can now <a href='login.php'>login</a>.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Product Inventory</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .register-container {
            width: 100%;
            max-width: 450px;
        }
        
        .register-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        .register-header {
            background: linear-gradient(135deg, #4fd1c5 0%, #38b2ac 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        
        .register-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
        }
        
        .register-header p {
            margin-top: 10px;
            opacity: 0.9;
            font-size: 0.95rem;
        }
        
        .register-body {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .alert-error {
            background-color: #fff5f5;
            border: 2px solid #fc8181;
            color: #c53030;
        }
        
        .alert-success {
            background-color: #f0fff4;
            border: 2px solid #9ae6b4;
            color: #2f855a;
        }
        
        .alert-success a {
            color: #2b6cb0;
            text-decoration: none;
            font-weight: 600;
        }
        
        .alert-success a:hover {
            text-decoration: underline;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #4fd1c5;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(79, 209, 197, 0.15);
        }
        
        .password-requirements {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #4a5568;
        }
        
        .password-requirements ul {
            margin: 10px 0 0 20px;
        }
        
        .password-requirements li {
            margin-bottom: 5px;
        }
        
        .password-requirements .valid {
            color: #38a169;
        }
        
        .password-requirements .invalid {
            color: #e53e3e;
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 16px;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            margin-top: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4fd1c5 0%, #38b2ac 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(79, 209, 197, 0.4);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
            color: #666;
            font-size: 0.95rem;
        }
        
        .login-link a {
            color: #4fd1c5;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            color: #38b2ac;
            text-decoration: underline;
        }
        
        /* Responsive Design */
        @media (max-width: 480px) {
            .register-container {
                padding: 10px;
            }
            
            .register-body {
                padding: 20px;
            }
            
            .register-header {
                padding: 25px 15px;
            }
            
            .register-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1>Create New Account</h1>
                <p>Join our Product Inventory System</p>
            </div>
            
            <div class="register-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (empty($success)): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Username:</label>
                            <input type="text" name="username" class="form-control" required
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Email:</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Password:</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                            
                            <div class="password-requirements">
                                <strong>Password Requirements:</strong>
                                <ul>
                                    <li class="<?php echo (isset($password) && strlen($password) >= 8) ? 'valid' : 'invalid'; ?>">
                                        At least 8 characters
                                    </li>
                                    <li class="<?php echo (isset($password) && preg_match('/[A-Z]/', $password)) ? 'valid' : 'invalid'; ?>">
                                        One uppercase letter
                                    </li>
                                    <li class="<?php echo (isset($password) && preg_match('/[a-z]/', $password)) ? 'valid' : 'invalid'; ?>">
                                        One lowercase letter
                                    </li>
                                    <li class="<?php echo (isset($password) && preg_match('/[0-9]/', $password)) ? 'valid' : 'invalid'; ?>">
                                        One number
                                    </li>
                                    <li class="<?php echo (isset($password) && preg_match('/[\W_]/', $password)) ? 'valid' : 'invalid'; ?>">
                                        One special character
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm Password:</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="8">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Create Account</button>
                    </form>
                    
                    <div class="login-link">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Password validation feedback
        document.querySelector('input[name="password"]').addEventListener('input', function(e) {
            const password = e.target.value;
            const requirements = document.querySelectorAll('.password-requirements li');
            
            requirements[0].className = password.length >= 8 ? 'valid' : 'invalid';
            requirements[1].className = /[A-Z]/.test(password) ? 'valid' : 'invalid';
            requirements[2].className = /[a-z]/.test(password) ? 'valid' : 'invalid';
            requirements[3].className = /[0-9]/.test(password) ? 'valid' : 'invalid';
            requirements[4].className = /[\W_]/.test(password) ? 'valid' : 'invalid';
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>