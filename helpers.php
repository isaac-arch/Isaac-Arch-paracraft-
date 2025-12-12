<?php
// helpers.php
session_start();
require_once 'vendor_autoload_if_any.php'; // harmless placeholder; no external libs required

// upload paths
define('UPLOAD_DIR', __DIR__ . '/uploads/');
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

/**
 * Extract text from a file. Supports .txt, .docx, .pdf (pdf best-effort via pdftotext).
 */
function extract_text_from_file($tmpPath, $origName) {
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext === 'txt') {
        return file_get_contents($tmpPath);
    }
    if ($ext === 'docx') {
        return extract_docx_text($tmpPath);
    }
    if ($ext === 'pdf') {
        // attempt to use pdftotext
        if (function_exists('shell_exec')) {
            $cmd = 'pdftotext ' . escapeshellarg($tmpPath) . ' -enc UTF-8 -q -';
            $out = @shell_exec($cmd);
            if ($out && trim($out) !== '') return $out;
        }
        // fallback: return null (no text)
        return null;
    }
    return null;
}

/**
 * Extract docx using ZipArchive
 */
function extract_docx_text($file) {
    if (!class_exists('ZipArchive')) return null;
    $zip = new ZipArchive;
    if ($zip->open($file) === true) {
        $index = $zip->locateName('word/document.xml');
        if ($index === false) { $zip->close(); return null; }
        $data = $zip->getFromIndex($index);
        $zip->close();
        $data = str_replace('</w:p>','[P]',$data);
        $text = strip_tags($data);
        $text = str_replace('[P]', "\n\n", $text);
        return trim($text);
    }
    return null;
}

/**
 * Word count (approx)
 */
function word_count($text) {
    $words = preg_split('/\s+/', trim($text));
    $count = 0;
    foreach($words as $w) if ($w !== '') $count++;
    return $count;
}

/**
 * Basic synonym dictionary (expand as needed).
 * For production you'd call an NLP API or larger synonym DB.
 */
function synonym_dictionary() {
    return [
        // a small mapping; expand as needed
        'quick' => ['fast','swift','speedy'],
        'important' => ['crucial','vital','significant'],
        'show' => ['display','present','reveal'],
        'use' => ['utilize','employ','apply'],
        'help' => ['assist','aid','support'],
        'large' => ['big','substantial','considerable'],
        'small' => ['tiny','compact','minor'],
        'good' => ['beneficial','favourable','positive'],
        'bad' => ['poor','undesirable','inferior'],
        'many' => ['numerous','several','countless'],
        'people' => ['individuals','persons','folks'],
        'said' => ['stated','remarked','expressed'],
        'think' => ['believe','consider','suppose'],
        'make' => ['create','build','produce'],
        'change' => ['modify','alter','transform'],
        'showed' => ['demonstrated','revealed','displayed'],
        'useful' => ['helpful','valuable','beneficial'],
        'problem' => ['issue','challenge','difficulty'],
        'answer' => ['response','solution','reply']
    ];
}

/**
 * Paraphrase function
 * - tokenizes sentences
 * - for each sentence, replaces some words with synonyms according to dictionary
 * - optional aggressive mode: replace more words
 * - optional shuffle: shuffle sentence order slightly
 */
function paraphrase_text($text, $aggressive=false, $shuffle=false) {
    if (!$text) return '';

    // Normalize whitespace
    $text = trim(preg_replace('/\r\n|\r/', "\n", $text));
    // Split into sentences (naive but works for many texts)
    $sentences = preg_split('/(?<=[.?!])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (!$sentences) $sentences = [$text];

    $dict = synonym_dictionary();

    $paraphrased = [];
    foreach ($sentences as $s) {
        $paraphrased[] = paraphrase_sentence($s, $dict, $aggressive);
    }

    // shuffle if requested - we do a light shuffle: rotate or swap some sentences
    if ($shuffle && count($paraphrased) > 2) {
        // rotate by 1 or swap random pairs (light)
        if (rand(0,1)===0) {
            $first = array_shift($paraphrased);
            array_push($paraphrased, $first);
        } else {
            $i = rand(0, count($paraphrased)-1);
            $j = rand(0, count($paraphrased)-1);
            $tmp = $paraphrased[$i]; $paraphrased[$i] = $paraphrased[$j]; $paraphrased[$j] = $tmp;
        }
    }

    return implode(' ', $paraphrased);
}

/**
 * Paraphrase one sentence by replacing eligible words with synonyms
 */
function paraphrase_sentence($sentence, $dict, $aggressive=false) {
    // preserve punctuation
    $endP = '';
    if (preg_match('/[.?!]+$/', $sentence, $m)) { $endP = $m[0]; $sentence = preg_replace('/[.?!]+$/', '', $sentence); }

    // split words keeping punctuation
    $tokens = preg_split('/(\s+)/', $sentence, -1, PREG_SPLIT_DELIM_CAPTURE);
    // tokens alternate word and whitespace; punctuation may be attached
    $out = '';
    foreach ($tokens as $token) {
        // if whitespace keep
        if (preg_match('/^\s+$/', $token)) { $out .= $token; continue; }
        // strip punctuation around word
        $lead = ''; $trail = ''; $word = $token;
        if (preg_match('/^(\W+)(.+)$/u', $word, $mm)) { $lead = $mm[1]; $word = $mm[2]; }
        if (preg_match('/^(.+?)(\W+)$/u', $word, $mm2)) { $word = $mm2[1]; $trail = $mm2[2]; }
        $lc = mb_strtolower($word, 'UTF-8');
        $replaced = false;
        // only consider alphabetic tokens
        if (preg_match('/^[\p{L}\-]+$/u', $word)) {
            if (isset($dict[$lc])) {
                // decide probability based on aggressive flag
                $prob = $aggressive ? 0.65 : 0.35;
                if (mt_rand() / mt_getrandmax() < $prob) {
                    $choices = $dict[$lc];
                    $choice = $choices[array_rand($choices)];
                    // preserve capitalization
                    if (ctype_upper(mb_substr($word,0,1,'UTF-8'))) {
                        $choice = mb_strtoupper(mb_substr($choice,0,1,'UTF-8'),'UTF-8') . mb_substr($choice,1,null,'UTF-8');
                    }
                    $out .= $lead . $choice . $trail;
                    $replaced = true;
                }
            }
            // try simple morphological changes for -ing / -ed (basic)
            if (!$replaced && $aggressive && strlen($lc) > 4) {
                if (substr($lc,-3)==='ing' && rand(0,100) < 8) {
                    $base = substr($lc,0,-3);
                    $out .= $lead . $base . 'ed' . $trail;
                    $replaced = true;
                }
            }
        }
        if (!$replaced) $out .= $token;
    }

    // minor reflow: sometimes replace 'is' with 'remains' in aggressive
    if ($aggressive) {
        $out = preg_replace('/\bis\b/u','remains',$out,1);
    }

    // restore punctuation
    $out = trim($out) . $endP;
    return $out;
}