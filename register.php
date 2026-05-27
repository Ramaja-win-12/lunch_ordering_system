<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');

    $role = trim($_POST['role'] ?? 'employee');
    
    // Validation
    $errors = [];
    
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }
    if (empty($department) || strlen($department) < 2) {
        $errors[] = 'Department must be provided';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }
    if (empty($phone_number) || strlen($phone_number) < 10 ){
        $errors[] = 'phone_number must be at least 10 digit';
    }
    
    if (empty($password) || strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    $allowed_roles = ['employee', 'student', 'admin'];

if (!in_array($role, $allowed_roles)) {
    $errors[] = 'Invalid role';
}

    
    if (empty($errors)) {
        try {
            // Check if username already exists
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check_stmt->execute([$username, $email]);
            
            if ($check_stmt->fetch()) {
                $errors[] = 'Username or email already exists';
            } else {
                // Insert new user
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, department, phone_number, password, role) VALUES (?, ?, ?, ?, ?, ?)");
                $insert_stmt->execute([$username, $email, $department, $phone_number, $hashed_password, $role]);
                
                $_SESSION['success'] = 'Registration successful!';
                header('Location: new_users.php');
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
    
    $_SESSION['errors'] = $errors;
    header('Location: userregister.html');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register User</title>
    <link rel="stylesheet" href="all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            width: 100%;
            max-width: 500px;
        }
        .header {
            background: linear-gradient(90deg, #0b3b2a, #0f5f3a);
            padding: 30px 20px;
            color: white;
            border-radius: 8px 8px 0 0;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
        }
        .form-wrapper {
            background: white;
            padding: 40px;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 6px 18px rgba(20, 40, 80, 0.06);
        }
        .form-group {
            margin-bottom: 24px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2b6b4a;
            font-size: 14px;
        }
        input, select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d0dce1;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: all 0.3s ease;
        }
        input:hover, select:hover {
            background-color: #f9fafb;
            border-color: #0b3b2a;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #0b5f3a;
            box-shadow: 0 0 0 3px rgba(11, 95, 58, 0.1);
        }
        .error-message {
            background: linear-gradient(180deg, #fee, #fdd);
            border: 1px solid #f5c6c6;
            color: #b91c1c;
            padding: 12px 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .error-message ul {
            margin: 0;
            padding-left: 20px;
        }
        .error-message li {
            margin: 4px 0;
        }
        .success-message {
            background: linear-gradient(180deg, #efe, #dfd);
            border: 1px solid #c8f1d6;
            color: #017a3a;
            padding: 12px 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .form-row {
            display: flex;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .form-row.full {
            grid-template-columns: 1fr;
        }
        button {
            width: 100%;
            padding: 12px 20px;
            background: linear-gradient(90deg, #2b6b4a, #1f5a3d);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        button:hover {
            background: linear-gradient(90deg, #1f5a3d, #0f4a2d);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(11, 70, 40, 0.15);
        }
        button:active {
            transform: translateY(0);
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #0b5f3a;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        .back-link:hover {
            color: #0b3b2a;
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            .header h1 {
                font-size: 22px;
            }
            .form-wrapper {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Register New User</h1>
        </div>
        <div class="form-wrapper">
            <?php if (!empty($_SESSION['errors'])): ?>
                <div class="error-message">
                    <ul>
                        <?php foreach ($_SESSION['errors'] as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="success-message">
                    ✓ <?php echo htmlspecialchars($_SESSION['success']); ?>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required placeholder="Enter username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="department">Department</label>
                        <input type="text" id="department" name="department" required placeholder="Enter department" value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required placeholder="Enter email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone_number">Phone Number</label>
                        <input type="tel" id="phone_number" name="phone_number" required placeholder="Enter phone number" value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required placeholder="Enter password (min 6 characters)">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm password">
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role">
                            <option value="employee" <?php echo ($_POST['role'] ?? 'employee') === 'employee' ? 'selected' : ''; ?>>Employee</option>
                            <option value="student" <?php echo ($_POST['role'] ?? '') === 'student' ? 'selected' : ''; ?>>Student</option>
                        </select>
                    </div>
                </div>

                <button type="submit">Register User</button>
            </form>

            <a href="admin-user.php" class="back-link">← Back to Users</a>
        </div>
    </div>
</body>
</html>

