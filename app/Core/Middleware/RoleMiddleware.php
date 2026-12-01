<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\View;

class RoleMiddleware
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles)
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function handle(): void
    {
        if (!Auth::check()) {
            http_response_code(401);
            header('Location: /login');
            exit;
        }

        if (!Auth::hasRole($this->allowedRoles)) {
            http_response_code(403);
            $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
                || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Access denied. Insufficient role permissions.',
                    'data' => (object) [],
                ]);
                exit;
            }

            echo View::render('errors/403', [
                'title' => '403 Forbidden',
                'message' => 'You do not have permission to access this section.',
                'currentUser' => Auth::user(),
                'flashes' => Auth::consumeFlashes(),
            ], 'app');
            exit;
        }
    }
}
