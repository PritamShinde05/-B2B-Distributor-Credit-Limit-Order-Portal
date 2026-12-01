<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Csrf;

class CsrfMiddleware
{
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Csrf::validateFromRequest()) {
            http_response_code(419);
            $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
                || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Security token mismatch or session expired. Please refresh and try again.',
                    'data' => (object) [],
                ]);
                exit;
            }

            Auth::flash('danger', 'Invalid or expired security token (CSRF). Please try submitting the form again.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '/login';
            $parsed = parse_url($referer, PHP_URL_PATH) ?: '/login';
            header('Location: ' . $parsed);
            exit;
        }
    }
}
