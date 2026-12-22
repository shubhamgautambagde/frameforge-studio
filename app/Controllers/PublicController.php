<?php
declare(strict_types=1);

namespace Controllers;

use Core\Database as DB;
use Core\Request;
use Core\Response;
use Services\PlanService;

final class PublicController extends Controller
{
    public function home(Request $request): void
    {
        $stats = [
            'projects' => (int) (DB::one('SELECT COUNT(*) c FROM video_projects WHERE deleted_at IS NULL')['c'] ?? 0),
            'clips'    => (int) (DB::one('SELECT COUNT(*) c FROM clips WHERE deleted_at IS NULL')['c'] ?? 0),
            'jobs'     => (int) (DB::one('SELECT COUNT(*) c FROM video_jobs')['c'] ?? 0),
            'plans'    => count(PlanService::plans()),
        ];
        $this->renderPublic('public/home', ['title' => 'FrameForge Studio — AI video storyboard to export workflow', 'stats' => $stats]);
    }

    public function features(Request $request): void
    {
        $this->renderPublic('public/features', ['title' => 'Features — FrameForge Studio']);
    }

    public function pricing(Request $request): void
    {
        $this->renderPublic('public/pricing', ['title' => 'Pricing — FrameForge Studio', 'plans' => PlanService::plans()]);
    }

    public function faq(Request $request): void
    {
        $this->renderPublic('public/faq', ['title' => 'Frequently asked questions — FrameForge Studio']);
    }

    public function contact(Request $request): void
    {
        $this->renderPublic('public/contact', ['title' => 'Contact — FrameForge Studio', 'sent' => false]);
    }

    public function submitContact(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $email = trim((string) $request->input('email', ''));
        $message = trim((string) $request->input('message', ''));
        $errors = [];
        if ($name === '') { $errors['name'] = 'Your name is required.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'A valid email is required.'; }
        if (mb_strlen($message) < 10) { $errors['message'] = 'Please describe your question in at least 10 characters.'; }
        if ($errors) {
            $this->renderPublic('public/contact', ['title' => 'Contact', 'sent' => false, 'errors' => $errors, 'old' => compact('name', 'email', 'message')]);
        }
        $line = sprintf("[%s] FROM=%s <%s> %s\n%s\n%s\n", date('c'), $name, $email, str_repeat('-', 20), $message, str_repeat('=', 60));
        @file_put_contents(config('paths.logs') . '/contact.log', $line, FILE_APPEND | LOCK_EX);
        $this->renderPublic('public/contact', ['title' => 'Contact', 'sent' => true]);
    }

    public function privacy(Request $request): void
    {
        $this->renderPublic('public/privacy', ['title' => 'Privacy policy (placeholder for owner review)']);
    }

    public function terms(Request $request): void
    {
        $this->renderPublic('public/terms', ['title' => 'Terms of service (placeholder for owner review)']);
    }

    public function robots(Request $request): void
    {
        Response::securityHeaders();
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /$\nAllow: /features\nAllow: /pricing\nAllow: /faq\nAllow: /contact\nDisallow: /app/\nDisallow: /dashboard\nDisallow: /projects\nDisallow: /clips\nDisallow: /jobs\nDisallow: /admin/\nDisallow: /login\nDisallow: /register\nDisallow: /password/\nDisallow: /settings/\nSitemap: " . url('/sitemap.xml') . "\n";
        exit;
    }

    public function sitemap(Request $request): void
    {
        Response::securityHeaders();
        header('Content-Type: application/xml; charset=utf-8');
        $urls = ['/', '/features', '/pricing', '/faq', '/contact', '/privacy', '/terms'];
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            echo "  <url><loc>" . e(url($u)) . "</loc><changefreq>monthly</changefreq></url>\n";
        }
        echo "</urlset>\n";
        exit;
    }
}
