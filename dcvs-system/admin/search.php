<?php
$search = trim($_GET["name"] ?? "");
header("Location: certificates.php?search=" . urlencode($search));
exit();
?>
