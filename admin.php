



<h2>Assign Role to Users</h2>

<?php if(isset($success)) echo "<p style='color:green;'>$success</p>"; ?>
<?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

<form method="POST">
    <label for="user_id">Select User:</label>
    <select name="user_id" required>
        <?php foreach($users as $user): ?>
            <option value="<?= $user['id'] ?>"><?= $user['username'] ?> (<?= $user['role'] ?>)</option>
        <?php endforeach; ?>
    </select>

    <label for="role">Assign Role:</label>
    <select name="role" required>
        <option value="employee">Employee</option>
        <option value="student">Student</option>
        <option value="admin">Admin</option>
    </select>

    <button type="submit">Update Role</button>
</form>
