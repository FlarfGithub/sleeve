<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Jackpot Engine - Demo</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0a0a0a;
            color: #e0e0e0;
            line-height: 1.6;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            text-align: center;
            border-radius: 12px;
            margin-bottom: 40px;
        }
        h1 { font-size: 2.5em; margin-bottom: 10px; }
        .subtitle { opacity: 0.9; font-size: 1.1em; }
        .section {
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
        }
        h2 {
            font-size: 1.5em;
            margin-bottom: 20px;
            color: #667eea;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        .form-group { margin-bottom: 20px; }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #b0b0b0;
        }
        input[type="file"],
        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 6px;
            color: #e0e0e0;
            font-size: 14px;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: transform 0.2s;
        }
        button:hover { transform: translateY(-2px); }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        .btn-secondary {
            background: #2a2a2a;
            border: 1px solid #444;
        }
        .status {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid;
        }
        .status.success { background: #1a3a1a; border-color: #4caf50; }
        .status.error { background: #3a1a1a; border-color: #f44336; }
        .status.info { background: #1a2a3a; border-color: #2196f3; }
        .status.warning { background: #3a3a1a; border-color: #ff9800; }
        .hidden { display: none; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .card {
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 8px;
            padding: 20px;
        }
        .card h3 { margin-bottom: 10px; color: #667eea; }
        .progress {
            width: 100%;
            height: 8px;
            background: #2a2a2a;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s;
        }
        .video-preview {
            width: 100%;
            max-width: 300px;
            border-radius: 8px;
            margin-top: 10px;
        }
        pre {
            background: #0a0a0a;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-size: 12px;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            margin-right: 8px;
        }
        .badge.queued { background: #2196f3; }
        .badge.running { background: #ff9800; }
        .badge.completed { background: #4caf50; }
        .badge.failed { background: #f44336; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🎬 Jackpot Engine Demo</h1>
            <p class="subtitle">Automatic A/B vertical video generation from music releases</p>
        </header>

        <!-- Instructions -->
        <div class="section">
            <h2>📋 Quick Start</h2>
            <ol style="line-height: 2; padding-left: 20px;">
                <li>Upload your <strong>master audio</strong> (MP3/WAV) and <strong>cover image</strong> (JPG/PNG)</li>
                <li>Optional: Add music video or voice notes</li>
                <li>Select a <strong>recipe type</strong> and configure timing</li>
                <li>Click <strong>Generate Jackpot</strong> to create A/B variants</li>
                <li>Monitor progress and download final MP4s</li>
            </ol>
        </div>

        <!-- Upload Assets -->
        <div class="section">
            <h2>1️⃣ Upload Assets</h2>
            
            <div class="form-group">
                <label>Release ID (from seeded data)</label>
                <input type="number" id="releaseId" value="{{ $release->id ?? 1 }}" min="1">
            </div>

            <div class="form-group">
                <label>Master Audio (required) *</label>
                <input type="file" id="masterFile" accept="audio/*">
            </div>

            <div class="form-group">
                <label>Cover Image (required) *</label>
                <input type="file" id="coverFile" accept="image/*">
            </div>

            <div class="form-group">
                <label>Music Video (optional)</label>
                <input type="file" id="videoFile" accept="video/*">
            </div>

            <button onclick="uploadAssets()">📤 Upload Assets</button>
            
            <div id="uploadStatus" class="hidden"></div>
            <div id="assetsList"></div>
        </div>

        <!-- Generate Jackpot -->
        <div class="section">
            <h2>2️⃣ Generate Jackpot Project</h2>

            <div class="form-group">
                <label>Recipe Type</label>
                <select id="recipeType">
                    <option value="moving_sleeve">Moving Sleeve - Cover with lyric reveal</option>
                    <option value="music_video_ab">Music Video A/B - Different opening scenes</option>
                    <option value="behind_the_line">Behind the Line - Voice note opening</option>
                    <option value="demo_to_final">Demo to Final - Early demo to final cut</option>
                    <option value="personal_commentary">Personal Commentary - Artist commentary</option>
                    <option value="phone_montage">Phone Montage - Phone clips with beat sync</option>
                    <option value="fan_invitation">Fan Invitation - Event invitation</option>
                </select>
            </div>

            <div class="form-group">
                <label>Chorus Start Time (ms)</label>
                <input type="number" id="chorusStart" value="38000" step="100">
                <small style="color: #888;">Timing where chorus begins (default: 38000ms = 38s)</small>
            </div>

            <div class="form-group">
                <label>Master Asset ID</label>
                <input type="number" id="masterAssetId" value="" placeholder="From upload step">
            </div>

            <div class="form-group">
                <label>Cover Asset ID</label>
                <input type="number" id="coverAssetId" value="" placeholder="From upload step">
            </div>

            <button onclick="generateJackpot()">🎬 Generate Jackpot</button>
            
            <div id="generateStatus" class="hidden"></div>
            <div id="projectInfo"></div>
        </div>

        <!-- Status & Progress -->
        <div class="section">
            <h2>3️⃣ Rendering Status</h2>

            <div class="form-group">
                <label>Project ID</label>
                <input type="number" id="projectId" value="" placeholder="From generate step">
                <button onclick="checkStatus()" class="btn-secondary" style="margin-top: 10px;">🔄 Refresh Status</button>
            </div>

            <div id="statusDisplay"></div>
            <div id="jobsDisplay" class="grid"></div>
        </div>

        <!-- Results -->
        <div class="section">
            <h2>4️⃣ Results & Download</h2>
            <div id="resultsDisplay"></div>
        </div>

        <!-- Debug Console -->
        <div class="section">
            <h2>🐛 Debug Console</h2>
            <pre id="debugConsole" style="max-height: 300px; overflow-y: auto;"></pre>
            <button onclick="clearDebug()" class="btn-secondary">Clear Console</button>
        </div>
    </div>

    <script>
        const API_URL = '{{ $apiUrl }}';
        let uploadedAssets = {};

        function log(message, type = 'info') {
            const console = document.getElementById('debugConsole');
            const timestamp = new Date().toLocaleTimeString();
            const prefix = type === 'error' ? '❌' : type === 'success' ? '✅' : '📝';
            console.textContent += `[${timestamp}] ${prefix} ${message}\n`;
            console.scrollTop = console.scrollHeight;
        }

        function showStatus(elementId, message, type = 'info') {
            const el = document.getElementById(elementId);
            el.className = `status ${type}`;
            el.textContent = message;
            el.classList.remove('hidden');
        }

        function clearDebug() {
            document.getElementById('debugConsole').textContent = '';
        }

        async function uploadAssets() {
            const releaseId = document.getElementById('releaseId').value;
            const masterFile = document.getElementById('masterFile').files[0];
            const coverFile = document.getElementById('coverFile').files[0];
            const videoFile = document.getElementById('videoFile').files[0];

            if (!masterFile || !coverFile) {
                showStatus('uploadStatus', 'Please select master audio and cover image', 'error');
                return;
            }

            showStatus('uploadStatus', 'Uploading assets...', 'info');
            log('Starting asset upload...');

            try {
                // Upload master
                const masterData = new FormData();
                masterData.append('file', masterFile);
                masterData.append('role', 'master');
                masterData.append('rights_consent', 'true');

                const masterRes = await fetch(`${API_URL}/api/v1/releases/${releaseId}/assets`, {
                    method: 'POST',
                    body: masterData,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
                const masterResult = await masterRes.json();
                log(`Master uploaded: ID ${masterResult.asset_id}`, 'success');
                uploadedAssets.master = masterResult;
                document.getElementById('masterAssetId').value = masterResult.asset_id;

                // Upload cover
                const coverData = new FormData();
                coverData.append('file', coverFile);
                coverData.append('role', 'cover');
                coverData.append('rights_consent', 'true');

                const coverRes = await fetch(`${API_URL}/api/v1/releases/${releaseId}/assets`, {
                    method: 'POST',
                    body: coverData,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
                const coverResult = await coverRes.json();
                log(`Cover uploaded: ID ${coverResult.asset_id}`, 'success');
                uploadedAssets.cover = coverResult;
                document.getElementById('coverAssetId').value = coverResult.asset_id;

                // Upload video if provided
                if (videoFile) {
                    const videoData = new FormData();
                    videoData.append('file', videoFile);
                    videoData.append('role', 'music_video');
                    videoData.append('rights_consent', 'true');

                    const videoRes = await fetch(`${API_URL}/api/v1/releases/${releaseId}/assets`, {
                        method: 'POST',
                        body: videoData,
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                    });
                    const videoResult = await videoRes.json();
                    log(`Video uploaded: ID ${videoResult.asset_id}`, 'success');
                    uploadedAssets.video = videoResult;
                }

                showStatus('uploadStatus', '✅ All assets uploaded successfully!', 'success');
                displayAssets();
            } catch (error) {
                log(`Upload error: ${error.message}`, 'error');
                showStatus('uploadStatus', `Upload failed: ${error.message}`, 'error');
            }
        }

        function displayAssets() {
            const html = Object.entries(uploadedAssets).map(([role, asset]) => `
                <div class="card" style="margin-top: 15px;">
                    <h3>${role.toUpperCase()}</h3>
                    <p><strong>Asset ID:</strong> ${asset.asset_id}</p>
                    <p><strong>Size:</strong> ${asset.metadata?.duration_ms ? `${asset.metadata.duration_ms}ms` : 'N/A'}</p>
                </div>
            `).join('');
            document.getElementById('assetsList').innerHTML = `<div class="grid" style="margin-top: 20px;">${html}</div>`;
        }

        async function generateJackpot() {
            const releaseId = document.getElementById('releaseId').value;
            const recipeType = document.getElementById('recipeType').value;
            const chorusStart = parseInt(document.getElementById('chorusStart').value);
            const masterAssetId = parseInt(document.getElementById('masterAssetId').value);
            const coverAssetId = parseInt(document.getElementById('coverAssetId').value);

            if (!masterAssetId || !coverAssetId) {
                showStatus('generateStatus', 'Please upload assets first', 'error');
                return;
            }

            showStatus('generateStatus', 'Generating Jackpot project...', 'info');
            log(`Generating ${recipeType} project...`);

            const payload = {
                recipe_type: recipeType,
                asset_selections: {
                    master: { id: masterAssetId },
                    cover: { id: coverAssetId }
                },
                music_cues: {
                    chorus_start_ms: chorusStart
                },
                captions: [
                    { text: "Listen now", startMs: 4000, endMs: 6000, source: "artist" }
                ]
            };

            try {
                const response = await fetch(`${API_URL}/api/v1/releases/${releaseId}/jackpot`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();
                log(`Project created: ID ${result.project_id}`, 'success');
                log(`Timeline ID: ${result.timeline_id}`);
                log(`Render jobs: ${result.render_jobs.length}`);
                
                document.getElementById('projectId').value = result.project_id;
                showStatus('generateStatus', '✅ Jackpot project created! Rendering started...', 'success');
                
                displayProjectInfo(result);
                
                // Start polling for status
                setTimeout(() => checkStatus(), 2000);
                
            } catch (error) {
                log(`Generation error: ${error.message}`, 'error');
                showStatus('generateStatus', `Generation failed: ${error.message}`, 'error');
            }
        }

        function displayProjectInfo(project) {
            const html = `
                <div class="card" style="margin-top: 15px;">
                    <h3>Project Created</h3>
                    <p><strong>Project ID:</strong> ${project.project_id}</p>
                    <p><strong>Timeline ID:</strong> ${project.timeline_id}</p>
                    <p><strong>Render Jobs:</strong> ${project.render_jobs.length}</p>
                    ${project.render_jobs.map(job => `
                        <span class="badge ${job.status}">${job.variant_id}: ${job.status}</span>
                    `).join('')}
                </div>
            `;
            document.getElementById('projectInfo').innerHTML = html;
        }

        async function checkStatus() {
            const projectId = document.getElementById('projectId').value;
            if (!projectId) {
                showStatus('statusDisplay', 'Please generate a project first', 'warning');
                return;
            }

            try {
                const response = await fetch(`${API_URL}/api/v1/jackpot/${projectId}`);
                const data = await response.json();
                
                log(`Status check: ${data.variants.length} variants`);
                displayStatus(data);
                
                // Continue polling if any job is still running
                const hasRunning = data.variants.some(v => v.status === 'running' || v.status === 'queued');
                if (hasRunning) {
                    setTimeout(() => checkStatus(), 3000);
                }
                
            } catch (error) {
                log(`Status check error: ${error.message}`, 'error');
            }
        }

        function displayStatus(data) {
            const html = data.variants.map(variant => `
                <div class="card">
                    <h3>Variant ${variant.variant_id}</h3>
                    <span class="badge ${variant.status}">${variant.status}</span>
                    
                    ${variant.status === 'running' ? `
                        <div class="progress">
                            <div class="progress-bar" style="width: ${variant.progress_percent}%"></div>
                        </div>
                        <p>${variant.progress_percent}% complete</p>
                    ` : ''}
                    
                    ${variant.status === 'completed' && variant.export_url ? `
                        <p style="margin-top: 10px;"><strong>Duration:</strong> ${variant.duration_ms}ms</p>
                        <button onclick="window.open('${variant.export_url}')" style="margin-top: 10px;">
                            📥 Download MP4
                        </button>
                        ${variant.poster_url ? `
                            <img src="${variant.poster_url}" class="video-preview" alt="Preview">
                        ` : ''}
                    ` : ''}
                </div>
            `).join('');
            
            document.getElementById('jobsDisplay').innerHTML = html;
            
            // Update results display
            const completedVariants = data.variants.filter(v => v.status === 'completed');
            if (completedVariants.length > 0) {
                displayResults(completedVariants);
            }
        }

        function displayResults(variants) {
            const html = `
                <div class="status success">
                    ✅ ${variants.length} variant(s) completed and ready for download!
                </div>
                <div class="grid">
                    ${variants.map(variant => `
                        <div class="card">
                            <h3>Variant ${variant.variant_id}</h3>
                            ${variant.poster_url ? `
                                <img src="${variant.poster_url}" class="video-preview" alt="Variant ${variant.variant_id}">
                            ` : ''}
                            <p style="margin-top: 10px;"><strong>Duration:</strong> ${(variant.duration_ms / 1000).toFixed(1)}s</p>
                            <button onclick="window.open('${variant.export_url}')" style="width: 100%; margin-top: 10px;">
                                📥 Download Variant ${variant.variant_id}
                            </button>
                        </div>
                    `).join('')}
                </div>
            `;
            document.getElementById('resultsDisplay').innerHTML = html;
        }

        // Initialize
        log('Jackpot Engine Demo initialized');
        log(`API URL: ${API_URL}`);
        log('Ready to upload assets...');
    </script>
</body>
</html>
