<?php
declare(strict_types=1);
require_once __DIR__ . '/../database/review-orders.php';

function loadOrderDetail(array $member, int $orderId): ?array
{
    $archive = workshopOrderArchive();
    $isWorkshopMember = ($archive['accounts'][$member['id']] ?? null) === $member['email'];
    $sample = $isWorkshopMember ? ($archive['orders'][$orderId] ?? null) : null;
    // 見本注文も、その見本の持ち主本人にだけ見せる。
    if ($sample !== null && $sample['member_id'] !== (int) $member['id']) {
        $sample = null;
    }

    // DBに保存された住所・メモ・明細は、ログイン中の本人の注文からのみ取得する。
    $order = query('SELECT * FROM orders WHERE id=? AND member_id=?', [$orderId, $member['id']])->fetch();
    if (!$order) {
        if ($sample === null) {
            return null;
        }
        return $sample;
    }

    // DBの注文は、保存されたメモをそのまま使う（番号が見本と重なっても見本のメモで置き換えない）。
    $order['customer'] = $member['name'];
    $order['items'] = query('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id', [$orderId])->fetchAll();
    return $order;
}

// 配送メモは、見本の注文も新しい注文も、入力されたとおりの文字として表示する。
// タグや文字参照を解釈しない。
function orderNoteHtml(string $note): string
{
    return htmlspecialchars($note, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
