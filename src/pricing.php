<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

// のし付きギフト包装は1注文につき1回。中身が食品でも包装は税率10%（税抜300円）。
function giftWrapFee(bool $giftWrap): int
{
    return $giftWrap ? unitPrice(300, '雑貨') : 0;
}

// 年末クーポン。お酒を除いた商品の税込合計の10%（1円未満切り捨て）。送料・包装料は値引きしない。
const SANUKI_COUPON = 'SANUKI10';

function couponDiscount(array $rows, string $coupon): int
{
    if ($coupon === '') {
        return 0;
    }
    if ($coupon !== SANUKI_COUPON) {
        throw new DomainException('クーポンコードを確認してください。');
    }
    $eligible = 0;
    foreach ($rows as $row) {
        if ($row['tax_class'] !== 'お酒') {
            $eligible += $row['unit'] * $row['quantity'];
        }
    }
    return intdiv($eligible, 10);
}

// クール便。冷蔵の商品が1点でもあれば1注文につき税込330円（税抜300円、税率10%）。通常の送料が無料でもかかる。
function coolDeliveryFee(array $rows): int
{
    foreach ($rows as $row) {
        if ((int) $row['chilled'] === 1) {
            return unitPrice(300, '雑貨');
        }
    }
    return 0;
}
