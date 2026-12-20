<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    // 注文（見本注文を含む）を開けるのは、その注文の会員本人だけ。
    if ($viewerId < 1 || (int) ($order['member_id'] ?? 0) !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        'total' => $order['subtotal'] - ($order['discount'] ?? 0) + $order['shipping'] + ($order['cool_fee'] ?? 0) + ($order['gift_fee'] ?? 0),
        'delivery_note' => $order['note'],
    ];
}
