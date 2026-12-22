<?php
declare(strict_types=1);

namespace Core;

final class View
{
    private array $shared = [];

    public function share(string $key, $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], string $layout = 'public'): string
    {
        $file = APP_ROOT . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $template);
        }
        $data = array_merge($this->shared, $data);
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();

        if ($layout === '' || $layout === 'none') {
            return (string) $content;
        }
        $layoutFile = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            return (string) $content;
        }
        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }
}
