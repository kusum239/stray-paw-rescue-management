
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

$animal_id = isset($_GET['animal_id']) ? intval($_GET['animal_id']) : 0;

if ($animal_id > 0) {

    $stmt = $conn->prepare(
        "SELECT th.*, ra.animal_type, ra.breed, ra.color
         FROM treatment_history th
         LEFT JOIN rescued_animals ra
         ON th.animal_id = ra.animal_id
         WHERE th.animal_id = ?
         ORDER BY th.treatment_date DESC, th.treatment_id DESC"
    );

    $stmt->bind_param("i", $animal_id);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT th.*, ra.animal_type, ra.breed, ra.color
         FROM treatment_history th
         LEFT JOIN rescued_animals ra
         ON th.animal_id = ra.animal_id
         ORDER BY th.treatment_date DESC, th.treatment_id DESC"
    );

}

$total_treatments = $result ? $result->num_rows : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Treatment History | Stray Paw Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        .treatment-table {
            width: 100%;
            border-collapse: collapse;
        }

        .treatment-table th {
            background: #f4f6f8;
            color: #333;
            padding: 13px;
            text-align: left;
            font-size: 13px;
        }

        .treatment-table td {
            padding: 14px 13px;
            border-bottom: 1px solid #eef0f2;
            font-size: 13px;
            color: #333;
        }

        .treatment-table tr:hover {
            background: #fafafa;
        }

        .btn {
            background: #1f5343;
            color: white;
            padding: 9px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
            display: inline-block;
        }
        .brand { color: #fff; font-weight: 700; font-size: 22px; display: flex; align-items: center; gap: 12px; }


        .btn-back {
            background: #5c636a;
        }

        .empty {
            text-align: center;
            padding: 45px;
            color: #777;
        }

        .page-container {
            padding: 0 40px;
            margin-bottom: 40px;
        }

        .content-card {
            background: white;
            border-radius: 8px;
            padding: 25px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid #eef0f2;
        }
    </style>

</head>

<body>

<header class="navbar"
    style="background:#1f5343;padding:15px 40px;
    display:flex;justify-content:space-between;
    align-items:center;border-radius:10px;margin:20px;">

   <div class="brand"><i class="fa-solid fa-paw" ></i> Stray Paw Admin</div>

    <nav style="display:flex;gap:20px;">

        <a href="dashboard.php"
           style="color:white;text-decoration:none;">
            Dashboard
        </a>

        <a href="requests.php"
           style="color:white;text-decoration:none;">
            Requests
        </a>

        <a href="volunteers.php"
           style="color:white;text-decoration:none;">
            Volunteers
        </a>

        <a href="logout.php"
           style="color:#ff8a8a;text-decoration:none;">
            Logout
        </a>

    </nav>

</header>

<main class="page-container">

<div class="content-card">

    <div style="display:flex;justify-content:space-between;
    align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">

        <h2 style="margin:0;color:#1f5343;font-size:22px;">

            <i class="fa-solid fa-stethoscope"></i>

            Treatment History

        </h2>

        <div style="display:flex;gap:10px;">

            <a href="add_treatment.php<?= $animal_id ? '?animal_id=' . $animal_id : '' ?>"
               class="btn">

                <i class="fa-solid fa-plus"></i>
                Add Treatment

            </a>

            <a href="animals.php" class="btn btn-back">

                &larr; Back

            </a>

        </div>

    </div>

    <p style="color:#555;margin-bottom:20px;">

        Total Treatment Records:

        <strong><?= $total_treatments ?></strong>

        <?php if ($animal_id > 0): ?>
            | Animal ID: #<?= $animal_id ?>
        <?php endif; ?>

    </p>

    <div style="overflow-x:auto;">

        <table class="treatment-table">

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Animal</th>
                    <th>Date</th>
                    <th>Diagnosis</th>
                    <th>Treatment Given</th>
                    <th>Veterinarian</th>
                    <th>Remarks</th>

                </tr>

            </thead>

            <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($t = $result->fetch_assoc()): ?>

                    <tr>

                        <td>
                            #<?= htmlspecialchars($t['treatment_id']) ?>
                        </td>

                        <td>

                            #<?= htmlspecialchars($t['animal_id']) ?>

                            - <?= htmlspecialchars($t['animal_type'] ?? 'Unknown') ?>

                            <?php if (!empty($t['breed'])): ?>
                                <br>
                                <?= htmlspecialchars($t['breed']) ?>
                            <?php endif; ?>

                            <?php if (!empty($t['color'])): ?>
                                <br>
                                <?= htmlspecialchars($t['color']) ?>
                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars($t['treatment_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($t['diagnosis']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($t['treatment_given']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($t['veterinarian_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($t['remarks'] ?? '') ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="7" class="empty">

                        <i class="fa-solid fa-stethoscope"
                           style="font-size:38px;color:#1f5343;"></i>

                        <p>No medical treatment records found.</p>

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</main>

</body>
</html>
