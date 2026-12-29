<?php
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true]);
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

require_once "../config/db.php";

// Add the volunteer column to rescue_requests if it is missing
$check = $conn->query("SHOW COLUMNS FROM rescue_requests LIKE 'assigned_volunteer_id'");
if ($check->num_rows === 0) {
    $conn->query("ALTER TABLE rescue_requests ADD COLUMN assigned_volunteer_id INT NULL");
}

$request_id = intval($_GET['id'] ?? $_POST['request_id'] ?? 0);
$allowed_status = ["Pending", "In Progress", "Rescued", "Completed", "Rejected"];
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_request"])) {
    $status = trim($_POST["status"] ?? "");
    $volunteer_id = intval($_POST["assigned_volunteer_id"] ?? 0) ?: null;

    if ($request_id > 0 && in_array($status, $allowed_status, true)) {
        try {
            $stmt = $conn->prepare("UPDATE rescue_requests SET status = ?, assigned_volunteer_id = ? WHERE request_id = ?");
            $stmt->bind_param("sii", $status, $volunteer_id, $request_id);
            $stmt->execute();
            header("Location: request_details.php?id=" . $request_id);
            exit();
        } catch (mysqli_sql_exception $e) {
            $error = "Could not update: " . $e->getMessage();
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM rescue_requests WHERE request_id = ? LIMIT 1");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// Volunteers: works whether the ID column is called id or volunteer_id
$volunteers = [];
$result = $conn->query("SELECT * FROM volunteers WHERE status IN ('Active', 'Approved')");
while ($row = $result->fetch_assoc()) {
    $volunteers[] = [
        "id"    => $row["volunteer_id"] ?? $row["id"],
        "name"  => $row["name"] ?? "Volunteer",
        "email" => $row["email"] ?? ""
    ];
}

function e($value) {
    return htmlspecialchars((string)$value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Details - Admin</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, sans-serif; }
body { background: #f4f7f6; padding: 25px; }
.nav-bar { display: flex; justify-content: space-between; align-items: center; background: #1b4d3e; padding: 15px 25px; border-radius: 8px; margin-bottom: 25px; color: white; }
.nav-bar a { color: #cfdfda; text-decoration: none; font-weight: 600; margin-left: 15px; }
.card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,.05); max-width: 800px; margin: 0 auto; }
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #e1e8e5; padding-bottom: 10px; }
.row { display: flex; margin-bottom: 15px; color: #2c3e50; }
.row b { width: 180px; flex-shrink: 0; color: #34495e; }
.media { max-width: 100%; border-radius: 8px; border: 1px solid #ddd; }
.back-btn { background: #6c757d; color: white; text-decoration: none; padding: 6px 12px; border-radius: 4px; }
.update { margin-top: 25px; padding-top: 20px; border-top: 1px solid #e1e8e5; }
.update h3 { margin-bottom: 18px; color: #1b4d3e; }
label { display: block; font-weight: 600; margin-bottom: 7px; color: #34495e; }
select { width: 100%; padding: 11px; border: 1px solid #ccd6d2; border-radius: 6px; background: white; margin-bottom: 18px; }
.update-btn { background: #1b4d3e; color: white; border: 0; padding: 11px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
.error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
</style>
</head>
<body>

<div class="nav-bar">
    <b>🐾 Stray Paw Admin</b>
    <div>
        <a href="reports.php">Dashboard</a>
        <a href="requests.php" style="color:white; text-decoration:underline;">Requests</a>
        <a href="animals.php">Animals</a>
        <a href="../logout.php" style="color:#ff9999;">Logout</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Rescue Request Details #<?= $request_id ?></h2>
        <a href="requests.php" class="back-btn">← Back to Requests</a>
    </div>

    <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

    <?php if ($data): ?>
        <div class="row"><b>Animal Type:</b><span><?= e($data['animal_type'] ?? 'N/A') ?></span></div>
        <div class="row"><b>Condition:</b><span><?= e($data['condition_type'] ?? 'N/A') ?></span></div>
        <div class="row"><b>Location:</b><span><?= e($data['location'] ?? 'N/A') ?></span></div>
        <div class="row"><b>Emergency:</b><span><?= e($data['emergency'] ?? 'No') ?></span></div>
        <div class="row"><b>Status:</b><strong><?= e($data['status'] ?? 'Pending') ?></strong></div>
        <div class="row"><b>Description:</b><span><?= nl2br(e($data['description'] ?? 'No description provided.')) ?></span></div>

        <?php if (!empty($data['photo'])): ?>
            <div class="row"><b>Photo Evidence:</b>
                <img class="media" src="../uploads/reports/<?= e(basename($data['photo'])) ?>" alt="Photo could not be loaded">
            </div>
        <?php endif; ?>

        <?php if (!empty($data['video'])): ?>
            <div class="row"><b>Video Evidence:</b>
                <video class="media" controls src="../uploads/reports/<?= e(basename($data['video'])) ?>"></video>
            </div>
        <?php endif; ?>

        <div class="update">
            <h3>Update Rescue Request</h3>
            <form method="POST">
                <input type="hidden" name="request_id" value="<?= $request_id ?>">

                <label for="status">Request Status</label>
                <select name="status" id="status">
                    <?php foreach ($allowed_status as $s): ?>
                        <option <?= ($data['status'] ?? 'Pending') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="volunteer">Assign Volunteer</label>
                <select name="assigned_volunteer_id" id="volunteer">
                    <option value="0">-- No Volunteer Assigned --</option>
                    <?php foreach ($volunteers as $v): ?>
                        <option value="<?= e($v['id']) ?>" <?= ($data['assigned_volunteer_id'] ?? 0) == $v['id'] ? 'selected' : '' ?>>
                            <?= e($v['name']) ?><?= $v['email'] ? ' - ' . e($v['email']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="update_request" class="update-btn">Update Request</button>
            </form>
        </div>
    <?php else: ?>
        <p style="text-align:center; color:#7f8c8d; padding:20px;">Rescue request record not found.</p>
    <?php endif; ?>
</div>

</body>
</html>
