<?php
declare(strict_types=1);

namespace Models;

use Core\Database as DB;

class CaptionCue extends Model
{
    protected static string $table = 'caption_cues';

    public static function forTrack(int $trackId): array
    {
        return DB::all('SELECT * FROM caption_cues WHERE caption_track_id = ? ORDER BY start_ms ASC, id ASC', [$trackId]);
    }
}
