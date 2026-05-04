<?php
require_once __DIR__ . "/../config/app.php";
require_role(["admin"]);

$id = (int) ($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT certificate_id, file_path FROM certificates WHERE id = ? LIMIT 1");
$certificate = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $certificate = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
}

if (!$certificate) {
    http_response_code(404);
    exit("Certificate not found or certificate records are unavailable.");
}

$absolutePath = __DIR__ . "/../" . $certificate["file_path"];

if (!file_exists($absolutePath)) {
    http_response_code(404);
    exit("Certificate file not found.");
}

$downloadName = $certificate["certificate_id"] . "." . pathinfo($absolutePath, PATHINFO_EXTENSION);
header("Content-Description: File Transfer");
header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=\"" . $downloadName . "\"");
header("Content-Length: " . filesize($absolutePath));
readfile($absolutePath);
exit();
?>
