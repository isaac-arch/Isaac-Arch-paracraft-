<?php
require_once 'helpers.php';

// accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = "No data submitted";
    header('Location: index.php'); exit;
}

$inputText = trim($_POST['text'] ?? '');
$agg = isset($_POST['aggressive']) ? true : false;
$shuffle = isset($_POST['shuffle']) ? true : false;
$uploadedText = null;

// If file uploaded, try extract
if (isset($_FILES['docfile']) && $_FILES['docfile']['error'] === UPLOAD_ERR_OK && $_FILES['docfile']['size'] > 0) {
    $tmp = $_FILES['docfile']['tmp_name'];
    $orig = $_FILES['docfile']['name'];
    $extracted = extract_text_from_file($tmp, $orig);
    if ($extracted !== null) {
        $uploadedText = $extracted;
    } else {
        // move file for storage and inform user; we'll still attempt paraphrase if there's pasted text
        $unique = time() . '_' . bin2hex(random_bytes(5)) . '_' . basename($orig);
        $dest = UPLOAD_DIR . $unique;
        move_uploaded_file($tmp, $dest);
        $_SESSION['flash'] = "Uploaded file saved. Text extraction from PDFs may not be available on this server. If you pasted text, paraphrase will proceed.";
    }
}

// choose text source: if paste text present prefer it, else uploaded extracted
$textToProcess = '';
if ($inputText !== '') $textToProcess = $inputText;
elseif ($uploadedText !== null) $textToProcess = $uploadedText;
else {
    $_SESSION['flash'] = "No text provided or file with extractable text uploaded.";
    header('Location:index.php'); exit;
}

// check word count
$wc = word_count($textToProcess);
if ($wc > 10000) {
    $_SESSION['flash'] = "Text too long. Found {$wc} words. Max allowed is 10,000 words.";
    header('Location:index.php'); exit;
}

// perform paraphrase
$paraphrased = paraphrase_text($textToProcess, $agg, $shuffle);

// save paraphrase to file for download
$filename = 'paraphrase_' . time() . '_' . bin2hex(random_bytes(6)) . '.txt';
$path = UPLOAD_DIR . $filename;
file_put_contents($path, $paraphrased);

// store result in session to display on index preview and allow download
$_SESSION['paraphrase_text'] = $paraphrased;
$_SESSION['paraphrase_file'] = $filename;
$_SESSION['flash'] = "Paraphrase completed. Words processed: {$wc}.";

// Redirect back to index where JS will fetch preview
header('Location: index.php'); exit;