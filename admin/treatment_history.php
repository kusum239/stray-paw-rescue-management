<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}
require '../config/db.php';
require_once __DIR__ . '/../includes/rescue_common.php';   // for findMedia()

/* ---------- Create missing tables ---------- */
$conn->query("CREATE TABLE IF NOT EXISTS rescued_animals (
    animal_id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NULL,
    animal_type VARCHAR(100) NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS treatment_history (
    treatment_id INT AUTO_INCREMENT PRIMARY KEY,
    animal_id INT NOT NULL,
    treatment_date DATE NULL,
    diagnosis TEXT NULL,
    treatment_given TEXT NULL,
    veterinarian_name VARCHAR(150) NULL,
    remarks TEXT NULL
)");

/* ---------- Add any columns the old treatment table is missing ---------- */
$needed = [
    'animal_id'         => 'INT NULL',
    'treatment_date'    => 'DATE NULL',
    'diagnosis'         => 'TEXT NULL',
    'treatment_given'   => 'TEXT NULL',
    'veterinarian_name' => 'VARCHAR(150) NULL',
    'remarks'           => 'TEXT NULL'
];
foreach ($needed as $column => $columnType) {
    $conn->query("ALTER TABLE treatment_history ADD COLUMN IF NOT EXISTS `$column` $columnType");
}

// The ID column may have a different name, so look it up
$idColumn = 'treatment_id';
$columns = $conn->query("SHOW COLUMNS FROM treatment_history");
while ($c = $columns->fetch_assoc()) {
    if ($c['Key'] === 'PRI') { $idColumn = $c['Field']; }
}

/* ---------- Add Rescued/Completed requests to the list ---------- */
$check = $conn->query("SHOW COLUMNS FROM rescue_requests LIKE 'animal_type'");
$typeColumn = $check->num_rows ? "rr.animal_type" : "'Animal'";

$conn->query("INSERT INTO rescued_animals (request_id, animal_type)
    SELECT rr.request_id, $typeColumn
    FROM rescue_requests rr
    LEFT JOIN rescued_animals a ON a.request_id = rr.request_id
    WHERE rr.status IN ('Rescued', 'Completed') AND a.animal_id IS NULL");

/* ---------- Load animals and treatments ---------- */
$only = (int)($_GET['animal_id'] ?? 0);   // 0 shows all animals
$where = $only ? "WHERE a.animal_id = $only" : "";
$sql = "SELECT rr.*, a.animal_id, a.animal_type AS type,
               t.treatment_id AS record_id, t.treatment_date, t.diagnosis,
               t.treatment_given AS treatment, t.veterinarian_name AS veterinarian, t.remarks
        FROM rescued_animals a
        LEFT JOIN treatment_history t ON t.animal_id = a.animal_id
        LEFT JOIN rescue_requests rr ON rr.request_id = a.request_id
        $where
        ORDER BY a.animal_id DESC, t.treatment_date DESC, t.treatment_id DESC";
$result = $conn->query($sql);
if (!$result) { die('Query failed: ' . htmlspecialchars($conn->error)); }

$animals = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $id = $row['animal_id'];
    if (!isset($animals[$id])) { $animals[$id] = ['info' => $row, 'records' => []]; }
    if ($row['record_id']) { $animals[$id]['records'][] = $row; $total++; }
}

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function status($v) {
    return ($v === null || $v === '' || strcasecmp($v, 'Pending') === 0)
        ? '<span class="pending">Pending</span>' : e($v);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Treatment History | Stray Paw Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: "Segoe UI", Arial, sans-serif; background: #f8f7f3; color: #24302b; }
  nav { background: #1f5443; padding: 22px 48px; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; align-items: center; }
  nav a { color: #fff; text-decoration: none; margin-left: 24px; }
  nav .brand { font-size: 24px; font-weight: 700; margin: 0; }
  nav .logout { color: #ff9b93; }
  main { max-width: 1400px; margin: 28px auto; padding: 0 24px; }
  .head { display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; align-items: center; margin-bottom: 20px; }
  h1 { color: #1f5443; font-size: 28px; }
  .summary { color: #66716c; margin-top: 4px; }
  .btn { display: inline-block; padding: 10px 16px; border-radius: 6px; background: #1f5443; color: #fff; text-decoration: none; font-size: 14px; white-space: nowrap; }
  .btn:hover { background: #173f32; }
  .btn.back { background: #fff; color: #1f5443; border: 1px solid #1f5443; }
  .btn:focus-visible { outline: 3px solid #e0a100; outline-offset: 2px; }
  .table-wrap { background: #fff; border: 1px solid #e3e6e2; border-radius: 10px; overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; font-size: 15px; }
  th { background: #eef3f0; color: #1f5443; text-align: left; padding: 14px 16px; }
  td { padding: 14px 16px; border-top: 1px solid #e9ece9; vertical-align: middle; }
  tbody tr:hover { background: #fafcfb; }
  .animal { display: flex; align-items: center; gap: 14px; min-width: 190px; }
  .animal img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
  .animal small { display: block; color: #75807a; margin-top: 3px; }
  .pending { background: #fff3d6; color: #805500; padding: 4px 10px; border-radius: 20px; font-size: 13px; }
  .muted { color: #75807a; }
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
  <div class="head">
    <div>
      <h1><i class="fa-solid fa-stethoscope"></i> Treatment History</h1>
      <p class="summary"><?= count($animals) ?> rescued animals, <?= $total ?> treatment records</p>
    </div>
    <a class="btn back" href="dashboard.php">&larr; Back</a>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Animal</th><th>Date</th><th>Diagnosis</th><th>Treatment given</th><th>Veterinarian</th><th>Remarks</th><th>Edit</th><th>Action</th></tr>
      </thead>
      <tbody>
      <?php if (!$animals): ?>
        <tr><td colspan="8" class="muted">No rescued animals yet.</td></tr>
      <?php endif; ?>

      <?php foreach ($animals as $id => $animal):
          $info = $animal['info'];
          $records = $animal['records'] ?: [null];
          foreach ($records as $i => $r): ?>
        <tr>
          <?php if ($i === 0): $span = count($records); ?>
          <td rowspan="<?= $span ?>">
            <div class="animal">
              <?php
                $photo = (string)findMedia($info, ['photo', 'photo_path']);
                if ($photo !== '' && !preg_match('#^https?://#i', $photo)) $photo = '../' . $photo;
              ?>
              <?php if ($photo): ?><a href="request_details.php?id=<?= (int)($info['request_id'] ?? 0) ?>"><img src="<?= e($photo) ?>" alt="Animal <?= e($id) ?>"></a><?php endif; ?>
              <div>
                <?php if (!empty($info['request_id'])): ?>
                  <a href="request_details.php?id=<?= (int)$info['request_id'] ?>"><strong><?= e($info['type']) ?> #<?= e($id) ?></strong></a>
                <?php else: ?>
                  <strong><?= e($info['type']) ?> #<?= e($id) ?></strong>
                <?php endif; ?>
                <small><?= e($info['location'] ?? '') ?></small>
              </div>
            </div>
          </td>
          <?php endif; ?>

          <?php if ($r): ?>
            <td><?= $r['treatment_date'] ? e(date('d M Y', strtotime($r['treatment_date']))) : '' ?></td>
            <td><?= status($r['diagnosis']) ?></td>
            <td><?= status($r['treatment']) ?></td>
            <td><?= $r['veterinarian'] && $r['veterinarian'] !== 'Not assigned' ? e($r['veterinarian']) : '<span class="muted">Not assigned</span>' ?></td>
            <td><?= e($r['remarks']) ?></td>
            <td><a class="btn back" href="edit_treatment.php?id=<?= (int)$r['record_id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a></td>
          <?php else: ?>
            <td colspan="6" class="muted">No treatment recorded yet.</td>
          <?php endif; ?>

          <?php if ($i === 0): ?>
          <td rowspan="<?= $span ?>">
            <a class="btn" href="add_treatment.php?animal_id=<?= urlencode($id) ?>"><i class="fa-solid fa-plus"></i> Add Treatment</a>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
