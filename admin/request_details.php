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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
body { margin: 0; background: #f4f6f5; font-family: "Segoe UI", Arial, sans-serif; color: #333; }
.topbar { background: #1b4d3e; padding: 0 40px; min-height: 70px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; }
.brand { color: #fff; font-weight: 700; font-size: 22px; }
.topbar nav a { color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; display: inline-block; }
.topbar nav a.active { background: rgba(255,255,255,.18); text-decoration: underline; }
.wrap { max-width: 1512px; margin: 30px auto; padding: 0 20px; }
.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 30px; }
.box { background: #fff; border-radius: 10px; padding: 22px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.stat { border-top: 5px solid #1b4d3e; font-weight: 700; }
.stat h2 { margin: 12px 0 0; font-size: 32px; }
.yellow { border-top-color: #f5b800; } .green { border-top-color: #28a745; } .red { border-top-color: #dc3545; }
.filter { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; margin-bottom: 25px; }
input[type=text], select { padding: 11px 14px; border: 1px solid #ccc; border-radius: 5px; font-size: 15px; }
.filter button { background: #1b4d3e; padding: 12px 20px; }
.flash { background: #d4edda; color: #155724; padding: 14px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
.table { overflow-x: auto; }
h3 { margin: 0 0 20px; color: #1b4d3e; font-size: 24px; }
table { width: 100%; border-collapse: collapse; }
th { text-align: left; padding: 16px 12px; background: #f4f6f8; color: #1b4d3e; text-transform: uppercase; font-size: 14px; }
td { padding: 14px 12px; border-bottom: 1px solid #eef0f2; font-size: 15px; }
.badge { padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; }
.badge.active, .badge.approved { background: #d4edda; color: #155724; }
.badge.pending { background: #fff3cd; color: #7a5c00; }
.badge.inactive { background: #f8d7da; color: #721c24; }
button { border: 0; padding: 7px 12px; border-radius: 4px; color: #fff; font-weight: 600; cursor: pointer; background: #28a745; }
button.off { background: #a87b00; }
button.del { background: #dc3545; }
.badge.rescued, .badge.completed { background: #d4edda; color: #155724; }
.badge.in-progress { background: #cfe2ff; color: #084298; }
.badge.rejected { background: #f8d7da; color: #721c24; }
.view { background: #1b4d3e; color: #fff; text-decoration: none; padding: 7px 12px; border-radius: 4px; font-size: 13px; font-weight: 600; }
td form { display: inline; }
.card { background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.06); max-width: 850px; margin: 30px auto; border-top: 5px solid #1b4d3e; }
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.row { display: flex; margin-bottom: 15px; }
.row b { width: 180px; flex-shrink: 0; color: #1b4d3e; }
.media { max-width: 100%; border-radius: 8px; }
.back-btn { color: #1b4d3e; font-weight: 600; }
.update { border-top: 1px solid #eee; padding-top: 20px; }
label { display: block; font-weight: 600; margin-bottom: 7px; }
.update select { width: 100%; margin-bottom: 18px; }
.update-btn { background: #1b4d3e; padding: 12px 20px; }
.error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
</style>
</head>
<body>

<header class="topbar">
    <div class="brand"><i class="fa-solid fa-paw"></i> Stray Paw Admin</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php" class="active">Requests</a>
        <a href="animals.php">Animals</a>
        <a href="shelters.php">Shelters</a>
        <a href="volunteers.php">Volunteers</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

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