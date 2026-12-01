<?php

use App\Core\View;

if (!empty($meta) && ($meta['total_pages'] ?? 1) > 1):
    $currentPage = (int) $meta['page'];
    $totalPages = (int) $meta['total_pages'];
    $queryParams = $_GET;
?>
<nav aria-label="Page navigation" class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="text-muted small">
        Showing page <strong><?= $currentPage ?></strong> of <strong><?= $totalPages ?></strong>
        (<?= (int) $meta['total'] ?> records)
    </div>
    <ul class="pagination pagination-sm mb-0">
        <?php
        $buildUrl = static function (int $p) use ($queryParams): string {
            $queryParams['page'] = $p;
            return '?' . http_build_query($queryParams);
        };
        ?>
        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= View::e($buildUrl(max(1, $currentPage - 1))) ?>">Previous</a>
        </li>
        <?php
        $start = max(1, $currentPage - 2);
        $end = min($totalPages, $currentPage + 2);
        for ($p = $start; $p <= $end; $p++): ?>
            <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                <a class="page-link" href="<?= View::e($buildUrl($p)) ?>"><?= $p ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= View::e($buildUrl(min($totalPages, $currentPage + 1))) ?>">Next</a>
        </li>
    </ul>
</nav>
<?php endif; ?>
