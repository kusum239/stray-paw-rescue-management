<?php
const DB_FILE       = __DIR__ . "/../config/db.php";
const ANIMAL_TABLE  = "rescued_animals";
const REQUEST_TABLE = "rescue_requests";
const ANIMAL_ID     = "animal_id";

require_once DB_FILE;

if (!function_exists("e")) {
    function e($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
    }
}

function pick(array $row, array $keys, $default = "Not provided") {
    foreach ($keys as $key) {
        if (isset($row[$key]) && trim((string) $row[$key]) !== "") {
            return $row[$key];
        }
    }
    return $default;
}

function rescuedQuery() {
    return "SELECT rr.*, ra.*, rr.created_at AS report_date
            FROM `" . ANIMAL_TABLE . "` ra
            JOIN `" . REQUEST_TABLE . "` rr ON rr.request_id = ra.request_id
            WHERE rr.status = 'Rescued'";
}

/* Looks for the uploaded file on disk and returns a working link, or "" */
function findMedia(array $row, array $columns) {
    $root = str_replace("\\", "/", dirname(__DIR__));
    foreach ($columns as $column) {
        $value = str_replace("\\", "/", trim((string) ($row[$column] ?? "")));
        if ($value === "") continue;
        if (preg_match('#^https?://#i', $value)) return $value;

        $clean = preg_replace('#^(\.\./|\./|/)+#', '', $value);
        $name  = basename($value);
        $paths = ["$root/$clean", "$root/uploads/$clean", "$root/uploads/$name"];
        $paths = array_merge($paths, glob("$root/uploads/*/$name") ?: [], glob("$root/*/uploads/$name") ?: []);

        foreach ($paths as $path) {
            if (is_file($path)) {
                $relative = substr($path, strlen($root) + 1);
                return implode("/", array_map("rawurlencode", explode("/", $relative)));
            }
        }
    }
    return "";
}

function rescueStyles() { ?>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: #f3f6f4; color: #1f2a27; line-height: 1.5; }
    .hero { background: #0b4f3c; color: #fff; padding: 44px 24px; }
    .wrap { max-width: 1100px; margin: 0 auto; }
    .hero h1 { margin: 0; font-size: 2.2rem; }
    .hero p { margin: 8px 0 0; color: #d5e8e1; }
    main { max-width: 1148px; margin: 0 auto; padding: 32px 24px; min-height: 60vh; }
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 28px; }
    .card, .panel { background: #fff; border: 1px solid #e1e8e5; border-radius: 14px; overflow: hidden; box-shadow: 0 4px 16px rgba(15, 60, 45, .08); }
    .media { display: block; width: 100%; height: 280px; object-fit: contain; background: #111a17; }
    .empty { display: flex; align-items: center; justify-content: center; background: #e6ece9; color: #60706a; }
    .body, .panel-body { padding: 22px; }
    .body h2 { margin: 0 0 10px; }
    .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; background: #fff1d6; color: #7a4b00; font-size: .85rem; font-weight: 600; }
    dl { display: grid; grid-template-columns: auto 1fr; gap: 8px 20px; margin: 16px 0; }
    dt { color: #60706a; } dd { margin: 0; font-weight: 600; }
    .button { display: inline-block; padding: 10px 20px; background: #0b6b4f; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; }
    .button:hover { background: #084d39; }
    .gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 24px; }
    .gallery .media { height: 440px; border-radius: 14px; }
    footer { background: #12231d; color: #dce7e3; text-align: center; padding: 28px 24px; }
    footer a { color: #fff; margin: 0 8px; }
</style>
<?php }