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
