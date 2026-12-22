<?php
declare(strict_types=1);

namespace Services;

use Core\Database as DB;
use Models\CaptionCue;
use Models\CaptionTrack;

final class CaptionService
{
    public static function tracksForProject(int $projectId): array
    {
        return DB::all('SELECT t.*, COUNT(c.id) cue_count FROM caption_tracks t
                        LEFT JOIN caption_cues c ON c.caption_track_id = t.id
                        WHERE t.project_id = ? GROUP BY t.id ORDER BY t.id ASC', [$projectId]);
    }

    public static function addTrack(int $projectId, int $userId, string $lang, string $label): int
    {
        return DB::insert(
            'INSERT INTO caption_tracks (project_id, language, label, status, total_cues, created_by, created_at, updated_at)
             VALUES (?,?,?,"draft",0,?,NOW(),NOW())',
            [$projectId, $lang, $label !== '' ? $label : $lang, $userId]
        );
    }

    /**
     * Replace all cues for a track. Cues must be ordered, non-overlapping,
     * with end_ms > start_ms and nonnegative values.
     */
    public static function saveCues(array $track, array $cues): array
    {
        $max = (int) config('captions.max_cues_per_track', 500);
        if (count($cues) > $max) {
            return ['ok' => false, 'code' => 'too_many_cues', 'message' => 'Maximum ' . $max . ' cues per track.'];
        }
        $normalized = [];
        $lastEnd = -1;
        foreach ($cues as $i => $cue) {
            $start = (int) ($cue['start_ms'] ?? 0);
            $end = (int) ($cue['end_ms'] ?? 0);
            $text = trim((string) ($cue['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            if ($start < 0 || $end <= $start) {
                return ['ok' => false, 'code' => 'invalid_time', 'message' => 'Cue #' . ($i + 1) . ': end time must be after start time.'];
            }
            if ($start < $lastEnd) {
                return ['ok' => false, 'code' => 'overlap', 'message' => 'Cue #' . ($i + 1) . ' overlaps the previous cue.'];
            }
            $normalized[] = ['start_ms' => $start, 'end_ms' => $end, 'text' => $text];
            $lastEnd = $end;
        }
        DB::transaction(function () use ($track, $normalized) {
            DB::exec('DELETE FROM caption_cues WHERE caption_track_id = ?', [$track['id']]);
            foreach ($normalized as $index => $cue) {
                DB::insert(
                    'INSERT INTO caption_cues (caption_track_id, cue_no, start_ms, end_ms, text, created_at, updated_at)
                     VALUES (?,?,?,?,?,NOW(),NOW())',
                    [$track['id'], $index + 1, $cue['start_ms'], $cue['end_ms'], $cue['text']]
                );
            }
            DB::exec('UPDATE caption_tracks SET total_cues = ?, updated_at = NOW() WHERE id = ?',
                [count($normalized), $track['id']]);
        });
        AuditLogger::log('caption.save', 'caption_tracks', (int) $track['id'], ['cues' => count($normalized)]);
        return ['ok' => true, 'count' => count($normalized)];
    }

    public static function toSrt(array $track, array $cues): string
    {
        $out = '';
        foreach ($cues as $i => $cue) {
            $out .= ($i + 1) . "\n";
            $out .= self::msToSrt((int) $cue['start_ms']) . ' --> ' . self::msToSrt((int) $cue['end_ms']) . "\n";
            $out .= $cue['text'] . "\n\n";
        }
        return trim($out) . "\n";
    }

    public static function msToSrt(int $ms): string
    {
        $hours = intdiv($ms, 3_600_000);
        $minutes = intdiv($ms % 3_600_000, 60_000);
        $seconds = intdiv($ms % 60_000, 1000);
        $millis = $ms % 1000;
        return sprintf('%02d:%02d:%02d,%03d', $hours, $minutes, $seconds, $millis);
    }
}
