<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;
use DomainException;
use PDO;

class InvoiceService
{
    private PDO $db;
    private array $config;

    public function __construct(array $config, ?PDO $db = null)
    {
        $this->config = $config;
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Generates (or returns existing) GST invoice DB record and PDF file for an eligible order.
     */
    public function getOrGenerateForOrder(int $orderId, int $actorId): array
    {
        $existingStmt = $this->db->prepare('SELECT * FROM invoices WHERE order_id = ? LIMIT 1');
        $existingStmt->execute([$orderId]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $fullPath = $this->resolveSafePdfPath((string) $existing['pdf_path']);
            if (!is_file($fullPath)) {
                $this->renderAndSavePdf($orderId, $existing, $fullPath);
            }
            $existing['full_path'] = $fullPath;
            return $existing;
        }

        $this->db->beginTransaction();

        try {
            $orderStmt = $this->db->prepare(
                'SELECT o.*, r.state AS retailer_state
                 FROM orders o
                 JOIN retailers r ON r.id = o.retailer_id
                 WHERE o.id = ?
                 FOR UPDATE'
            );
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                throw new DomainException('Order not found.');
            }

            if (!in_array($order['status'], ['DISPATCHED', 'DELIVERED/INVOICED', 'PAID'], true)) {
                throw new DomainException('GST Invoice can only be generated for DISPATCHED, DELIVERED/INVOICED, or PAID orders.');
            }

            // Re-check inside lock in case a parallel request created it
            $existingStmt->execute([$orderId]);
            $existing = $existingStmt->fetch();
            if ($existing) {
                $this->db->commit();
                $fullPath = $this->resolveSafePdfPath((string) $existing['pdf_path']);
                if (!is_file($fullPath)) {
                    $this->renderAndSavePdf($orderId, $existing, $fullPath);
                }
                $existing['full_path'] = $fullPath;
                return $existing;
            }

            $fy = $this->currentFinancialYear();
            $seqStmt = $this->db->prepare(
                'SELECT COALESCE(MAX(seq_no), 0) FROM invoices WHERE financial_year = ? FOR UPDATE'
            );
            $seqStmt->execute([$fy]);
            $nextSeq = (int) $seqStmt->fetchColumn() + 1;

            $invoiceNumber = sprintf('INV/%s/%04d', $fy, $nextSeq);
            $relativePath = sprintf('storage/invoices/INV_%s_%04d.pdf', $fy, $nextSeq);

            $taxPaise = (int) round((float) $order['tax_total'] * 100);
            $sellerState = strtolower(trim((string) ($this->config['seller']['state'] ?? 'Maharashtra')));
            $buyerState = strtolower(trim((string) $order['retailer_state']));
            $isIntraState = ($sellerState === $buyerState);

            if ($isIntraState) {
                $cgstPaise = (int) ceil($taxPaise / 2);
                $sgstPaise = $taxPaise - $cgstPaise;
                $igstPaise = 0;
            } else {
                $cgstPaise = 0;
                $sgstPaise = 0;
                $igstPaise = $taxPaise;
            }

            $insertStmt = $this->db->prepare(
                'INSERT INTO invoices (invoice_number, financial_year, seq_no, order_id, invoice_date, taxable_total, cgst, sgst, igst, grand_total, pdf_path, generated_by)
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->execute([
                $invoiceNumber,
                $fy,
                $nextSeq,
                $orderId,
                $order['subtotal'],
                number_format($cgstPaise / 100, 2, '.', ''),
                number_format($sgstPaise / 100, 2, '.', ''),
                number_format($igstPaise / 100, 2, '.', ''),
                $order['grand_total'],
                $relativePath,
                $actorId,
            ]);

            $invoiceId = (int) $this->db->lastInsertId();
            $this->db->commit();

            $fetch = $this->db->prepare('SELECT * FROM invoices WHERE id = ?');
            $fetch->execute([$invoiceId]);
            $invoice = $fetch->fetch();

            $fullPath = $this->resolveSafePdfPath((string) $invoice['pdf_path']);
            $this->renderAndSavePdf($orderId, $invoice, $fullPath);
            $invoice['full_path'] = $fullPath;

            return $invoice;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function renderAndSavePdf(int $orderId, array $invoice, string $fullPath): void
    {
        $orderStmt = $this->db->prepare(
            'SELECT o.*, r.shop_name, r.gst_number, r.tier, r.address AS retailer_address,
                    r.state AS retailer_state, r.phone AS retailer_phone, u.name AS sales_rep_name
             FROM orders o
             JOIN retailers r ON r.id = o.retailer_id
             JOIN users u ON u.id = o.sales_rep_id
             WHERE o.id = ?'
        );
        $orderStmt->execute([$orderId]);
        $order = $orderStmt->fetch();

        $itemsStmt = $this->db->prepare(
            'SELECT oi.*, p.sku, p.name AS product_name, p.hsn_code
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC'
        );
        $itemsStmt->execute([$orderId]);
        $items = $itemsStmt->fetchAll();

        $seller = $this->config['seller'];
        $isIntraState = strtolower(trim((string) $seller['state'])) === strtolower(trim((string) $order['retailer_state']));
        $amountInWords = self::amountToIndianWords((float) $invoice['grand_total']);

        $html = View::render('invoices/pdf_template', [
            'invoice' => $invoice,
            'order' => $order,
            'items' => $items,
            'seller' => $seller,
            'isIntraState' => $isIntraState,
            'amountInWords' => $amountInWords,
        ], null);

        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        file_put_contents($fullPath, $dompdf->output());
    }

    private function resolveSafePdfPath(string $relativePath): string
    {
        $invoicesDir = realpath($this->config['app']['invoices_path'])
            ?: $this->config['app']['invoices_path'];
        if (!is_dir($invoicesDir)) {
            mkdir($invoicesDir, 0775, true);
            $invoicesDir = realpath($invoicesDir) ?: $invoicesDir;
        }
        $filename = basename($relativePath);
        return rtrim($invoicesDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    }

    private function currentFinancialYear(): string
    {
        $month = (int) date('n');
        $year = (int) date('Y');
        $startYear = ($month >= 4) ? $year : ($year - 1);
        $endShort = substr((string) ($startYear + 1), -2);
        return "{$startYear}-{$endShort}";
    }

    public static function amountToIndianWords(float $amount): string
    {
        $paiseTotal = (int) round($amount * 100);
        $rupees = intdiv($paiseTotal, 100);
        $paise = $paiseTotal % 100;

        $rupeeWords = ($rupees === 0) ? 'Zero' : self::convertIndianNumber($rupees);
        $result = 'Indian Rupees ' . $rupeeWords;
        if ($paise > 0) {
            $result .= ' and ' . self::convertIndianNumber($paise) . ' Paise';
        }
        return $result . ' Only';
    }

    private static function convertIndianNumber(int $number): string
    {
        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
            'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = static function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }
            $t = intdiv($n, 10);
            $o = $n % 10;
            return trim($tens[$t] . ' ' . $ones[$o]);
        };

        $parts = [];
        $crore = intdiv($number, 10000000);
        $number %= 10000000;
        $lakh = intdiv($number, 100000);
        $number %= 100000;
        $thousand = intdiv($number, 1000);
        $number %= 1000;
        $hundred = intdiv($number, 100);
        $remainder = $number % 100;

        if ($crore > 0) {
            $parts[] = self::convertIndianNumber($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $twoDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $twoDigits($thousand) . ' Thousand';
        }
        if ($hundred > 0) {
            $parts[] = $ones[$hundred] . ' Hundred';
        }
        if ($remainder > 0) {
            $parts[] = $twoDigits($remainder);
        }

        return implode(' ', $parts);
    }
}
