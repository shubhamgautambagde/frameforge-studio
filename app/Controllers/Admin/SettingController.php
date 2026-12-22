<?php
declare(strict_types=1);

namespace Controllers\Admin;

use Controllers\Controller;
use Core\Crypto;
use Core\Request;
use Core\Response;
use Models\Setting;
use Services\AuditLogger;
use Services\VideoProvider;

final class SettingController extends Controller
{
    public function index(Request $request): void
    {
        $settings = [
            'brand_logo_text' => Setting::get(null, 'brand_logo_text', config('brand.logo_text', 'FrameForge')),
            'brand_color_primary' => Setting::get(null, 'brand_color_primary', config('brand.color_primary', '#4f46e5')),
            'provider_driver' => VideoProvider::driver(),
            'provider_base_url' => VideoProvider::baseUrl(),
            'provider_model' => VideoProvider::model(),
            'provider_has_key' => Setting::get(null, 'provider_api_key') !== null,
            'payment_driver' => (string) (Setting::get(null, 'payment_driver') ?? env('PAYMENT_DRIVER', 'disabled')),
            'mail_driver' => (string) env('MAIL_DRIVER', 'log'),
        ];
        $test = VideoProvider::testConnection();
        $this->render('admin/settings', compact('settings', 'test') + ['title' => 'Settings', 'layout' => 'admin']);
    }

    public function save(Request $request): void
    {
        Setting::put(null, 'brand_logo_text', trim((string) $request->input('brand_logo_text', 'FrameForge')));
        $color = (string) $request->input('brand_color_primary', '#4f46e5');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            Setting::put(null, 'brand_color_primary', $color);
        }

        $driver = (string) $request->input('provider_driver', 'disabled');
        if (!in_array($driver, ['disabled', 'openai-compatible', 'replicate-like'], true)) {
            $driver = 'disabled';
        }
        Setting::put(null, 'provider_driver', $driver);
        $base = trim((string) $request->input('provider_base_url', ''));
        if ($base === '' || preg_match('#^https://#', $base)) {
            Setting::put(null, 'provider_base_url', rtrim($base, '/'));
        }
        Setting::put(null, 'provider_model', trim((string) $request->input('provider_model', '')));

        $apiKey = trim((string) $request->input('provider_api_key', ''));
        if ($apiKey !== '') {
            Setting::put(null, 'provider_api_key', Crypto::encrypt($apiKey));
        }

        $payment = (string) $request->input('payment_driver', 'disabled');
        if (!in_array($payment, ['disabled', 'stripe', 'paypal'], true)) {
            $payment = 'disabled';
        }
        Setting::put(null, 'payment_driver', $payment);

        AuditLogger::log('admin.settings.update', 'settings', null, ['provider_driver' => $driver, 'payment_driver' => $payment]);
        flash_put('success', 'Settings saved. Provider key is stored encrypted and never shown again.');
        Response::redirect('/admin/settings');
    }

    public function testProvider(Request $request): void
    {
        $test = VideoProvider::testConnection();
        flash_put($test['ok'] ? 'success' : 'error', ($test['message'] ?? 'Test finished.') . ($test['reason'] ? ' (' . $test['reason'] . ')' : ''));
        Response::redirect('/admin/settings');
    }
}
