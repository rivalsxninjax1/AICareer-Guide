<?php
declare(strict_types=1);

namespace App\Core;

/** Plain-PHP templates. Templates must escape output with e(). */
final class View
{
    public static function render(string $template, array $data = [], string $layout = 'app'): string
    {
        $content = self::partial($template, $data);
        if ($layout === '') {
            return $content;
        }
        return self::partial('layouts/' . $layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = VIEW_PATH . '/' . $template . '.php';
        if (!preg_match('#^[a-z0-9_/-]+$#', $template) || !is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
