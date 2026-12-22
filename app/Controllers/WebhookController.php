<?php
declare(strict_types=1);

namespace Controllers;

use Core\Database as DB;
use Core\Request;
use Core\Response;
use Models\Setting;
use Services\VideoProvider;

/**
 * Public provider webhook receiver. Signature verified with the driver secret;
 * duplicate event IDs are rejected (idempotency). No CSRF token here by design.
 */
final class WebhookController extends Controller
{
    public function receive(Request $request, array $params): void
    {
        $provider = (string) $params['provider'];
        $raw = file_get_contents('php://input');
        $signature = $request->header('x-webhook-signature') ?: $request->header('authorization');
        $secret = (string) (Setting::get(null, 'payment_webhook_secret') ?: env('PAYMENT_WEBHOOK_SECRET', ''));

        $verified = $secret !== '' && VideoProvider::verifyWebhook($raw ?: (string) json_encode($request->json()), $signature, $secret);
        $eventId = (string) ($request->json('event_id') ?: $request->json('id') ?: 'wh-' . bin2hex(random_bytes(8)));

        $existing = DB::one('SELECT id FROM webhook_events WHERE provider = ? AND event_id = ?', [$provider, $eventId]);
        if ($existing) {
            Response::json(['ok' => true, 'duplicate' => true], 200);
        }

        DB::insert(
            'INSERT INTO webhook_events (provider, event_type, event_id, signature_verified, payload_json, created_at)
             VALUES (?,?,?,?,?,NOW())',
            [$provider, (string) $request->json('type', 'unknown'), $eventId, $verified ? 1 : 0, $raw]
        );

        if (!$verified) {
            Response::fail('invalid_signature', 'Webhook signature could not be verified.', 403);
        }
        // Payment reconciliation is activated only when a gateway driver is enabled.
        Response::json(['ok' => true, 'processed' => false, 'reason' => 'gateway_disabled'], 200);
    }
}
