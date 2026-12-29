<?php

require_once "includes/auth.php";
require_once "config/db.php";

$user_id = $_SESSION["user_id"];
$request_id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

$stmt = $conn->prepare("
    SELECT *
    FROM rescue_requests
    WHERE request_id = ?
    AND user_id = ?
");

$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Request not found.");
}

$request = $result->fetch_assoc();

// This user's own report number: 1, 2, 3...
$stmt = $conn->prepare("
    SELECT COUNT(*) AS number
    FROM rescue_requests
    WHERE user_id = ? AND request_id <= ?
");
$stmt->bind_param("ii", $user_id, $request_id);
$stmt->execute();
$number = (int) $stmt->get_result()->fetch_assoc()["number"];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Request Details | Stray Paw</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .details-card {
            background: #ffffff;
            border: 1px solid #e9e2de;
            border-radius: 14px;
            padding: 28px;
        }
        .details-card p { margin: 0 0 12px; }
        .details-card h3 { margin: 24px 0 10px; }
        .details-card img,
        .details-card video { width: 100%; max-width: 500px; border-radius: 10px; }
        .back-link { display: inline-block; margin-top: 18px; color: #0b6b4f; font-weight: 600; }
    </style>

</head>

<body>

<?php include "includes/header.php"; ?>

<main class="container page-section">

    <h1>
        Rescue Request #RQ-<?= $number ?>
    </h1>

    <br>

    <div class="details-card">

        <p><strong>Animal:</strong> <?= htmlspecialchars($request["animal_type"] ?? "N/A") ?></p>
        <p><strong>Condition:</strong> <?= htmlspecialchars($request["condition_type"] ?? "N/A") ?></p>
        <p><strong>Location:</strong> <?= htmlspecialchars($request["location"] ?? "N/A") ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($request["status"] ?? "Pending") ?></p>
        <p><strong>Emergency:</strong> <?= htmlspecialchars($request["emergency"] ?? "N/A") ?></p>

        <h3>Description</h3>

        <p><?= nl2br(htmlspecialchars($request["description"] ?? "No description.")) ?></p>

        <?php if (!empty($request["photo"])): ?>

            <h3>Photo</h3>

            <img
                src="/stray_paw/uploads/reports/<?= rawurlencode(basename($request["photo"])) ?>"
                alt="Request Photo">

        <?php endif; ?>

        <?php if (!empty($request["video"])): ?>

            <h3>Video</h3>

            <video controls>
                <source src="/stray_paw/uploads/reports/<?= rawurlencode(basename($request["video"])) ?>">
                Your browser does not support the video tag.
            </video>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back-link">&larr; Back to Dashboard</a>

</main>

<?php include "includes/footer.php"; ?>

</body>

</html>