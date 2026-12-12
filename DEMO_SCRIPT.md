# HACKSTAGE DEMO SCRIPT - 13 December 2026, 10:00

## ⚠️ CRITICAL PREPARATION (Tonight - 12 Dec 23:00)

### 1. Provider API Keys Setup
```bash
# Edit backend/.env and add REAL API keys:
GEMINI_API_KEY=your_key_from_https://aistudio.google.com/apikey
GROQ_API_KEY=your_key_from_https://console.groq.com/keys
FAL_KEY=your_key_from_https://fal.ai/dashboard

# Optional: Switch from mock to live mode
SLEEVE_AI_MODE=live  # or keep 'mock' for safety
```

### 2. Test Assets Preparation
Prepare in `demo-assets/` folder:
- `master.mp3` - Unde scurte by Mira Vale (approved audio)
- `cover.jpg` - Album artwork (1:1, min 3000x3000px)
- `video_clip.mp4` - Short music video clip (optional, 10-30s)
- `voice_note.mp3` - Artist voice note (optional, 5-15s)

### 3. Database Setup & Test
```bash
cd backend

# Start PostgreSQL
cd .. && docker compose up -d

# Fresh database with demo data
php artisan migrate:fresh --seed

# Ensure storage directory is writable
chmod -R 755 storage/

# Start queue worker (REQUIRED for rendering!)
php artisan queue:work &

# Test API is responding
curl http://127.0.0.1:8000/api/demo
```

---

## 🎬 LIVE DEMO SCRIPT (4 minutes maximum)

### Pre-Demo Checks (09:50 - Before going on stage)
- [ ] Backend running: `php artisan serve`
- [ ] Queue worker running: `php artisan queue:work`
- [ ] PostgreSQL running: `docker compose ps`
- [ ] Storage writable: `ls -la storage/app/private/`
- [ ] Browser tabs ready: 
  - Demo API: http://127.0.0.1:8000/api/demo
  - Frontend: http://127.0.0.1:5173 (if using frontend)
- [ ] Test assets uploaded and ready
- [ ] One rendered video ready to play first

### Timeline: 0:00 - 0:25 (25s) - HOOK
**Goal:** Grab attention immediately

```
"One finished song. Still need content."

[PLAY BEST 15-SECOND VERTICAL VIDEO WITH SOUND]
- Show full screen, unmuted
- Let it play completely
- This is the output we'll generate in the next 90 seconds
```

**What to show:**
- Actual 1080x1920 MP4 video
- Good audio quality
- Professional-looking edit
- Clear hook in first 3 seconds

---

### Timeline: 0:25 - 0:55 (30s) - INPUTS
**Goal:** Show what goes in

```bash
# In browser or terminal, show:

# 1. Upload master audio (5s)
curl -X POST http://127.0.0.1:8000/api/v1/releases/1/assets \
  -F "file=@demo-assets/master.mp3" \
  -F "role=master" \
  -F "rights_consent=true"

# Response shows: asset_id, duration_ms, metadata

# 2. Upload cover (5s)
curl -X POST http://127.0.0.1:8000/api/v1/releases/1/assets \
  -F "file=@demo-assets/cover.jpg" \
  -F "role=cover" \
  -F "rights_consent=true"

# 3. Show assets list (5s)
curl http://127.0.0.1:8000/api/v1/releases/1/assets

# 4. Explain (15s)
"Artist uploads their approved track, cover, and optionally 
voice notes or video clips. Protected source, full control."
```

---

### Timeline: 0:55 - 1:55 (60s) - GENERATION
**Goal:** Automatic A/B variants + edit + export

```bash
# 1. Generate Jackpot project (10s)
curl -X POST http://127.0.0.1:8000/api/v1/releases/1/jackpot \
  -H "Content-Type: application/json" \
  -d '{
    "recipe_type": "moving_sleeve",
    "asset_selections": {
      "master": {"id": 1},
      "cover": {"id": 2}
    },
    "music_cues": {
      "chorus_start_ms": 38000
    },
    "captions": [
      {"text": "Unde scurte", "startMs": 4000, "endMs": 6000, "source": "artist"}
    ]
  }'

# Response: project_id, timeline_id, 2 render jobs (A, B)

# 2. Show job status - RUNNING (10s)
curl http://127.0.0.1:8000/api/v1/jobs/1
# Status: running, progress: 45%

# 3. Wait for completion indicator (10s)
# Show live progress updates
# "FFmpeg rendering locally, 3.7 seconds per 15s clip"

# 4. Check completed status (5s)
curl http://127.0.0.1:8000/api/v1/jackpot/1

# Response shows:
# - Variant A: status=completed, export_url, poster_url
# - Variant B: status=completed, export_url, poster_url

# 5. Play both variants side by side (20s)
# Open export URLs or play from storage/app/private/exports/
# Show: Same body (3-15s), different opening (0-3s)
# "Variant A: Cover reveal"
# "Variant B: Cover with zoom effect"

# 6. Edit demonstration (5s)
"Artist can change opening, adjust captions, re-render"
# Optional: show timeline edit if time permits
```

---

### Timeline: 1:55 - 2:30 (35s) - A/B DIAGNOSTICS
**Goal:** Show measurable difference

```bash
# 1. Show analytics (15s)
curl http://127.0.0.1:8000/api/v1/campaign/analytics/1

# Response shows for each variant:
{
  "variants": [
    {
      "variant_id": "A",
      "visits": 218,
      "play_starts": 180,
      "retained_3s": 148,  // 82% retention
      "click_cta": 95,
      "reservations": 12
    },
    {
      "variant_id": "B",
      "visits": 94,
      "play_starts": 76,
      "retained_3s": 39,   // 51% retention
      "click_cta": 18,
      "reservations": 3
    }
  ]
}

# 2. Explain (20s)
"Same music, same body, same CTA, same audience.
Only first 3 seconds differ.
Variant A: 82% retained at 3s
Variant B: 51% retained at 3s
31 percentage point difference from opening choice alone.

Note: These are simulated metrics for demo.
Real campaign would use TikTok/Meta actual retention data."
```

---

### Timeline: 2:30 - 3:10 (40s) - FAN JOURNEY
**Goal:** Show conversion path

```bash
# 1. Create campaign link (5s)
curl -X POST http://127.0.0.1:8000/api/v1/campaign/links \
  -H "Content-Type: application/json" \
  -d '{
    "project_id": 1,
    "variant_id": "A",
    "destination_type": "ticket_page",
    "destination_id": 1
  }'

# Response: short_url: http://127.0.0.1:8000/r/abc123def456

# 2. Open short URL in browser (10s)
# Shows: Redirect tracking + attribution
# Lands on: Artist Hub or Ticket Page

# 3. Reserve last VIP ticket (10s)
curl -X POST http://127.0.0.1:8000/api/demo/reservations \
  -H "Content-Type: application/json" \
  -d '{
    "tierId": 3,
    "sourceVideoId": 1
  }'

# Response shows:
# - Event status changes: "proposed" → "confirmed"
# - Budget updated: €940 → €1000 (target reached)
# - Fees: €47 (5%)
# - Net payout: €950

# 4. Show dashboard (15s)
curl http://127.0.0.1:8000/api/demo

# Display:
# - Event confirmed ✓
# - VIP tier: 1/1 sold (100%)
# - Total funding: €1000 / €1000
# - Attribution: Reservation came from Variant A link
```

---

### Timeline: 3:10 - 3:35 (25s) - WHY NOW
**Goal:** Concrete next step

```
"Why this works now:

1. COST: ~$0.013 AI per release (Gemini + Groq)
         Local FFmpeg rendering: $0 external API
         Total AI: ~$0.12 including cover generation
         
2. QUALITY: Real assets, artist control, editable timeline
           Frame-accurate sync, protected branding
           
3. MEASUREMENT: Every clip tagged, every visit tracked
                Link → Listen → Reserve → Confirm
                
NEXT: 5-10 artist pilot with one label
      Measure: Time to approved content
              Cost per export
              Visit-to-action conversion
              
      Compare: vs current manual workflow
      Report: Actual measurements, no guarantees"
```

---

### Timeline: 3:35 - 4:00 (25s) - CLOSE / BUFFER

```
"One release.
Multiple social creatives.
One connected path from discovery to ticket.

Sleeve: Tools for Artists & Talents.

Questions?"

[READY FOR Q&A]
```

---

## 📋 Q&A QUICK ANSWERS

**Q: What is AI doing?**
A: Selecting hook candidates, ranking shots, generating captions. FFmpeg renders locally. Artist controls everything.

**Q: Different from auto-clippers?**
A: Music-aware recipes, consistent branding, A/B with controlled variables, direct fan conversion tracking.

**Q: Works offline?**
A: Yes - cached analysis, local rendering, mock provider mode. Real AI shown if network available.

**Q: Cost per release?**
A: ~$0.013 Jackpot AI, ~$0.109 cover, ~$0.122 total external inference. Excludes infra, retries, distribution.

**Q: Real music distribution?**
A: LabelGrid or Revelator API path identified, not active in prototype. No store publication yet.

**Q: Concert break-even?**
A: Show gross (€1000), fees (€47 at 5%), net (€950), fixed costs separately. Demo reaches break-even.

**Q: Pilot metrics?**
A: Time to approved content, edits per clip, cost per export, visit-to-action conversion. Compare vs manual workflow.

---

## 🔧 TROUBLESHOOTING

### Queue Worker Not Running
```bash
# Check process
ps aux | grep "queue:work"

# Restart if needed
killall php
cd backend && php artisan queue:work &
```

### Storage Permission Issues
```bash
# Fix permissions
cd backend
chmod -R 755 storage/
chown -R $USER:$USER storage/

# Check storage
ls -la storage/app/private/
```

### Render Job Stuck
```bash
# Check job status
curl http://127.0.0.1:8000/api/v1/jobs/{id}

# Check queue worker logs
tail -f storage/logs/laravel.log

# Restart job manually
php artisan queue:retry {job_id}
```

### FFmpeg Error
```bash
# Test FFmpeg
ffmpeg -version
ffprobe -version

# Check asset exists
ls -lh storage/app/private/assets/

# Check permissions
chmod -R 755 storage/
```

---

## ✅ FINAL CHECKLIST (Morning of 13 Dec)

**09:00 - System Check**
- [ ] Git status clean, all changes committed
- [ ] Docker PostgreSQL up: `docker compose up -d`
- [ ] Database migrated: `php artisan migrate:status`
- [ ] Backend running: `php artisan serve`
- [ ] Queue worker: `php artisan queue:work &`
- [ ] Test API responds: `curl http://127.0.0.1:8000/api/demo`
- [ ] Storage writable: `chmod -R 755 storage/`

**09:30 - Demo Preparation**
- [ ] Demo assets in `demo-assets/` folder
- [ ] One video pre-rendered and ready to play
- [ ] Browser tabs opened and positioned
- [ ] Terminal windows prepared with commands
- [ ] Network connection stable
- [ ] Audio output tested and working
- [ ] Screen recording started (backup)

**09:50 - Final Checks**
- [ ] Fresh database seed: `php artisan migrate:fresh --seed`
- [ ] Upload test assets once
- [ ] Generate one complete project
- [ ] Verify rendered videos playable from storage/
- [ ] Practice timing: aim for 3:30, buffer to 4:00
- [ ] Team ready, roles assigned

**09:55 - Go Position**
- [ ] Best video clip queued and ready to play
- [ ] Confident, calm, ready to show real work

---

## 🎯 SUCCESS CRITERIA

**MUST DEMONSTRATE:**
1. ✅ One real 15s vertical video (1080x1920, H.264/AAC)
2. ✅ Automatic generation from approved assets
3. ✅ Two A/B variants with different openings
4. ✅ Actual export (MP4 download/playback)
5. ✅ Tagged link tracking
6. ✅ VIP reservation confirming event

**NICE TO HAVE:**
- Live Gemini API call (if keys configured)
- Timeline edit demonstration
- Third creative variant
- Mobile responsive view

**DON'T:**
- Claim guaranteed virality or retention
- Promise playlist placement
- Take real payments
- Fabricate campaign metrics
- Modify history or timestamps

---

## 🚀 SUBMISSION DEADLINE

**13 December 2026, 10:00 Bucharest Time**

Grant requested read access in time.
Keep submission available.
Follow organizer schedule adjustments.

**Good luck! 🎸🎤🎵**
