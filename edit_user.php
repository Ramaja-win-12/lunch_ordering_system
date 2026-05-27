<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: homepage.html');
    exit();
}

// determine id from GET or POST
$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
if ($id <= 0) {
    $_SESSION['message'] = 'Invalid user id';
    header('Location: admin-user.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $role = trim($_POST['role'] ?? 'employee');
    $is_blocked = isset($_POST['is_blocked']) ? 1 : 0;

    if ($username === '' || $email === '') {
        $_SESSION['message'] = 'Username and email are required';
        header('Location: edit_user.php?id=' . urlencode($id));
        exit();
    }

    try {
        $u = $pdo->prepare('UPDATE users SET username = ?, email = ?, department = ?, phone_number = ?, role = ?, is_blocked = ? WHERE id = ?');
        $u->execute([$username, $email, $department, $phone_number, $role, $is_blocked, $id]);
        $_SESSION['message'] = 'User updated';
        header('Location: admin-user.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['message'] = 'Database error: ' . $e->getMessage();
        header('Location: edit_user.php?id=' . urlencode($id));
        exit();
    }
}

// Fetch user for form
try {
    $stmt = $pdo->prepare('SELECT id, username, email, department, phone_number, role, is_blocked, created_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        $_SESSION['message'] = 'User not found';
        header('Location: admin-user.php');
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['message'] = 'Database error: ' . $e->getMessage();
    header('Location: admin-user.php');
    exit();
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Edit User</title>
  <link rel="stylesheet" href="all.min.css">
  <style>
    body { background: linear-gradient(135deg,#f4fbff,#f7f9fc); font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color:#223; }
    .container { max-width:900px; margin:30px auto; padding:20px; }
    .card { background: #fff; border-radius:12px; box-shadow: 0 6px 20px rgba(34,50,80,0.08); overflow: hidden; display: flex; }
    .card .left { width: 320px; padding:28px; background: linear-gradient(180deg,#2ecc71, #28a745); color:#fff; display:flex; flex-direction:column; align-items:center; gap:12px; }
    .avatar { width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:48px; }
    .meta { text-align:center; }
    .meta h3{ margin:6px 0 0; font-size:20px; }
    .meta small{ opacity:0.9; }
    .card .right { flex:1; padding:36px 40px; }
    form.grid { 
      display:grid;
    grid-template-columns: 1fr 1fr;
    column-gap:30px;
    row-gap:24px;
     }
    label{ display:block; font-weight:600; font-size:13px; color:#334; margin-bottom:8px; }
    input[type=text],input[type=tel], input[type=email], select {
      width:100%;
    padding:12px 14px;
    border:1px solid #e6eef4;
    border-radius:8px;
    background:#fbfeff;
    transition:all 0.3s ease;
    box-sizing:border-box;
      }
    .input-group { position: relative; }
    .input-group .input-icon { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#6b7a80; pointer-events:none; font-size:0.95rem; }
  
     .input-group{
    width:100%;
}

.input-group input{
    width:100%;
    padding-left:40px;
    box-sizing:border-box;
}
    input[type=text]:hover, input[type=tel]:hover,input[type=email]:hover, select:hover { background:#f0f7f4; border-color:#28a745; }
    input[type=text]:focus,input[type=tel]:focus, input[type=email]:focus, select:focus { outline:none; border-color:#28a745; box-shadow:0 0 0 3px rgba(40,199,71,0.1); }
    input[type=checkbox] { margin-right:10px; cursor:pointer; width:auto; padding:0; border:1px solid #d0d0d0; }
    label input[type=checkbox] { margin-top:0; }
    label.full { display:flex; align-items:center; margin-bottom:0; padding:12px 0; }
    .full { grid-column: 1 / -1; }
    .actions { margin-top:28px; display:flex; gap:12px; }
    .btn { display:inline-flex; align-items:center; gap:8px; padding:11px 16px; border-radius:8px; text-decoration:none; cursor:pointer; border:none; font-size:14px; font-weight:600; transition:all 0.3s ease; }
    .btn.primary{ background:#28a745; color:white; }
    .btn.primary:hover{ background:#239436; transform:translateY(-2px); box-shadow:0 4px 12px rgba(40,199,71,0.2); }
    .btn.ghost{ background:transparent; color:#334; border:1px solid #d7e6dd; }
    .btn.ghost:hover{ background:#f0f7f4; border-color:#28a745; }
    .btn.danger{ background:#e74c3c; color:white; }
    .btn.danger:hover{ background:#d43c2e; transform:translateY(-2px); box-shadow:0 4px 12px rgba(231,76,60,0.2); }
    .note { font-size:13px; color:#556; margin-top:6px; }
    @media (max-width:800px){ .card{ flex-direction:column } form.grid{ grid-template-columns:1fr } .left{ width:100% } }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <div class="left">
        <div class="avatar"><?php echo strtoupper(substr($user['username'],0,1)); ?></div>
        <div class="meta">
          <h3><?php echo htmlspecialchars($user['username']); ?></h3>
          <small>Joined: <?php echo htmlspecialchars($user['created_at']); ?></small>
        </div>
        <div class="note">Edit user details and control account state from here.</div>
      </div>
      <div class="right">
        <form method="post" action="edit_user.php"?id=<?php echo urlencode($user['id']); ?>class="grid" >
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($user['id']); ?>">
          <label>Username
            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>">
          </label>
          <label>Email
            <div class="input-group">
              <span class="input-icon"><i class="fa fa-envelope"></i></span>
              <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>
          </label>
          <label>Department
            <input type="text" name="department" value="<?php echo htmlspecialchars($user['department']); ?>">
          </label>
          <label>Phone Number
            <div class="input-group">
              <span class="input-icon"><i class="fa fa-phone"></i></span>
              <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>">
            </div>
          </label>
          <label>Role
            <select name="role">
              <option value="employee" <?php echo ($user['role']==='employee')? 'selected' : ''; ?>>Employee</option>
              <option value="student" <?php echo ($user['role']==='student')? 'selected' : ''; ?>>Student</option>
              <option value="admin" <?php echo ($user['role']==='admin')? 'selected' : ''; ?>>Admin</option>
            </select>
          </label>
          <label class="full"><input type="checkbox" name="is_blocked" value="1" <?php echo !empty($user['is_blocked'])? 'checked' : ''; ?>> Block user</label>
          <div class="full actions">
            <button type="submit" class="btn primary"><i class="fa fa-floppy-disk"></i> Save changes</button>
            <a href="admin-user.php" class="btn ghost"><i class="fa fa-arrow-left"></i> Back</a>
            <a href="delete_user.php?id=<?php echo urlencode($user['id']); ?>" class="btn danger" onclick="return confirm('Delete user permanently?');"><i class="fa fa-trash"></i> Delete</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>