<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

$id = (int) ($_GET["id"] ?? 0);
$stmt = $conn->prepare("
    SELECT va.application_id, va.availability, va.status, va.created_at, u.name, u.email, u.phone
    FROM volunteer_application va
    LEFT JOIN users u ON va.user_id = u.user_id
    WHERE va.application_id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Details | Stray Paw Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { margin: 0; background: #f4f6f5; font-family: "Segoe UI", Arial, sans-serif; color: #30262d; }
        header { background: #0b6b4f; color: #fff; padding: 16px 40px; display: flex; align-items: center; gap: 12px; font-size: 22px; font-weight: 700; }
        header i.fa-solid { width: 42px; height: 42px; border-radius: 12px; background: #e3f1ea; color: #0b6b4f; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        main { max-width: 700px; margin: 30px auto; padding: 0 20px; }
        .panel { background: #fff; border-radius: 14px; border-top: 5px solid #0b6b4f; padding: 28px 32px; box-shadow: 0 4px 16px rgba(15,60,45,.08); }
        h1 { margin: 0 0 20px; color: #0b6b4f; }
        dl { display: grid; grid-template-columns: 140px 1fr; margin: 0; }
        dt, dd { margin: 0; padding: 12px 0; border-bottom: 1px solid #eee; }
        dt { color: #777; }
        dd { font-weight: 600; overflow-wrap: anywhere; }
        .back { display: inline-block; margin-top: 22px; padding: 10px 20px; background: #0b6b4f; color: #fff; text-decoration: none; border-radius: 8px; }
        .back:hover { background: #084d39; }
    </style>
</head>
<body>
<header><i class="fa-solid fa-paw"></i> Stray Paw Admin</header>
<main>
    <div class="panel">
        <?php if ($volunteer): ?>
            <h1><?= htmlspecialchars($volunteer["name"] ?? "Unknown") ?></h1>
            <dl>
                <?php foreach ([
                    "Email" => "email",
                    "Phone" => "phone",
                    "Availability" => "availability",
                    "Status" => "status",
                    "Date applied" => "created_at",
                ] as $label => $key): ?>
                    <dt><?= $label ?></dt>
                    <dd><?= htmlspecialchars($volunteer[$key] ?? "Not provided") ?></dd>
                <?php endforeach; ?>
            </dl>
        <?php else: ?>
            <h1>Volunteer not found</h1>
        <?php endif; ?>
        <a class="back" href="volunteers.php">Back to volunteers</a>
    </div>
</main>
</body>
</html>