<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;

class AuthMiddleware
{
    public function handle(): void
    {
        if (!Auth::check()) {
            $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
                || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

            if ($isAjax) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Authentication required. Please sign in again.',
                    'data' => (object) [],
                ]);
                exit;
            }

            Auth::flash('warning', 'Please sign in to continue.');
            header('Location: /login');
            exit;
        }
    }
}
