// script.js
document.addEventListener('DOMContentLoaded', () => {
  const clearBtn = document.getElementById('clearBtn');
  const textInput = document.getElementById('textInput');
  const preview = document.getElementById('previewBox');
  const downloadAnchor = document.getElementById('downloadSample');

  clearBtn && clearBtn.addEventListener('click', () => { if (textInput) textInput.value=''; preview.innerHTML = 'Paraphrased text will appear here after processing.'; });

  // if server placed paraphrase in session, fetch it via AJAX
  fetch('live_preview.php').then(r => r.json()).then(data => {
    if (data && data.paraphrase) {
      preview.textContent = data.paraphrase;
      preview.classList.add('visible');
      if (downloadAnchor) {
        downloadAnchor.href = 'download.php?f=' + encodeURIComponent(data.file);
        downloadAnchor.style.display = 'inline-block';
      }
    }
  }).catch(e=>{ /* ignore */ });
});