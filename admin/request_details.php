<?php
session_start();
require_once __DIR__ . "/../includes/rescue_common.php";
require_once __DIR__ . "/add_treatment.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

$id = (int) ($_GET["id"] ?? 0);
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));

// Mark as rescued, then add the treatment record
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

    $stmt = $conn->prepare("UPDATE rescue_requests SET status = 'Rescued' WHERE request_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    addRescueTreatment($conn, $id);

    header("Location: request_details.php?id=" . $id);
    exit();
}

$stmt = $conn->prepare("
    SELECT ra.*, rr.*, u.name AS reporter_name, rr.created_at AS report_date,
           ra.animal_id AS linked_animal_id
    FROM rescue_requests rr
    LEFT JOIN rescued_animals ra ON ra.request_id = rr.request_id
    LEFT JOIN users u ON u.user_id = rr.user_id
    WHERE rr.request_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

$treatments = [];
$animalId = (int) ($request["linked_animal_id"] ?? 0);
if ($animalId) {
    $stmt = $conn->prepare("SELECT * FROM treatment_history WHERE animal_id = ?
                            ORDER BY treatment_date DESC, treatment_id DESC");
    $stmt->bind_param("i", $animalId);
    $stmt->execute();
    $treatments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$type  = $request ? pick($request, ["animal_type"], "Animal") : "";
$title = $request ? pick($request, ["breed"], $type . " rescue request") : "Request not found";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Stray Paw Admin</title>
    <?php rescueStyles(); ?>
    <style>
        .records { overflow-x: auto; margin: 10px 0 20px; }
        .records table { width: 100%; border-collapse: collapse; }
        .records th, .records td { text-align: left; padding: 10px; border-bottom: 1px solid #e3e6e2; }
        .records th { background: #eef3f0; color: #1f5443; }
    </style>
</head>
<body>
<header class="hero"><div class="wrap"><h1><?= e($title) ?></h1></div></header>
<main>
    <?php if ($request):
        $photo = findMedia($request, ["photo", "photo_path"]);
        $video = findMedia($request, ["video", "video_path"]);
        // Uploads are one folder above /admin
        if ($photo !== "" && !preg_match('#^https?://#i', $photo)) $photo = "../" . $photo;
        if ($video !== "" && !preg_match('#^https?://#i', $video)) $video = "../" . $video;
        $time = strtotime((string) ($request["report_date"] ?? ""));
    ?>
        <div class="gallery">
            <?php if ($photo !== ""): ?>
                <a href="<?= e($photo) ?>" target="_blank"><img class="media" src="<?= e($photo) ?>" alt="Rescue photo"></a>
            <?php endif; ?>
            <?php if ($video !== ""): ?>
                <video class="media" src="<?= e($video) ?>" controls preload="metadata" playsinline></video>
            <?php endif; ?>
            <?php if ($photo === "" && $video === ""): ?>
                <div class="media empty">No photo or video available</div>
            <?php endif; ?>
        </div>
        <div class="panel"><div class="panel-body">
            <span class="badge"><?= e(pick($request, ["status"])) ?></span>
            <dl>
                <dt>Reporter</dt><dd><?= e(pick($request, ["reporter_name"], "Anonymous")) ?></dd>
                <dt>Animal</dt><dd><?= e($type) ?></dd>
                <dt>Colour</dt><dd><?= e(pick($request, ["color"])) ?></dd>
                <dt>Location</dt><dd><?= e(ucfirst(pick($request, ["location"]))) ?></dd>
                <dt>Condition</dt><dd><?= e(pick($request, ["condition_type"])) ?></dd>
                <dt>Emergency</dt><dd><?= e(pick($request, ["emergency"])) ?></dd>
                <dt>Animal status</dt><dd><?= e(pick($request, ["current_status"])) ?></dd>
                <dt>Reported</dt><dd><?= e($time ? date("F j, Y", $time) : "Not provided") ?></dd>
                <dt>Description</dt><dd><?= e(pick($request, ["description"])) ?></dd>
            </dl>

            <?php if (($request["status"] ?? "") !== "Rescued"): ?>
                <form method="POST" style="margin-bottom:15px;">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION["csrf"]) ?>">
                    <button type="submit" class="button">Mark as Rescued</button>
                </form>
            <?php elseif (!$animalId): ?>
                <p>No treatment record yet, because this animal isn’t registered.
                   <a href="add_animal.php?request_id=<?= $id ?>">Register the animal</a></p>
            <?php else: ?>
                <h2>Treatment history</h2>
                <div class="records">
                    <table>
                        <tr><th>Date</th><th>Diagnosis</th><th>Treatment given</th><th>Veterinarian</th><th>Remarks</th><th></th></tr>
                        <?php foreach ($treatments as $t): ?>
                            <tr>
                                <td><?= e($t["treatment_date"]) ?></td>
                                <td><?= e($t["diagnosis"]) ?></td>
                                <td><?= e($t["treatment_given"]) ?></td>
                                <td><?= e($t["veterinarian_name"]) ?></td>
                                <td><?= e($t["remarks"] ?? "") ?></td>
                                <td><a href="edit_treatment.php?id=<?= (int) $t["treatment_id"] ?>">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$treatments): ?>
                            <tr><td colspan="6">No treatment recorded yet.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
                <p><a href="treatment_history.php?animal_id=<?= $animalId ?>">Open this animal in treatment history</a></p>
            <?php endif; ?>

            <a class="button" href="dashboard.php">Back to dashboard</a>
        </div></div>
    <?php else: ?>
        <p>No rescue request was found with ID <?= $id ?>.</p>
        <a class="button" href="dashboard.php">Back to dashboard</a>
    <?php endif; ?>
</main>
</body>
</html>