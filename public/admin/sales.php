<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
// 注文に保存した金額はすべて税込。住所・決済情報は集計にも画面にも使わない。
$rows = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS month,
            COUNT(*) AS orders,
            SUM(subtotal) AS subtotal,
            SUM(shipping) AS shipping,
            SUM(cool_fee) AS cool_fee,
            SUM(gift_fee) AS gift_fee,
            SUM(discount) AS discount
     FROM orders
     GROUP BY month
     ORDER BY month DESC",
)->fetchAll();
pageStart('月別売上');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>月別売上</h1>
<p>注文日ごとの集計です。金額はすべて税込です。</p>
<?php if (!$rows): ?>
<p>まだ注文がありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>月</th>
                <th>注文件数</th>
                <th>商品合計</th>
                <th>クーポン値引き合計</th>
                <th>送料合計</th>
                <th>クール便料金合計</th>
                <th>包装料合計</th>
                <th>お支払い合計</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <?php
            $subtotal = (int) $row['subtotal'];
            $shipping = (int) $row['shipping'];
            $coolFee = (int) $row['cool_fee'];
            $giftFee = (int) $row['gift_fee'];
            $discount = (int) $row['discount'];
            [$year, $month] = explode('-', $row['month']);
            ?>
            <tr>
                <td><?= h($year . '年' . (int) $month . '月') ?></td>
                <td><?= number_format((int) $row['orders']) ?>件</td>
                <td><?= yen($subtotal) ?></td>
                <td>-<?= yen($discount) ?></td>
                <td><?= yen($shipping) ?></td>
                <td><?= yen($coolFee) ?></td>
                <td><?= yen($giftFee) ?></td>
                <td><?= yen($subtotal - $discount + $shipping + $coolFee + $giftFee) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
