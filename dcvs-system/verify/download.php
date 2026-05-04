<?php
require_once __DIR__ . "/../config/app.php";

$id = (int) ($_GET["id"] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT student_name, certificate_id, file_path FROM certificates WHERE id = ? LIMIT 1");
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
    exit("Certificate not found.");
}

$absolutePath = __DIR__ . "/../" . $certificate["file_path"];

if (!file_exists($absolutePath)) {
    http_response_code(404);
    exit("Certificate file not found.");
}

$extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
$downloadName = preg_replace("/[^a-zA-Z0-9_-]/", "", $certificate["certificate_id"]) . "." . $extension;
$mimeTypes = [
    "jpg" => "image/jpeg",
    "jpeg" => "image/jpeg",
    "png" => "image/png",
    "webp" => "image/webp",
    "pdf" => "application/pdf",
];
$contentType = $mimeTypes[$extension] ?? "application/octet-stream";

header("Content-Description: File Transfer");
header("Content-Type: " . $contentType);
header("Content-Disposition: attachment; filename=\"" . $downloadName . "\"");
header("Content-Length: " . filesize($absolutePath));
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: public");
readfile($absolutePath);
exit();
?>
