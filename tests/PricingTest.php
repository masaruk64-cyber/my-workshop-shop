<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/pricing.php';
use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase
{
    public function testFoodUnitPrice(): void
    {
        self::assertSame(1080, unitPrice(1000, '食品'));
    }

    public function testCraftUnitPrice(): void
    {
        self::assertSame(2750, unitPrice(2500, '雑貨'));
    }

    public function testRegularShipping(): void
    {
        self::assertSame(880, shippingFee(1080));
    }

    public function testCouponExcludesAlcoholAndRoundsDown(): void
    {
        $rows = [
            ['tax_class' => '食品', 'unit' => 1080, 'quantity' => 1],
            ['tax_class' => '雑貨', 'unit' => 2755, 'quantity' => 1],
            ['tax_class' => 'お酒', 'unit' => 2200, 'quantity' => 3],
        ];
        self::assertSame(383, couponDiscount($rows, 'SANUKI10'));
    }

    public function testCouponOnAlcoholOnlyIsZero(): void
    {
        self::assertSame(0, couponDiscount([['tax_class' => 'お酒', 'unit' => 2200, 'quantity' => 2]], 'SANUKI10'));
    }

    public function testNoCouponIsZero(): void
    {
        self::assertSame(0, couponDiscount([['tax_class' => '食品', 'unit' => 1080, 'quantity' => 1]], ''));
    }

    public function testUnknownCouponIsRejected(): void
    {
        $this->expectException(DomainException::class);
        couponDiscount([['tax_class' => '食品', 'unit' => 1080, 'quantity' => 1]], 'SANUKI20');
    }
}
