<?php
namespace Response;

class HTMLRenderer implements HTTPRenderer
{
    private string $view;
    private array $data;

    /**
     * $view like 'page/register' => Views/page/register.php
     * $data variables extracted into the view scope.
     */
    public function __construct(string $view, array $data = [])
    {
        $this->view = $view;
        $this->data = $data;
    }

    /** Return response headers as an associative array */
    public function getFields(): array
    {
        return ['Content-Type' => 'text/html; charset=UTF-8'];
    }

    /** Return the HTML body as a string (what index.php will echo) */
    public function getContent(): string
    {
        // inline "data:text/html,..." shortcut (optional)
        if (str_starts_with($this->view, 'data:text/html,')) {
            return substr($this->view, strlen('data:text/html,'));
        }

        $viewPath = __DIR__ . '/../Views/' . str_replace(['.', '\\'], ['/', '/'], $this->view) . '.php';
        if (!is_file($viewPath)) {
            http_response_code(500);
            return "View not found: " . htmlspecialchars($viewPath, ENT_QUOTES, 'UTF-8');
        }

        extract($this->data, EXTR_SKIP);

        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /** Kept for compatibility if your front controller calls render() */
    public function render(): string
    {
        return $this->getContent();
    }
}

