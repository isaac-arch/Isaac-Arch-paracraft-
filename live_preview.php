<?php
require_once 'helpers.php';
header('Content-Type: application/json');
$resp = ['paraphrase' => null, 'file' => null];
if (!empty($_SESSION['paraphrase_text'])) {
    $resp['paraphrase'] = $_SESSION['paraphrase_text'];
    $resp['file'] = $_SESSION['paraphrase_file'] ?? null;
    // optionally clear session or keep for downloads
    // unset($_SESSION['paraphrase_text']); // keep until user downloads
}
echo json_encode($resp);