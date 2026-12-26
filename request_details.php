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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Request Details | Stray Paw</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>
<style>
    <style>
/* Request Details Page - Green Theme */

body {
    background: #faf9f7;
}

.page-section h1 {
    color: #30262d;
    margin-bottom: 20px;
}

.form-card {
    background: #ffffff;
    border: 1px solid #e9e2de;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.04);
}

.form-card p {
    color: #74686d;
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 12px;
}

.form-card strong {
    color: #30262d;
}

.form-card h3 {
    color: #0b6b4f;
    margin-bottom: 12px;
    font-size: 18px;
}

.form-card img {
    display: block;
    max-width: 400px;
    width: 100%;
    height: auto;
    border-radius: 12px;
    border: 1px solid #e9e2de;
    margin-top: 12px;
}

.form-card video {
    display: block;
    max-width: 500px;
    width: 100%;
    border-radius: 12px;
    margin-top: 12px;
}

/* Status styling */
.form-card p strong:first-child {
    color: #30262d;
}

/* Responsive design */
@media (max-width: 600px) {
    .form-card {
        padding: 20px;
    }

    .page-section h1 {
        font-size: 22px;
    }
}
</style>

<body>

<?php include "includes/header.php"; ?>

<main class="container page-section">

    <h1>
        Rescue Request #RQ-<?= htmlspecialchars($request["request_id"]) ?>
    </h1>

    <br>

    <div class="form-card">

        <p>
            <strong>Animal:</strong>
            <?= htmlspecialchars($request["animal_type"]) ?>
        </p>

        <p>
            <strong>Condition:</strong>
            <?= htmlspecialchars($request["condition_type"]) ?>
        </p>

        <p>
            <strong>Location:</strong>
            <?= htmlspecialchars($request["location"]) ?>
        </p>

        <p>
            <strong>Status:</strong>
            <?= htmlspecialchars($request["status"]) ?>
        </p>

        <p>
            <strong>Emergency:</strong>
            <?= htmlspecialchars($request["emergency"]) ?>
        </p>

        <br>

        <h3>Description</h3>

        <p>
            <?= nl2br(htmlspecialchars($request["description"])) ?>
        </p>


        <?php if (!empty($request["photo"])): ?>

            <br>

            <h3>Photo</h3>

            <img
                src="/stray_paw/uploads/reports/<?= htmlspecialchars(basename($request["photo"])) ?>"
                alt="Request Photo"
                style="max-width:400px; border-radius:10px;">

        <?php endif; ?>


        <?php if (!empty($request["video"])): ?>

            <br>

            <h3>Video</h3>

            <video
                controls
                style="max-width:500px; width:100%;">

                <source
                    src="/stray_paw/uploads/reports/<?= htmlspecialchars(basename($request["video"])) ?>">

                Your browser does not support the video tag.

            </video>

        <?php endif; ?>

    </div>

</main>

<?php include "includes/footer.php"; ?>

</body>

</html>