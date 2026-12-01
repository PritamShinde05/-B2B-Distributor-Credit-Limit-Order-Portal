<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $val = (float) ($amount ?? 0);
        $negative = $val < 0;
        $val = abs($val);

        $formatted = number_format($val, 2, '.', '');
        [$intPart, $decPart] = explode('.', $formatted);

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $intFormatted = $rest . ',' . $lastThree;
        } else {
            $intFormatted = $intPart;
        }

        $prefix = ($negative ? '-' : '') . ($withSymbol ? '₹' : '');
        return $prefix . $intFormatted . '.' . $decPart;
    }

    public static function statusBadge(string $status): string
    {
        $map = [
            'DRAFT' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            'CONFIRMED' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'CREDIT_HOLD' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'REJECTED' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
            'DISPATCHED' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'DELIVERED/INVOICED' => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'PAID' => 'bg-success text-white',
            'CANCELLED' => 'bg-dark-subtle text-dark-emphasis border border-dark-subtle',
        ];
        $cls = $map[$status] ?? 'bg-secondary text-white';
        return '<span class="badge ' . $cls . ' fw-semibold">' . self::e($status) . '</span>';
    }

    public static function tierBadge(string $tier): string
    {
        $map = [
            'gold' => 'bg-warning text-dark',
            'silver' => 'bg-secondary text-white',
            'bronze' => 'bg-dark-subtle text-dark',
        ];
        $cls = $map[strtolower($tier)] ?? 'bg-light text-dark';
        return '<span class="badge ' . $cls . ' text-uppercase">' . self::e($tier) . '</span>';
    }

    public static function render(string $template, array $data = [], ?string $layout = 'app'): string
    {
        $viewsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views';
        $templatePath = $viewsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';

        if (!is_file($templatePath)) {
            throw new RuntimeException("View not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutPath = $viewsRoot . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $layout . '.php';
        if (!is_file($layoutPath)) {
            throw new RuntimeException("Layout not found: {$layout}");
        }

        ob_start();
        require $layoutPath;
        return (string) ob_get_clean();
    }
}
