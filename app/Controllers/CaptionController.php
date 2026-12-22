<?php
declare(strict_types=1);

namespace Controllers;

use Core\Request;
use Core\Response;
use Models\CaptionCue;
use Models\CaptionTrack;
use Models\VideoProject;
use Services\CaptionService;

final class CaptionController extends Controller
{
    public function index(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $tracks = CaptionService::tracksForProject((int) $project['id']);
        $cuesByTrack = [];
        foreach ($tracks as $track) {
            $cuesByTrack[(int) $track['id']] = CaptionCue::forTrack((int) $track['id']);
        }
        $this->render('captions/index', compact('project', 'tracks', 'cuesByTrack') + ['title' => 'Captions · ' . $project['title']]);
    }

    public function addTrack(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $lang = strtolower(trim((string) $request->input('language', 'en')));
        $label = trim((string) $request->input('label', ''));
        if (!preg_match('/^[a-z]{2}(-[a-z0-9]{2,5})?$/i', $lang)) {
            flash_put('error', 'Use a language code such as en or de-DE.');
            Response::redirect('/projects/' . $project['id'] . '/captions');
        }
        CaptionService::addTrack((int) $project['id'], (int) \Core\Auth::id(), $lang, $label !== '' ? $label : strtoupper($lang));
        flash_put('success', 'Caption track added.');
        Response::redirect('/projects/' . $project['id'] . '/captions');
    }

    public function saveCues(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $track = CaptionTrack::find((int) $params['id']);
        $project = $track ? VideoProject::findOwned((int) $track['project_id'], (int) $ws['id']) : null;
        if (!$track || !$project) {
            Response::fail('not_found', 'Caption track not found.', 404);
        }
        $cues = (array) $request->input('cues', []);
        $normalized = [];
        foreach ($cues as $cue) {
            if (!is_array($cue)) {
                continue;
            }
            $normalized[] = [
                'start_ms' => (int) ($cue['start_ms'] ?? 0),
                'end_ms' => (int) ($cue['end_ms'] ?? 0),
                'text' => (string) ($cue['text'] ?? ''),
            ];
        }
        $result = CaptionService::saveCues($track, $normalized);
        if (!$result['ok']) {
            flash_put('error', $result['message'] ?? 'Cues could not be saved.');
        } else {
            flash_put('success', $result['count'] . ' cues saved.');
        }
        Response::redirect('/projects/' . $project['id'] . '/captions');
    }

    public function downloadSrt(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $track = CaptionTrack::find((int) $params['id']);
        $project = $track ? VideoProject::findOwned((int) $track['project_id'], (int) $ws['id']) : null;
        if (!$track || !$project) {
            Response::fail('not_found', 'Caption track not found.', 404);
        }
        $cues = CaptionCue::forTrack((int) $track['id']);
        $content = CaptionService::toSrt($track, $cues);
        Response::securityHeaders();
        header('Content-Type: application/x-subrip; charset=utf-8');
        header('Content-Disposition: attachment; filename="captions-' . $track['language'] . '.srt"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }
}
