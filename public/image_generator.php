<?php
require_once __DIR__ . '/../includes/auth_check.php';
$u = user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GT AI - Pro Image Studio</title>
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 820px; margin: auto; background: #1e293b; padding: 30px; border-radius: 14px; box-shadow: 0 10px 25px rgba(0,0,0,0.35); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .back-link { color: #38bdf8; text-decoration: none; font-size: 14px; background: #0f172a; padding: 8px 14px; border-radius: 8px; border: 1px solid #334155; }
        .back-link:hover { border-color: #38bdf8; }
        h2 { color: #38bdf8; text-align: center; margin-top: 5px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media(max-width: 600px) { .row-2 { grid-template-columns: 1fr; } }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #cbd5e1; }
        textarea, select { width: 100%; box-sizing: border-box; padding: 12px; background: #0f172a; border: 1px solid #334155; color: white; border-radius: 8px; font-size: 15px; font-family: inherit; }
        textarea:focus, select:focus { outline: none; border-color: #38bdf8; }
        button.primary { background: #38bdf8; color: #0f172a; border: none; padding: 13px 20px; font-size: 16px; font-weight: bold; width: 100%; border-radius: 8px; cursor: pointer; transition: 0.2s; }
        button.primary:hover { background: #0ea5e9; }
        button.primary:disabled { opacity: 0.6; cursor: not-allowed; }
        .result-box { margin-top: 26px; text-align: center; }
        .result-box img { max-width: 100%; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.5); display: none; margin: 0 auto 15px; }
        .loader { display: none; text-align: center; font-style: italic; color: #38bdf8; margin-top: 14px; }
        .dl-btn { background: #22c55e; color: white; border: none; padding: 11px 22px; font-size: 15px; font-weight: bold; border-radius: 8px; cursor: pointer; }
        .dl-btn:hover { background: #16a34a; }
        .history-sec { margin-top: 36px; border-top: 1px solid #334155; padding-top: 20px; }
        .history-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px; margin-top: 14px; }
        .hist-card { background: #0f172a; border: 1px solid #334155; border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; }
        .hist-card img { width: 100%; aspect-ratio: 1/1; object-fit: cover; display: block; }
        .hist-meta { padding: 10px; font-size: 12px; color: #94a3b8; flex: 1; display: flex; flex-direction: column; justify-content: space-between; gap: 8px; }
        .hist-prompt { color: #e2e8f0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .hist-actions { display: flex; justify-content: space-between; align-items: center; }
        .hist-actions a { color: #38bdf8; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <div class="top-bar">
        <a href="dashboard.php" class="back-link">← Back to GT-AI Dashboard</a>
        <span style="color:#94a3b8;font-size:13px;">Logged in as <?= htmlspecialchars($u['name']) ?></span>
    </div>
    <h2>🎨 GT AI - Pro Image Studio</h2>
    
    <div class="form-group">
        <label for="prompt">Enter your image prompt:</label>
        <textarea id="prompt" rows="3" placeholder="e.g. A futuristic cyberpunk city in Lahore at night..."></textarea>
    </div>

    <div class="row-2">
        <div class="form-group">
            <label for="style">Image Style:</label>
            <select id="style">
                <option value="vivid">Vivid (Hyper-real, dramatic)</option>
                <option value="natural">Natural (Realistic)</option>
            </select>
        </div>

        <div class="form-group">
            <label for="size">Image Size:</label>
            <select id="size">
                <option value="1024x1024">Square (1024x1024)</option>
                <option value="1024x1792">Portrait (1024x1792)</option>
                <option value="1792x1024">Landscape (1792x1024)</option>
            </select>
        </div>
    </div>

    <button class="primary" id="genBtn" onclick="generateImage()">Generate Image</button>
    <div class="loader" id="loader">Generating your masterpiece... Please wait (10-15s)...</div>

    <div class="result-box">
        <img id="generatedImage" src="" alt="Generated AI Image">
        <a id="downloadBtn" style="display:none;" download="gt-ai-image.png"><button type="button" class="dl-btn">⬇ Download Image</button></a>
    </div>

    <div class="history-sec">
        <h3 style="margin:0;color:#e2e8f0;">🖼️ Recent Image History</h3>
        <div class="history-grid" id="historyGrid"></div>
    </div>
</div>

<script>
async function generateImage() {
    const prompt = document.getElementById('prompt').value;
    const style = document.getElementById('style').value;
    const size = document.getElementById('size').value;
    const loader = document.getElementById('loader');
    const imgElement = document.getElementById('generatedImage');
    const downloadBtn = document.getElementById('downloadBtn');
    const genBtn = document.getElementById('genBtn');

    if (!prompt.trim()) {
        alert("Please enter a prompt first!");
        return;
    }

    loader.style.display = "block";
    genBtn.disabled = true;
    imgElement.style.display = "none";
    downloadBtn.style.display = "none";

    try {
        const response = await fetch('../api/image.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ prompt, style, size })
        });

        const data = await response.json();

        if (data.success) {
            imgElement.src = data.image_url;
            imgElement.style.display = "block";
            downloadBtn.href = data.image_url;
            downloadBtn.style.display = "inline-block";
            loadHistory();
        } else {
            alert("Error: " + (data.error || "Unknown error"));
        }
    } catch (error) {
        alert("Something went wrong!");
        console.error(error);
    } finally {
        loader.style.display = "none";
        genBtn.disabled = false;
    }
}

async function loadHistory() {
    try {
        const res = await fetch('../api/image.php');
        const list = await res.json();
        const grid = document.getElementById('historyGrid');
        if (!Array.isArray(list) || !list.length) {
            grid.innerHTML = '<p style="color:#94a3b8;font-size:14px;">Abhi tak koi image generate nahi hui.</p>';
            return;
        }
        grid.innerHTML = list.map(item => `
            <div class="hist-card">
                <img src="${item.image_url}" alt="">
                <div class="hist-meta">
                    <div class="hist-prompt" title="${item.prompt.replace(/"/g, '&quot;')}">${item.prompt}</div>
                    <div class="hist-actions">
                        <span>${item.style} · ${item.size}</span>
                        <a href="${item.image_url}" download="gt-ai-${item.id}.png">⬇ Save</a>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (e) {}
}
loadHistory();
</script>

</body>
</html>
