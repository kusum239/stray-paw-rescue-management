<?php
require_once __DIR__ . "/includes/rescue_common.php";

$requestId = (int) ($_GET["request_id"] ?? 0);
$animalId  = (int) ($_GET["id"] ?? 0);
$column    = $requestId ? "rr.request_id" : "ra.animal_id";
$value     = $requestId ?: $animalId;

// LEFT JOIN: a rescued request still shows if it has no animal record yet
$stmt = $conn->prepare("
    SELECT ra.*, rr.*, rr.created_at AS report_date
    FROM rescue_requests rr
    LEFT JOIN rescued_animals ra ON ra.request_id = rr.request_id
    WHERE rr.status = 'Rescued' AND $column = ?
    LIMIT 1
");
$stmt->bind_param("i", $value);
$stmt->execute();
$animal = $stmt->get_result()->fetch_assoc();

$type = $animal ? pick($animal, ["animal_type"], "Animal") : "";
$name = $animal ? pick($animal, ["breed"], "Rescued " . strtolower($type)) : "Animal not found";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($name) ?> | Stray Paw</title>
    <?php rescueStyles(); ?>
</head>
<body>
<header class="hero"><div class="wrap"><h1><?= e($name) ?></h1></div></header>
<main>
    <?php if ($animal):
        $photo = findMedia($animal, ["photo", "photo_path"]);
        $video = findMedia($animal, ["video", "video_path"]);
        $time  = strtotime((string) ($animal["report_date"] ?? ""));
    ?>
        <div class="gallery">
            <?php if ($photo !== ""): ?>
                <a href="<?= e($photo) ?>" target="_blank"><img class="media" src="<?= e($photo) ?>" alt="Photo from the rescue report"></a>
            <?php endif; ?>
            <?php if ($video !== ""): ?>
                <video class="media" src="<?= e($video) ?>" controls preload="metadata" playsinline></video>
            <?php endif; ?>
            <?php if ($photo === "" && $video === ""): ?>
                <div class="media empty">No photo or video available</div>
            <?php endif; ?>
        </div>
        <div class="panel"><div class="panel-body">
            <span class="badge"><?= e(pick($animal, ["current_status"], "Rescued")) ?></span>
            <dl>
                <dt>Animal</dt><dd><?= e($type) ?></dd>
                <dt>Colour</dt><dd><?= e(pick($animal, ["color"])) ?></dd>
                <dt>Location</dt><dd><?= e(ucfirst(pick($animal, ["location"]))) ?></dd>
                <dt>Condition</dt><dd><?= e(pick($animal, ["condition_type"])) ?></dd>
                <dt>Emergency</dt><dd><?= e(pick($animal, ["emergency"])) ?></dd>
                <dt>Reported</dt><dd><?= e($time ? date("F j, Y", $time) : "Not provided") ?></dd>
                <dt>Description</dt><dd><?= e(pick($animal, ["description"])) ?></dd>
            </dl>
            <a class="button" href="rescue.php">Back to rescued animals</a>
        </div></div>
    <?php else: ?>
        <p>No rescued request was found for this ID.</p>
        <a class="button" href="rescue.php">Back to rescued animals</a>
    <?php endif; ?>
</main>
<?php include __DIR__ . "/includes/footer.php"; ?>
</body>
</html>