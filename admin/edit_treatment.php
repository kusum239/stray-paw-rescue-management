<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}
require '../config/db.php';   // same path as treatment_history.php

$id = (int)($_GET['id'] ?? 0);
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$error = '';

$stmt = $conn->prepare("SELECT treatment_date, diagnosis, treatment_given, veterinarian_name, remarks
                        FROM treatment_history WHERE treatment_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) { die('Treatment record not found.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { die('Session expired. Reload and try again.'); }
    foreach (array_keys($data) as $field) { $data[$field] = trim($_POST[$field] ?? ''); }

    if ($data['treatment_date'] === '') {
        $error = 'Choose a treatment date.';
    } else {
        $stmt = $conn->prepare("UPDATE treatment_history
            SET treatment_date = ?, diagnosis = ?, treatment_given = ?, veterinarian_name = ?, remarks = ?
            WHERE treatment_id = ?");
        $stmt->bind_param('sssssi', $data['treatment_date'], $data['diagnosis'],
            $data['treatment_given'], $data['veterinarian_name'], $data['remarks'], $id);
        if ($stmt->execute()) {
            header('Location: treatment_history.php');
            exit;
        }
        $error = 'Could not save: ' . $stmt->error;
    }
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Treatment | Stray Paw Admin</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: "Segoe UI", Arial, sans-serif; background: #f8f7f3; color: #24302b; padding: 24px; }
  form { max-width: 560px; margin: 20px auto; background: #fff; border: 1px solid #e3e6e2; border-radius: 10px; padding: 28px; }
  h1 { color: #1f5443; margin-top: 0; font-size: 24px; }
  label { display: block; font-weight: 600; margin-top: 14px; }
  input, textarea { width: 100%; padding: 10px; margin-top: 6px; border: 1px solid #c8cfcb; border-radius: 6px; font: inherit; }
  button { margin: 20px 12px 0 0; padding: 11px 18px; border: 0; border-radius: 6px; background: #1f5443; color: #fff; font: inherit; cursor: pointer; }
  a { color: #1f5443; }
  .error { color: #b3261e; }
</style>
</head>
<body>
<form method="post">
  <h1>Edit treatment #<?= $id ?></h1>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
  <label>Date <input type="date" name="treatment_date" value="<?= e($data['treatment_date']) ?>" required></label>
  <label>Diagnosis <textarea name="diagnosis" rows="2"><?= e($data['diagnosis']) ?></textarea></label>
  <label>Treatment given <textarea name="treatment_given" rows="2"><?= e($data['treatment_given']) ?></textarea></label>
  <label>Veterinarian <input name="veterinarian_name" value="<?= e($data['veterinarian_name']) ?>"></label>
  <label>Remarks <textarea name="remarks" rows="3"><?= e($data['remarks']) ?></textarea></label>
  <button type="submit">Save changes</button>
  <a href="treatment_history.php">Cancel</a>
</form>
</body>
</html>