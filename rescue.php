<?php
require_once __DIR__ . "/includes/rescue_common.php";

$result = $conn->query(rescuedQuery() . " ORDER BY ra.animal_id DESC");
$animals = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rescued Animals | Stray Paw</title>
    <?php rescueStyles(); ?>
</head>
<body>
<header class="hero">
    <div class="wrap">
        <h1>Rescued Animals</h1>
        <p>Meet the animals our team has brought to safety.</p>
    </div>
</header>
<main>
    <?php if (!$animals): ?>
        <p>No rescued animals available yet.</p>
    <?php endif; ?>
    <div class="grid">
        <?php foreach ($animals as $animal):
            $type  = pick($animal, ["animal_type"], "Animal");
            $name  = pick($animal, ["breed"], "Rescued " . strtolower($type));
            $photo = findMedia($animal, ["photo", "photo_path"]);
            $video = findMedia($animal, ["video", "video_path"]);
        ?>
            <article class="card">
                <?php if ($photo !== ""): ?>
                    <img class="media" src="<?= e($photo) ?>" alt="<?= e($name) ?>">
                <?php elseif ($video !== ""): ?>
                    <video class="media" src="<?= e($video) ?>" controls preload="metadata" playsinline></video>
                <?php else: ?>
                    <div class="media empty">No photo available</div>
                <?php endif; ?>
                <div class="body">
                    <h2><?= e($name) ?></h2>
                    <span class="badge"><?= e(pick($animal, ["current_status"], "Rescued")) ?></span>
                    <dl>
                        <dt>Animal</dt><dd><?= e($type) ?></dd>
                        <dt>Location</dt><dd><?= e(ucfirst(pick($animal, ["location"]))) ?></dd>
                        <dt>Condition</dt><dd><?= e(pick($animal, ["condition_type"])) ?></dd>
                    </dl>
                    <a class="button" href="rescue_details.php?id=<?= (int) $animal[ANIMAL_ID] ?>">View details</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</main>
<?php include __DIR__ . "/includes/footer.php"; ?>
</body>
</html>