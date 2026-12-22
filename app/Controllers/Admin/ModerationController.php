<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\Clip;
use Services\AuditLogger;
use Services\ClipService;

final class ModerationController extends Controller
{
    public function index(Request $request): void
    {
        $rows = ClipService::moderationPending(100);
        $this->render('admin/moderation', ['rows' => $rows, 'title' => 'Clip moderation', 'layout' => 'admin']);
    }

    public function review(Request $request, array $params): void
    {
        $clip = Clip::find((int) $params['clipId']);
        if (!$clip) {
            Response::fail('not_found', 'Clip not found.', 404);
        }
        $decision = (string) $request->input('decision', '');
        $note = trim((string) $request->input('review_note', 'Administrator review.'));
        if ($decision === 'remove') {
            DB::exec('UPDATE clips SET deleted_at = NOW(), status = "archived", updated_at = NOW() WHERE id = ?', [$clip['id']]);
            AuditLogger::log('admin.moderate.remove', 'clips', (int) $clip['id']);
            flash_put('success', 'Clip removed from library.');
        } else {
            $result = ClipService::review($clip, $decision, $note, (int) Auth::id());
            AuditLogger::log('admin.moderate.' . $decision, 'clips', (int) $clip['id'], ['note' => $note]);
            flash_put($result['ok'] ? 'success' : 'error', $result['message'] ?? 'Moderation decision recorded.');
        }
        Response::redirect('/admin/moderation');
    }
}
