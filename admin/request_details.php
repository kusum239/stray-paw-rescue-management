<?php
session_start();
require_once __DIR__ . "/../includes/rescue_common.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

$id = (int) ($_GET["id"] ?? 0);
$stmt = $conn->prepare("
    SELECT ra.*, rr.*, u.name AS reporter_name, rr.created_at AS report_date
    FROM rescue_requests rr
    LEFT JOIN rescued_animals ra ON ra.request_id = rr.request_id
    LEFT JOIN users u ON u.user_id = rr.user_id
    WHERE rr.request_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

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
            <a class="button" href="dashboard.php">Back to dashboard</a>
        </div></div>
    <?php else: ?>
        <p>No rescue request was found with ID <?= $id ?>.</p>
        <a class="button" href="dashboard.php">Back to dashboard</a>
    <?php endif; ?>
</main>
</body>
</html>