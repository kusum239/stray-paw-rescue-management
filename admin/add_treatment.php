<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}
require '../config/db.php';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Old columns that must not be empty would block saving, so allow them to be empty
$ours = ['animal_id', 'treatment_date', 'diagnosis', 'treatment_given', 'veterinarian_name', 'remarks'];
$columns = $conn->query("SHOW COLUMNS FROM treatment_history");
while ($c = $columns->fetch_assoc()) {
    if ($c['Key'] !== 'PRI' && $c['Null'] === 'NO' && $c['Default'] === null && !in_array($c['Field'], $ours, true)) {
        $conn->query("ALTER TABLE treatment_history MODIFY `{$c['Field']}` {$c['Type']} NULL");
    }
}

$animal_id = (int)($_GET['animal_id'] ?? $_POST['animal_id'] ?? 0);

$stmt = $conn->prepare("SELECT animal_id, animal_type FROM rescued_animals WHERE animal_id = ?");
$stmt->bind_param("i", $animal_id);
$stmt->execute();
$animal = $stmt->get_result()->fetch_assoc();

if (!$animal) {
    header("Location: treatment_history.php");
    exit();
}

if (empty($_SESSION['token'])) { $_SESSION['token'] = bin2hex(random_bytes(16)); }

$error = "";
$date      = trim($_POST['treatment_date'] ?? date('Y-m-d'));
$diagnosis = trim($_POST['diagnosis'] ?? '');
$treatment = trim($_POST['treatment_given'] ?? '');
$vet       = trim($_POST['veterinarian_name'] ?? '');
$remarks   = trim($_POST['remarks'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        $error = "Please try again.";
    } elseif ($date === '' || $diagnosis === '' || $treatment === '') {
        $error = "Please fill in the date, diagnosis and treatment.";
    } else {
        $stmt = $conn->prepare("INSERT INTO treatment_history
            (animal_id, treatment_date, diagnosis, treatment_given, veterinarian_name, remarks)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $animal_id, $date, $diagnosis, $treatment, $vet, $remarks);
        $stmt->execute();
        header("Location: treatment_history.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Add Treatment | Stray Paw Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: "Segoe UI", Arial, sans-serif; background: #f8f7f3; color: #24302b; }
  nav { background: #1f5443; padding: 22px 48px; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; align-items: center; }
  nav a { color: #fff; text-decoration: none; margin-left: 24px; }
  nav .brand { font-size: 24px; font-weight: 700; margin: 0; }
  nav .logout { color: #ff9b93; }
  main { max-width: 700px; margin: 28px auto; padding: 0 24px; }
  h1 { color: #1f5443; font-size: 28px; margin-bottom: 4px; }
  .summary { color: #66716c; margin-bottom: 20px; }
  form { background: #fff; border: 1px solid #e3e6e2; border-radius: 10px; padding: 24px; }
  label { display: block; font-weight: 600; margin-bottom: 6px; }
  input, textarea { width: 100%; padding: 11px; border: 1px solid #d5dad6; border-radius: 6px; font: inherit; margin-bottom: 18px; }
  textarea { min-height: 80px; resize: vertical; }
  .btn { display: inline-block; padding: 10px 16px; border-radius: 6px; border: 1px solid #1f5443; background: #1f5443; color: #fff; text-decoration: none; font: inherit; font-size: 14px; cursor: pointer; }
  .btn.back { background: #fff; color: #1f5443; }
  .error { background: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
</style>
</head>
<body>
<nav>
  <a class="brand" href="dashboard.php"><i class="fa-solid fa-paw"></i> Stray Paw Admin</a>
  <div>
    <a href="dashboard.php">Dashboard</a>
    <a href="requests.php">Requests</a>
    <a href="volunteers.php">Volunteers</a>
    <a class="logout" href="logout.php">Logout</a>
  </div>
</nav>

<main>
  <h1><i class="fa-solid fa-stethoscope"></i> Add Treatment</h1>
  <p class="summary"><?= e($animal['animal_type']) ?> #<?= (int)$animal['animal_id'] ?></p>

  <?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>

  <form method="POST">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <input type="hidden" name="animal_id" value="<?= $animal_id ?>">

    <label for="treatment_date">Date</label>
    <input type="date" id="treatment_date" name="treatment_date" value="<?= e($date) ?>" required>

    <label for="diagnosis">Diagnosis</label>
    <textarea id="diagnosis" name="diagnosis" required><?= e($diagnosis) ?></textarea>

    <label for="treatment_given">Treatment given</label>
    <textarea id="treatment_given" name="treatment_given" required><?= e($treatment) ?></textarea>

    <label for="veterinarian_name">Veterinarian</label>
    <input type="text" id="veterinarian_name" name="veterinarian_name" maxlength="150" value="<?= e($vet) ?>">

    <label for="remarks">Remarks</label>
    <textarea id="remarks" name="remarks"><?= e($remarks) ?></textarea>

    <button class="btn" type="submit">Save Treatment</button>
    <a class="btn back" href="treatment_history.php">Cancel</a>
  </form>
</main>
</body>
</html>