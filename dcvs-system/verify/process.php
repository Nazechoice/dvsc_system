<?php
$query = trim($_POST["certificate_id"] ?? "");
header("Location: result.php?query=" . urlencode($query));
exit();
?>
