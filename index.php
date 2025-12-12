<?php
// index.php
require_once 'helpers.php';
$msg = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ParaCraft — Paraphrase Tool</title>
<link rel="stylesheet" href="style.css">
<script src="script.js" defer></script>
</head>
<body style="margin:0;font-family:Inter, Arial, sans-serif;background:linear-gradient(180deg,#eef6ff,#ffffff);">

<!-- HEADER (inline styling for main bar) -->
<header style="background:#1a73e8;color:white;padding:18px 12px;box-shadow:0 4px 18px rgba(26,115,232,0.12)">
  <div style="max-width:1100px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:12px">
    <div style="display:flex;align-items:center;gap:12px">
      <div style="width:52px;height:52px;border-radius:10px;background:#fff;color:#1a73e8;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:20px">PC</div>
      <div>
        <div style="font-size:18px;font-weight:800">ParaCraft</div>
        <div style="font-size:12px;opacity:0.9">Paraphrase up to 10,000 words • Isaac Arch</div>
      </div>
    </div>

    <nav style="display:flex;align-items:center;gap:10px">
      <a href="index.php" style="color:white;text-decoration:none;padding:8px 10px;border-radius:8px;border:1px solid rgba(255,255,255,0.08)">Home</a>
      <a href="#how" style="color:white;text-decoration:none;padding:8px 10px;border-radius:8px;border:1px solid rgba(255,255,255,0.08)">How it works</a>
      <a href="#download" style="color:white;text-decoration:none;padding:8px 10px;border-radius:8px;border:1px solid rgba(255,255,255,0.08)">Download</a>
    </nav>
  </div>
</header>

<!-- MAIN -->
<main style="max-width:1100px;margin:28px auto;padding:0 12px">
  <?php if($msg): ?>
    <div style="background:#e8f7ff;border-left:4px solid #1a73e8;padding:12px;border-radius:8px;margin-bottom:14px">
      <?=htmlspecialchars($msg)?>
    </div>
  <?php endif; ?>

  <section style="display:grid;grid-template-columns:1fr 380px;gap:18px;align-items:start">
    <!-- left: editor -->
    <div style="background:white;padding:18px;border-radius:10px;box-shadow:0 6px 20px rgba(15,23,42,0.04)">
      <h2 style="margin-top:0;color:#0b2545">Paraphrase Text</h2>
      <p style="color:#4b5563;margin-top:0">Paste your text below (supports up to ~10,000 words) or upload a document (.txt, .docx, .pdf).</p>

      <form method="post" action="process.php" enctype="multipart/form-data" id="paraphraseForm">
        <label style="font-weight:700;color:#0b2545">Paste text</label>
        <textarea name="text" id="textInput" rows="14" placeholder="Paste your text here..." style="width:100%;padding:12px;border:1px solid #e6eef8;border-radius:8px;resize:vertical;font-size:14px"></textarea>
        <div style="display:flex;gap:10px;margin-top:8px;align-items:center">
          <label style="display:flex;gap:8px;align-items:center">
            <input type="checkbox" name="shuffle" value="1"> Shuffle sentences
          </label>
          <label style="display:flex;gap:8px;align-items:center">
            <input type="checkbox" name="aggressive" value="1"> Aggressive synonyms
          </label>
          <label style="margin-left:auto;color:#6b7280;font-size:13px">Max allowed: 10,000 words</label>
        </div>

        <hr style="margin:16px 0;border:none;border-top:1px solid #f1f5f9">

        <label style="font-weight:700;color:#0b2545">Or upload a document</label>
        <input type="file" name="docfile" id="docfile" accept=".txt,.docx,.pdf" style="display:block;margin-top:8px">
        <div style="color:#6b7280;font-size:13px;margin-top:6px">Accepted: .txt .docx .pdf (text extraction may be limited for some PDFs)</div>

        <div style="margin-top:12px;display:flex;gap:8px">
          <button type="submit" style="background:#1a73e8;color:white;padding:10px 14px;border:none;border-radius:8px;cursor:pointer">Paraphrase Now</button>
          <button type="button" id="clearBtn" style="background:#eef2ff;color:#1a73e8;padding:10px 14px;border:1px solid #dbeafe;border-radius:8px;cursor:pointer">Clear</button>
          <a id="downloadSample" href="#" style="margin-left:auto;color:#1a73e8;text-decoration:none">Download result after paraphrase</a>
        </div>
      </form>
    </div>

    <!-- right: preview & info -->
    <aside style="position:relative">
      <div style="background:white;padding:14px;border-radius:10px;box-shadow:0 6px 20px rgba(15,23,42,0.04);margin-bottom:12px">
        <h3 style="margin:0 0 6px 0;color:#0b2545">Preview</h3>
        <div id="previewBox" style="min-height:230px;border-radius:8px;border:1px dashed #e6eef8;padding:12px;color:#374151;background:linear-gradient(180deg, #ffffff, #fbfdff);overflow:auto">Paraphrased text will appear here after processing.</div>
      </div>

      <div style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 6px 20px rgba(15,23,42,0.04)">
        <h4 style="margin:0 0 6px 0;color:#0b2545">Quick Tips</h4>
        <ul style="padding-left:18px;color:#374151">
          <li>Keep input under 10,000 words for best performance</li>
          <li>For PDFs, text extraction depends on how the PDF was created</li>
          <li>Use "Aggressive synonyms" for stronger rewording but check meaning</li>
        </ul>
      </div>
    </aside>
  </section>

  <!-- How it works -->
  <section id="how" style="margin-top:20px;background:linear-gradient(180deg,#ffffff,#f8fbff);padding:18px;border-radius:10px">
    <h3 style="color:#0b2545">How ParaCraft works</h3>
    <ol style="color:#374151">
      <li>We extract raw text from your input (or uploaded file)</li>
      <li>We split text into sentences, build word frequencies and replace common words with synonyms from our dictionary</li>
      <li>If requested, we shuffle sentences slightly to vary structure</li>
      <li>We return the paraphrased text for review and download</li>
    </ol>
  </section>

  <div id="download" style="margin-top:18px"></div>
</main>

<!-- FOOTER -->
<footer style="margin-top:32px">
<?php include 'footer.php'; ?>
</footer>

</body></html>