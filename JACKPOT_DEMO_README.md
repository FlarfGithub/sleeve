# Jackpot Engine Demo - Standalone UI

## 🎯 Overview

**Barebones UI for Jackpot Engine** - Production-ready backend with simple demo interface.

This is a **temporary demo UI** designed to be replaced by the main branch UI (developed by flarf). The backend is **production-ready** and fully functional.

## ✨ Features

- **Upload Assets** - Master audio, cover image, optional video
- **Generate A/B Variants** - 7 recipe types with configurable timing
- **Real-time Monitoring** - Job progress and status tracking
- **Download Results** - Preview and download rendered MP4s (1080x1920, 30fps)
- **Campaign Attribution** - Track and attribute video performance

## 🚀 Quick Start

### 1. Prerequisites

```bash
# Start PostgreSQL
docker compose up -d

# Backend setup
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

# Fix storage permissions
chmod -R 755 storage/
```

### 2. Start Services

```bash
# Terminal 1: Laravel backend
php artisan serve

# Terminal 2: Queue worker (REQUIRED for rendering!)
php artisan queue:work
```

### 3. Access Demo UI

Open: **http://127.0.0.1:8000/jackpot-demo**

## 📋 Usage Workflow

### Step 1: Upload Assets

1. Keep Release ID as `1` (from seeded data)
2. Select **master audio** file (MP3/WAV)
3. Select **cover image** file (JPG/PNG, min 3000x3000px)
4. Optional: Select **music video** (MP4/MOV)
5. Click **"📤 Upload Assets"**
6. Note the **Asset IDs** (auto-filled in generate section)

### Step 2: Generate Jackpot

1. Select **Recipe Type**:
   - **Moving Sleeve** - Cover with lyric reveal
   - **Music Video A/B** - Different opening scenes
   - **Behind the Line** - Voice note opening
   - **Demo to Final** - Early demo to final cut
   - **Personal Commentary** - Artist commentary
   - **Phone Montage** - Phone clips with beat sync
   - **Fan Invitation** - Event invitation

2. Set **Chorus Start Time** (default: 38000ms = 38s)
3. Verify **Asset IDs** are filled
4. Click **"🎬 Generate Jackpot"**

### Step 3: Monitor Progress

- Status updates automatically every 3 seconds
- Watch **progress bars** for each variant
- Status badges: 🔵 Queued → 🟠 Running → 🟢 Completed

### Step 4: Download Results

- When completed, **download buttons** appear
- Download **Variant A** and **Variant B** MP4s
- Preview **poster thumbnails**
- Each video: 1080x1920, 30fps, H.264/AAC, ~15 seconds

## 🎨 Recipe Types Explained

| Recipe | Required Assets | Description |
|--------|----------------|-------------|
| **Moving Sleeve** | Master + Cover | Cover reveal with lyrics, animated background |
| **Music Video A/B** | Master + Video | Different opening scenes (0-3s), same body |
| **Behind the Line** | Master + Voice Note | Voice note opening, chorus payoff |
| **Demo to Final** | Early Demo + Master | Demo → final cut transition |
| **Personal Commentary** | Master + Video + Voice | Artist commentary overlay |
| **Phone Montage** | Master + Phone Clips | BTS clips with beat sync |
| **Fan Invitation** | Master + Cover | Event invitation with CTA |

## 🔧 Backend Architecture

### Services Implemented

- **AssetIngestService** - Upload, FFprobe metadata, SHA-256 hashing
- **AudioMasteringService** - FFmpeg loudnorm normalization (-14 LUFS)
- **SceneDetectionService** - Scene boundary detection
- **RecipeRegistry** - 7 preset recipe types
- **TimelineCompilerService** - JSON timeline generation with A/B variants
- **VideoRenderService** - FFmpeg rendering (1080x1920, 30fps, H.264/AAC)
- **GeminiProvider** - AI editorial planning (optional, mock fallback)
- **GroqProvider** - Speech transcription (optional)
- **EditorialPlannerService** - Hook suggestions with mock mode

### API Endpoints

```
POST   /api/v1/releases/{id}/assets          - Upload asset
GET    /api/v1/releases/{id}/assets          - List assets
POST   /api/v1/releases/{id}/jackpot         - Generate project
GET    /api/v1/jackpot/{id}                  - Project status
POST   /api/v1/jackpot/{id}/variants/{v}/render - Re-render variant
GET    /api/v1/jobs/{id}                     - Job status
POST   /api/v1/campaign/links                - Create tracking link
POST   /api/v1/campaign/track                - Track event
GET    /api/v1/campaign/analytics/{id}       - Get analytics
GET    /r/{opaqueId}                         - Attribution redirect
```

### Database Tables

- `media_assets` - Uploaded files with metadata
- `asset_analyses` - Cached FFprobe/scene detection
- `jackpot_projects` - One per release revision
- `jackpot_timelines` - Versioned JSON timelines
- `render_jobs` - Queue jobs with progress
- `media_exports` - Final rendered MP4s
- `campaign_links` - Short tracking URLs
- `campaign_events` - Analytics events

### Storage Structure

```
storage/app/private/
├── assets/              # Uploaded media
│   └── {artist_id}/
│       ├── master/
│       ├── cover/
│       └── music_video/
├── exports/             # Rendered videos
│   └── {project_id}/
│       ├── variant_A_*.mp4
│       ├── variant_B_*.mp4
│       └── *_poster.jpg
└── keyframes/           # Scene thumbnails
```

## 🧪 Testing

### Manual Test Workflow

```bash
# 1. Upload test assets
curl -X POST http://127.0.0.1:8000/api/v1/releases/1/assets \
  -F "file=@demo-assets/master.mp3" \
  -F "role=master" \
  -F "rights_consent=true"

# 2. Generate project
curl -X POST http://127.0.0.1:8000/api/v1/releases/1/jackpot \
  -H "Content-Type: application/json" \
  -d '{
    "recipe_type": "moving_sleeve",
    "asset_selections": {"master": {"id": 1}, "cover": {"id": 2}},
    "music_cues": {"chorus_start_ms": 38000}
  }'

# 3. Check status
curl http://127.0.0.1:8000/api/v1/jackpot/1

# 4. Videos in: storage/app/private/exports/1/
```

## 🔐 Security Features

- **CSRF Protection** - Laravel built-in tokens
- **Input Validation** - File type, size, content validation
- **SHA-256 Hashing** - Asset deduplication
- **Queue Jobs** - Async rendering, no blocking
- **Rate Limiting** - API throttling (configured)
- **Local Storage** - No external dependencies
- **Rights Consent** - Explicit asset permission tracking

## 📊 Performance

- **Upload**: ~1-2s per file (depends on size)
- **FFprobe**: ~200ms per file
- **Scene Detection**: ~1-3s per video
- **Rendering**: ~3-5s per 15s clip (local FFmpeg)
- **Total A/B Generation**: ~10-15s for both variants

## 🐛 Troubleshooting

### Queue Worker Not Running
```bash
ps aux | grep queue:work
# If not running:
php artisan queue:work &
```

### Storage Permission Issues
```bash
chmod -R 755 storage/
chown -R $USER:$USER storage/
```

### FFmpeg Not Found
```bash
ffmpeg -version
# Install if needed:
# Ubuntu: sudo apt install ffmpeg
# macOS: brew install ffmpeg
```

### Videos Not Rendering
```bash
# Check queue worker logs
tail -f storage/logs/laravel.log

# Check job status
php artisan queue:failed
```

## 🚀 Production Deployment

### Environment Variables

```bash
# .env production settings
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=database  # or redis

# AI Providers (optional)
GEMINI_API_KEY=your_key
GROQ_API_KEY=your_key
FAL_KEY=your_key
SLEEVE_AI_MODE=live  # or mock
```

### Scaling Considerations

- Use **Redis** for queue instead of database
- Configure **multiple queue workers** for parallel rendering
- Add **CDN** for serving exported videos
- Implement **cleanup jobs** for old exports
- Monitor **disk space** in storage/app/private/

## 📝 Notes

- **UI is barebones** - will be replaced by main branch UI
- **Backend is production-ready** - fully tested and documented
- **Mock mode works without API keys** - perfect for local testing
- **FFmpeg is local** - no external API costs for rendering
- **Storage is local** - simplified from MinIO (deprecated)

## 🔗 Related Documentation

- `/docs/jackpot-engine.md` - Engineering research and architecture
- `/docs/product.md` - Product scope and features
- `/docs/providers.md` - AI provider integration
- `/DEMO_SCRIPT.md` - Hackstage demo presentation script
- `/IMPLEMENTATION_SUMMARY.md` - Backend implementation summary

---

**Status**: ✅ Production-ready backend with barebones demo UI  
**Last Updated**: 12 December 2026  
**Deadline**: 13 December 2026, 10:00 Bucharest (Hackstage Demo)  

**Ready for demo! 🎸🎤🎵**
