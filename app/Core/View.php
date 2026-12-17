<?php
declare(strict_types=1);
namespace App\Core;

/** Renders PHP templates from resources/views inside a layout. Contains no business logic. */
final class View
{
    private ?string $layout = null;
    private array $layoutData = [];

    public function render(string $template, array $data = []): string
    {
        $this->layout = 'layouts/main';
        $this->layoutData = [];
        $content = $this->capture($template, $data);
        $layout = $this->layout;
        $layoutData = $this->layoutData + $data;
        return $layout ? $this->capture($layout, $layoutData + ['content' => $content]) : $content;
    }

    /** Called by templates: choose the layout and pass layout variables (title, nav…). */
    public function layout(string $name, array $data = []): void
    {
        $this->layout = $name === '' ? null : 'layouts/' . $name;
        $this->layoutData = $data;
    }

    public function partial(string $name, array $data = []): void
    {
        echo $this->capture('components/' . $name, $data);
    }

    private function capture(string $template, array $data): string
    {
        $file = BASE_PATH . '/resources/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $t) {
            ob_end_clean();
            throw $t;
        }
        return (string)ob_get_clean();
    }
}
