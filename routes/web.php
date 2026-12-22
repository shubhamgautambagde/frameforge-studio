<?php
declare(strict_types=1);

use Core\Router;

/** @var Router $router */
return function (Router $router): void {

    // ---------- Public pages ----------
    $router->add('GET', '/', 'PublicController@home');
    $router->add('GET', '/features', 'PublicController@features');
    $router->add('GET', '/pricing', 'PublicController@pricing');
    $router->add('GET', '/faq', 'PublicController@faq');
    $router->add('GET', '/contact', 'PublicController@contact');
    $router->add('POST', '/contact', 'PublicController@submitContact');
    $router->add('GET', '/privacy', 'PublicController@privacy');
    $router->add('GET', '/terms', 'PublicController@terms');
    $router->add('GET', '/robots.txt', 'PublicController@robots');
    $router->add('GET', '/sitemap.xml', 'PublicController@sitemap');

    // ---------- Auth (guest middleware on forms) ----------
    $router->add('GET', '/login', 'AuthController@showLogin', ['Middleware\RequireGuest']);
    $router->add('POST', '/login', 'AuthController@login', ['Middleware\RequireGuest']);
    $router->add('POST', '/logout', 'AuthController@logout', ['Middleware\RequireAuth']);
    $router->add('GET', '/register', 'AuthController@showRegister', ['Middleware\RequireGuest']);
    $router->add('POST', '/register', 'AuthController@register', ['Middleware\RequireGuest']);
    $router->add('GET', '/password/forgot', 'AuthController@showForgot', ['Middleware\RequireGuest']);
    $router->add('POST', '/password/forgot', 'AuthController@sendForgot', ['Middleware\RequireGuest']);
    $router->add('GET', '/password/reset/{token}', 'AuthController@showReset', ['Middleware\RequireGuest']);
    $router->add('POST', '/password/reset/{token}', 'AuthController@doReset', ['Middleware\RequireGuest']);

    // ---------- App shell ----------
    $router->add('GET', '/dashboard', 'DashboardController@index', ['Middleware\RequireAuth']);

    // Projects
    $router->add('GET', '/projects', 'ProjectController@index', ['Middleware\RequirePermission:app:project:view']);
    $router->add('GET', '/projects/create', 'ProjectController@create', ['Middleware\RequirePermission:app:project:create']);
    $router->add('POST', '/projects', 'ProjectController@store', ['Middleware\RequirePermission:app:project:create']);
    $router->add('GET', '/projects/{id}', 'ProjectController@show', ['Middleware\RequirePermission:app:project:view']);
    $router->add('GET', '/projects/{id}/edit', 'ProjectController@edit', ['Middleware\RequirePermission:app:project:update']);
    $router->add('POST', '/projects/{id}', 'ProjectController@update', ['Middleware\RequirePermission:app:project:update']);
    $router->add('POST', '/projects/{id}/archive', 'ProjectController@archive', ['Middleware\RequirePermission:app:project:update']);
    $router->add('POST', '/projects/{id}/delete', 'ProjectController@destroy', ['Middleware\RequirePermission:app:project:delete']);

    // Storyboard / scenes
    $router->add('GET', '/projects/{id}/storyboard', 'StoryboardController@editor', ['Middleware\RequirePermission:app:storyboard:view']);
    $router->add('POST', '/projects/{id}/scenes', 'StoryboardController@addScene', ['Middleware\RequirePermission:app:storyboard:edit']);
    $router->add('POST', '/scenes/{id}', 'StoryboardController@updateScene', ['Middleware\RequirePermission:app:storyboard:edit']);
    $router->add('POST', '/scenes/{id}/reorder', 'StoryboardController@reorder', ['Middleware\RequirePermission:app:storyboard:edit']);
    $router->add('POST', '/scenes/{id}/delete', 'StoryboardController@deleteScene', ['Middleware\RequirePermission:app:storyboard:edit']);

    // Jobs
    $router->add('GET', '/jobs', 'JobController@index', ['Middleware\RequirePermission:app:job:view']);
    $router->add('POST', '/jobs', 'JobController@store', ['Middleware\RequirePermission:app:job:create']);
    $router->add('POST', '/jobs/{id}/retry', 'JobController@retry', ['Middleware\RequirePermission:app:job:create']);
    $router->add('POST', '/jobs/{id}/cancel', 'JobController@cancel', ['Middleware\RequirePermission:app:job:cancel']);

    // Clips
    $router->add('GET', '/clips', 'ClipController@index', ['Middleware\RequirePermission:app:clip:view']);
    $router->add('GET', '/clips/{id}', 'ClipController@show', ['Middleware\RequirePermission:app:clip:view']);
    $router->add('GET', '/clips/{id}/download', 'ClipController@download', ['Middleware\RequirePermission:app:clip:download']);
    $router->add('POST', '/clips/upload', 'ClipController@storeUpload', ['Middleware\RequirePermission:app:clip:create']);
    $router->add('POST', '/clips/{id}/review', 'ClipController@review', ['Middleware\RequirePermission:app:clip:review']);

    // Captions
    $router->add('GET', '/projects/{id}/captions', 'CaptionController@index', ['Middleware\RequirePermission:app:caption:view']);
    $router->add('POST', '/projects/{id}/captions/tracks', 'CaptionController@addTrack', ['Middleware\RequirePermission:app:caption:edit']);
    $router->add('POST', '/caption-tracks/{id}/cues', 'CaptionController@saveCues', ['Middleware\RequirePermission:app:caption:edit']);
    $router->add('GET', '/caption-tracks/{id}/srt', 'CaptionController@downloadSrt', ['Middleware\RequirePermission:app:caption:view']);

    // Exports
    $router->add('GET', '/projects/{id}/export', 'ExportController@index', ['Middleware\RequirePermission:app:export:view']);
    $router->add('POST', '/exports', 'ExportController@store', ['Middleware\RequirePermission:app:export:create']);
    $router->add('GET', '/exports/{id}/download', 'ExportController@download', ['Middleware\RequirePermission:app:export:view']);

    // Billing
    $router->add('GET', '/billing/plans', 'BillingController@plans', ['Middleware\RequireAuth']);
    $router->add('GET', '/billing/portal', 'BillingController@portal', ['Middleware\RequirePermission:billing:manage']);

    // Account
    $router->add('GET', '/settings/profile', 'SettingsController@profile', ['Middleware\RequireAuth']);
    $router->add('POST', '/settings/profile', 'SettingsController@saveProfile', ['Middleware\RequireAuth']);
    $router->add('GET', '/settings/security', 'SettingsController@security', ['Middleware\RequireAuth']);
    $router->add('POST', '/settings/security/password', 'SettingsController@savePassword', ['Middleware\RequireAuth']);
    $router->add('POST', '/settings/sessions/{id}/revoke', 'SettingsController@revokeSession', ['Middleware\RequireAuth']);
    $router->add('POST', '/account/delete', 'SettingsController@deleteAccount', ['Middleware\RequireAuth']);
    $router->add('GET', '/notifications', 'NotificationController@index', ['Middleware\RequireAuth']);
    $router->add('POST', '/notifications/{id}/read', 'NotificationController@markRead', ['Middleware\RequireAuth']);

    // Public provider webhook (CSRF-exempt by design; signature verified in controller)
    $router->add('POST', '/webhooks/{provider}', 'WebhookController@receive');

    // ---------- Admin area ----------
    $router->add('GET', '/admin/dashboard', 'Admin\DashboardController@index', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/users', 'Admin\UserController@index', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/users/{id}/status', 'Admin\UserController@setStatus', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/workspaces', 'Admin\WorkspaceController@index', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/moderation', 'Admin\ModerationController@index', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/moderation/{clipId}', 'Admin\ModerationController@review', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/jobs', 'Admin\JobController@index', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/jobs/{id}/retry', 'Admin\JobController@retry', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/audit', 'Admin\AuditController@index', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/plans', 'Admin\PlanController@index', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/plans', 'Admin\PlanController@save', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/settings', 'Admin\SettingController@index', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/settings', 'Admin\SettingController@save', ['Middleware\AdminOnly']);
    $router->add('POST', '/admin/provider/test', 'Admin\SettingController@testProvider', ['Middleware\AdminOnly']);
    $router->add('GET', '/admin/webhooks', 'Admin\WebhookController@index', ['Middleware\AdminOnly']);
};
