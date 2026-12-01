<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    protected function render(string $template, array $data = [], ?string $layout = 'app'): void
    {
        $data['config'] = $this->config;
        $data['currentUser'] = Auth::user();
        $data['flashes'] = Auth::consumeFlashes();
        echo View::render($template, $data, $layout);
    }

    protected function json(bool $success, string $message, mixed $data = null, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data ?? (object) [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    protected function isAjax(): bool
    {
        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return strtolower($requestedWith) === 'xmlhttprequest'
            || str_contains($accept, 'application/json');
    }

    protected function abort403(string $message = 'You do not have permission to access this resource.'): void
    {
        http_response_code(403);
        if ($this->isAjax()) {
            $this->json(false, $message, null, 403);
            exit;
        }
        $this->render('errors/403', ['title' => '403 Forbidden', 'message' => $message], Auth::check() ? 'app' : 'guest');
        exit;
    }

    protected function abort404(string $message = 'The requested page or record was not found.'): void
    {
        http_response_code(404);
        if ($this->isAjax()) {
            $this->json(false, $message, null, 404);
            exit;
        }
        $this->render('errors/404', ['title' => '404 Not Found', 'message' => $message], Auth::check() ? 'app' : 'guest');
        exit;
    }

    protected function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $_POST;
    }
}
