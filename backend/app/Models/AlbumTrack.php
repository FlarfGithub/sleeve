<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlbumTrack extends Model
{
    protected $fillable = ['position', 'title', 'audio_path', 'duration_ms'];

    protected $visible = ['id', 'title', 'position', 'duration_ms'];
}