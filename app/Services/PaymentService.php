<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\View;
use DomainException;
use PDO;
use RuntimeException;

class PaymentService
{
    public const ALLOWED_MODES = ['Cash', 'UPI', 'Cheque', 'Bank Transfer'];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    public function recordPayment(
        int $actorId,
        string $actorRole,
        int $retailerId,
        ?int $orderId,
        float $amount,
        string $paymentMode,
        string $referenceNo,
        ?string $notes = null
    ): array {
        if (!in_array($paymentMode, self::ALLOWED_MODES, true)) {
            throw new DomainException('Invalid payment mode selected.');
        }

        $amountPaise = (int) round($amount * 100);
        if ($amountPaise <= 0) {
            throw new DomainException('Payment amount must be greater than zero.');
        }

        $this->db->beginTransaction();

        try {
            // 1. Lock retailer row
            $rStmt = $this->db->prepare('SELECT * FROM retailers WHERE id = ? FOR UPDATE');
            $rStmt->execute([$retailerId]);
            $retailer = $rStmt->fetch();

            if (!$retailer) {
                throw new DomainException('Retailer not found.');
            }

            if ($actorRole === 'sales_rep' && (int) $retailer['assigned_sales_rep_id'] !== $actorId) {
                throw new RuntimeException('FORBIDDEN: You can only record payments for your assigned retailers.');
            }

            $exposurePaise = (int) round((float) $retailer['current_exposure'] * 100);
            if ($amountPaise > $exposurePaise) {
                throw new DomainException(sprintf(
                    'Payment amount %s exceeds current outstanding exposure %s. Exposure cannot become negative.',
                    View::money($amountPaise / 100),
                    View::money($exposurePaise / 100)
                ));
            }

            $orderMarkedPaid = false;
            $linkedOrderNumber = null;

            // 2. Optional order association
            if ($orderId !== null && $orderId > 0) {
                $oStmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
                $oStmt->execute([$orderId]);
                $order = $oStmt->fetch();

                if (!$order || (int) $order['retailer_id'] !== $retailerId) {
                    throw new DomainException('Selected order does not belong to this retailer.');
                }

                if (!in_array($order['status'], ['CONFIRMED', 'DISPATCHED', 'DELIVERED/INVOICED'], true)) {
                    throw new DomainException("Payments can only be linked to CONFIRMED, DISPATCHED, or DELIVERED/INVOICED orders.");
                }

                $grandPaise = (int) round((float) $order['grand_total'] * 100);
                $paidPaise = (int) round((float) $order['paid_amount'] * 100);
                $remainingPaise = max(0, $grandPaise - $paidPaise);

                if ($amountPaise > $remainingPaise) {
                    throw new DomainException(sprintf(
                        'Payment %s exceeds remaining balance %s on order %s.',
                        View::money($amountPaise / 100),
                        View::money($remainingPaise / 100),
                        $order['order_number']
                    ));
                }

                $newPaidPaise = $paidPaise + $amountPaise;
                $newPaidStr = number_format($newPaidPaise / 100, 2, '.', '');
                $linkedOrderNumber = (string) $order['order_number'];

                if ($newPaidPaise >= $grandPaise) {
                    $this->db->prepare("UPDATE orders SET paid_amount = ?, status = 'PAID' WHERE id = ?")
                        ->execute([$newPaidStr, $orderId]);
                    $this->db->prepare(
                        "INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, note)
                         VALUES (?, ?, 'PAID', ?, ?)"
                    )->execute([
                        $orderId,
                        $order['status'],
                        $actorId,
                        "Order fully settled via {$paymentMode} ({$referenceNo}).",
                    ]);
                    $orderMarkedPaid = true;
                } else {
                    $this->db->prepare('UPDATE orders SET paid_amount = ? WHERE id = ?')
                        ->execute([$newPaidStr, $orderId]);
                }
            }

            $amountStr = number_format($amountPaise / 100, 2, '.', '');

            // 3. Insert CREDIT ledger entry
            $this->db->prepare(
                "INSERT INTO payment_ledgers (retailer_id, order_id, transaction_type, amount, payment_mode, reference_no, notes, created_by)
                 VALUES (?, ?, 'CREDIT', ?, ?, ?, ?, ?)"
            )->execute([
                $retailerId,
                ($orderId !== null && $orderId > 0) ? $orderId : null,
                $amountStr,
                $paymentMode,
                trim($referenceNo),
                $notes ? trim($notes) : ($linkedOrderNumber ? "Payment towards {$linkedOrderNumber}" : 'On-account payment collection'),
                $actorId,
            ]);

            // 4. Reduce current_exposure safely
            $newExposurePaise = $exposurePaise - $amountPaise;
            $newExposureStr = number_format($newExposurePaise / 100, 2, '.', '');
            $this->db->prepare('UPDATE retailers SET current_exposure = ? WHERE id = ?')
                ->execute([$newExposureStr, $retailerId]);

            $this->db->commit();

            $creditLimitPaise = (int) round((float) $retailer['credit_limit'] * 100);
            $newAvailable = max(0, ($creditLimitPaise - $newExposurePaise) / 100);

            return [
                'retailer_id' => $retailerId,
                'amount' => $amountPaise / 100,
                'new_exposure' => $newExposurePaise / 100,
                'available_credit' => $newAvailable,
                'order_marked_paid' => $orderMarkedPaid,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
