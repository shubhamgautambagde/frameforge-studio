<?php
/** @var string $title */
$brandColor = \Models\Setting::get(null, 'brand_color_primary', config('brand.color_primary', '#4f46e5'));
$brandName = (string) (\Models\Setting::get(null, 'brand_logo_text') ?? config('brand.logo_text', 'FrameForge'));
$noindex = $noindex ?? false;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? $brandName) ?></title>
<meta name="description" content="<?= e($metaDescription ?? 'Plan scenes, request renders, review clips and export caption-ready sequences.') ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<meta property="og:title" content="<?= e($title ?? $brandName) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e(url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH))) ?>">
<meta name="theme-color" content="<?= e($brandColor) ?>">
<link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
