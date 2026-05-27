<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Only admin can manage meal plan
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: homepage.html');
    exit();
}

// Handle create/update/delete actions
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $day = strtolower(trim($_POST['day'] ?? ''));
    $meal_type = strtolower(trim($_POST['meal_type'] ?? 'lunch'));
    $menu_name = trim($_POST['menu_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $menu_date = $_POST['menu_date'] ?? null;

    if (empty($menu_name)) {
        $errors[] = 'Menu name is required.';
    }

    if (empty($errors)) {
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO menu (menu_name, description, menu_date, day, meal_type) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$menu_name, $description, $menu_date, $day, $meal_type]);
                header('Location: orderplan.php');
                exit();
            }

            if ($action === 'update' && !empty($_POST['id'])) {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare('UPDATE menu SET menu_name = ?, description = ?, menu_date = ?, day = ?, meal_type = ? WHERE id = ?');
                $stmt->execute([$menu_name, $description, $menu_date, $day, $meal_type, $id]);
                header('Location: orderplan.php');
                exit();
            }

            if ($action === 'delete' && !empty($_POST['id'])) {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare('DELETE FROM menu WHERE id = ?');
                $stmt->execute([$id]);
                header('Location: orderplan.php');
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch existing menu items for weekdays (Monday-Friday)
try {
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE day IN ('monday','tuesday','wednesday','thursday','friday') ORDER BY FIELD(day, 'monday','tuesday','wednesday','thursday','friday'), id");
    $stmt->execute();
    $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $menus = [];
}

$days = ['monday','tuesday','wednesday','thursday','friday'];
$meal_types = ['breakfast','lunch','dinner'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Order Plan - Manage Meals</title>
    <link rel="stylesheet" href="all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{ --accent:#28a745; --muted:#6b7a80; --bg:#f4f7fa; }
        *{box-sizing:border-box}
        body{ margin:0; padding:0; background: linear-gradient(180deg,#f6fbf9,#f4f7fa); font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color:#203040; }

        /* Admin sidebar/layout (kept consistent with adminpage.php) */
        header{ background: linear-gradient(90deg,#0f2b4c,var(--accent)); padding:18px 24px; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:12px; }
        header h1{ margin:0; font-size:18px; letter-spacing:0.6px; }

        #sidebar{ width:240px; position:fixed; left:0; top:0; bottom:0; padding-top:84px; background:#063b2b; color:#eaf6ee; box-shadow: 2px 0 10px rgba(10,20,10,0.04); }
        #sidebar p{ padding:12px 20px; margin:0; font-weight:700; color:#dff6e8; }
        #sidebar a{ display:block; padding:12px 20px; color:var(--muted); text-decoration:none; font-weight:600; }
        #sidebar a i{ margin-right:8px; color:#9fe0b7; }
        #sidebar a:hover{ background: rgba(255,255,255,0.03); color:#fff; }

        #main_content{ margin-left:240px; padding:28px; }

        .card { background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); padding:18px; border-radius:12px; box-shadow:0 8px 30px rgba(20,40,80,0.06); margin-bottom:20px; border:1px solid #e9ecef }
        .card h2{ margin-top:0 }

        table { width:100%; border-collapse:collapse; font-size:15px; border-radius:10px; overflow:hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        thead th{ text-align:left; padding:12px 14px; color:#ffffff; background:linear-gradient(135deg,var(--accent) 0%, #1f8b4a 50%, #0f5132 100%); font-weight:700; border-bottom: 2px solid #ffffff; }
        tbody tr{ border-bottom:1px solid #eef3f6; transition: background-color 0.2s ease; }
        tbody tr:hover{ background-color: rgba(40, 167, 69, 0.03); }
        td{ padding:12px 14px; vertical-align:middle }

        .row { display:flex; gap:12px }
        .col { flex:1 }
        select, input[type=text], textarea, input[type=date] { padding:10px; width:100%; box-sizing:border-box; border-radius:8px; border:1px solid #e6eef0; font-size:0.98rem; }
        .actions { display:flex; gap:8px; flex-wrap: wrap; }
        .actions button { min-width: 110px; }
        .btn { padding:10px 14px; border:none; border-radius:8px; cursor:pointer; color:#fff; transition: transform 0.18s ease, box-shadow 0.18s ease; }
        .btn:hover { transform: translateY(-1px); box-shadow:0 12px 24px rgba(0,0,0,0.08); }
        .btn-save { background:var(--accent); }
        .btn-edit { background:#3498db; }
        .btn-delete { background:#e74c3c; }
        .note { color:#e74c3c; }
        .table-responsive { overflow-x:auto; -webkit-overflow-scrolling: touch; }
        table { min-width: 720px; }

        @media (max-width:1024px) {
            #sidebar { width: 200px; }
            #main_content { margin-left: 200px; padding: 22px; }
        }

        @media (max-width:860px) {
            header { flex-wrap: wrap; justify-content: center; gap: 12px; padding: 18px 18px; }
            header .user-info { width: 100%; text-align: center; opacity: 0.95; }
            #sidebar { position: static; width: 100%; height: auto; padding-top: 0; box-shadow: none; }
            #sidebar p { text-align: center; }
            #sidebar a { padding: 14px 18px; }
            #main_content { margin-left: 0; padding: 20px 16px 32px; }
            .row { flex-direction: column; }
            .actions { justify-content: stretch; }
            .actions button { width: 100%; }
        }

        @media (max-width:640px) {
            body { font-size: 0.96rem; }
            header { padding: 14px 14px; }
            header h1 { font-size: 1rem; }
            #sidebar a { font-size: 0.95rem; padding: 12px 16px; }
            .card { padding: 16px; }
            .btn { width: 100%; justify-content: center; }
            .actions { gap: 10px; }
            table { min-width: auto; }
            .table-responsive { margin: 0 -16px; padding: 0 16px; }
            .note { font-size: 0.95rem; }
            select, input[type=text], textarea, input[type=date] { font-size: 1rem; }
        }
    </style>
</head>
<body>
<header>
    <h1>ADMIN — Meals Plan</h1>
    <div class="user-info">Signed in as: <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></div>
</header>

<div id="sidebar">
    <p><i class="fa-solid fa-home" style="padding: 10px 15px;font-weight:bold;"></i>DASHBOARD</p>
    <a href="adminpage.php"><i class="fa fa-tachometer-alt"></i>Overview</a>
    <a href="orderplan.php"><i class="fa fa-building" style=" color:blue;"></i>Meals plan</a>
    <a href="reportadmin.html"><i class="fa-solid fa-file-invoice" style=" color:blue;"></i>Report</a>
    <a href="admin-user.php"><i class="fa-solid fa-users" style=" color:blue;"></i>User</a>
    <a href="logout.php"><i class="fa-solid fa-right-from-bracket" style=" color:blue;"></i>Logout</a>
</div>

<div id="main_content">
    <div class="card">
        <h2>Add / Update Menu (Mon–Fri)</h2>
        <?php if ($errors): ?>
            <div class="note"><?php echo htmlspecialchars(implode("<br>", $errors)); ?></div>
        <?php endif; ?>
        <form method="POST" action="orderplan.php">
            <input type="hidden" name="action" value="create">
            <div class="row">
                <div class="col">
                    <label>Day</label>
                    <select name="day" style="border-radius:10px;">
                        <?php foreach ($days as $d): ?>
                            <option value="<?php echo $d; ?>"><?php echo ucfirst($d); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col">
                    <label>Meal Type</label>
                    <select name="meal_type">
                        <?php foreach ($meal_types as $m): ?>
                            <option value="<?php echo $m; ?>"><?php echo ucfirst($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-top:10px">
                <label>Menu name</label>
                <input type="text" name="menu_name" required>
            </div>
            <div style="margin-top:10px">
                <label>Description (optional)</label>
                <textarea name="description" rows="2"></textarea>
            </div>
            <div style="margin-top:10px">
                <label>Date (optional)</label>
                <input type="date" name="menu_date">
            </div>
            <div style="margin-top:12px">
                <button class="btn btn-save">Save Menu</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Weekly Menus (Mon–Fri)</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                    <th>Day</th>
                    <th>Meal Type</th>
                    <th>Menu</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($menus)): ?>
                    <tr><td colspan="7">No menus found.</td></tr>
                <?php else: ?>
                    <?php foreach ($menus as $m): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($m['id']); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($m['day'])); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($m['meal_type'])); ?></td>
                            <td><?php echo htmlspecialchars($m['menu_name']); ?></td>
                            <td><?php echo htmlspecialchars($m['description']); ?></td>
                            <td><?php echo htmlspecialchars($m['menu_date']); ?></td>
                            <td>
                                <form method="post" action="orderplan.php" style="display:inline-block">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($m['id']); ?>">
                                    <button class="btn btn-delete" onclick="return confirm('Delete this menu?')">Delete</button>
                                </form>
                                <button class="btn btn-edit" onclick="populateEdit(<?php echo htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8'); ?>)">Edit</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card" id="editCard" style="display:none">
        <h2>Edit Menu</h2>
        <form method="POST" action="orderplan.php">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_id">
            <div class="row">
                <div class="col">
                    <label>Day</label>
                    <select name="day" id="edit_day">
                        <?php foreach ($days as $d): ?>
                            <option value="<?php echo $d; ?>"><?php echo ucfirst($d); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col">
                    <label>Meal Type</label>
                    <select name="meal_type" id="edit_meal_type">
                        <?php foreach ($meal_types as $mtype): ?>
                            <option value="<?php echo $mtype; ?>"><?php echo ucfirst($mtype); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-top:10px">
                <label>Menu name</label>
                <input type="text" name="menu_name" id="edit_menu_name" required>
            </div>
            <div style="margin-top:10px">
                <label>Description (optional)</label>
                <textarea name="description" id="edit_description" rows="2"></textarea>
            </div>
            <div style="margin-top:10px">
                <label>Date (optional)</label>
                <input type="date" name="menu_date" id="edit_menu_date">
            </div>
            <div style="margin-top:12px">
                <button class="btn btn-save">Update Menu</button>
                <button type="button" class="btn" onclick="hideEdit()">Cancel</button>
            </div>
        </form>
    </div>

</div>

<script>
function populateEdit(data) {
    try {
        var obj = JSON.parse(data);
    } catch (e) {
        return;
    }
    document.getElementById('edit_id').value = obj.id;
    document.getElementById('edit_day').value = obj.day;
    document.getElementById('edit_meal_type').value = obj.meal_type;
    document.getElementById('edit_menu_name').value = obj.menu_name;
    document.getElementById('edit_description').value = obj.description;
    document.getElementById('edit_menu_date').value = obj.menu_date;
    document.getElementById('editCard').style.display = 'block';
    window.scrollTo(0, document.getElementById('editCard').offsetTop - 20);
}
function hideEdit(){ document.getElementById('editCard').style.display = 'none'; }
</script>
</body>
</html>
