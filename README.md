here# ParaCraft — Paraphrase Tool (Isaac Arch)

## Quick setup (XAMPP)
1. Copy project folder to `C:\xampp\htdocs\paracraft`
2. Create `uploads/` inside project and make sure Apache can write to it.
3. Edit `php.ini` (if expecting large uploads / many words):
   - upload_max_filesize = 20M
   - post_max_size = 20M
   - max_execution_time = 300
   Restart Apache after edits.
4. Visit: http://localhost/paracraft/index.php

## Usage
- Paste text up to 10,000 words in textarea and click "Paraphrase Now".
- Or upload a .txt or .docx file; for PDFs you need `pdftotext` (poppler) installed on the server for best extraction.
- After processing paraphrased text appears in preview and is downloadable.

## Notes & limitations
- This tool uses a rule-based paraphraser (synonym substitution and light reflow). It is a demo and not a replacement for full NLP paraphrase engines.
- Aggressive mode increases substitution probability; check output for semantic drift.
- To improve quality integrate an NLP model (OpenAI/GPT or local transformer) — I can help add API integration.

## Files
- index.php, process.php, download.php, helpers.php, live_preview.php
- style.css, script.js
- uploads/ (stores temporary files)
