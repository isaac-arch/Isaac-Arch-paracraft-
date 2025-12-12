<?php
require_once 'helpers.php';
if (!isset($_GET['f'])) { header('Location:index.php'); exit; }
$file = basename($_GET['f']);
$path = UPLOAD_DIR . $file;
if (!file_exists($path)) { $_SESSION['flash'] = "File not found"; header('Location:index.php'); exit; }
header('Content-Type: text/plain');
header('Content-Disposition: attachment; filename="'.$file.'"');
readfile($path);
exit;