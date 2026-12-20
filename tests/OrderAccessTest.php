<?php
declare(strict_types=1);

require_once __DIR__ . '/part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../src/order-detail.php';

// 注文確認ページ（public/order.php）と同じ順に、loadOrderDetail → orderConfirmation → orderNoteHtml をたどる。
final class OrderAccessTest extends WorkshopOrderTestCase
{
    private const MEMBER_A = ['id' => 1, 'name' => '会員A', 'email' => 'member-a@example.test'];
    private const MEMBER_B = ['id' => 2, 'name' => '会員B', 'email' => 'member-b@example.test'];

    private function open(array $member, int $orderId): ?array
    {
        $order = loadOrderDetail($member, $orderId);
        return $order === null ? null : orderConfirmation($member['id'], $order);
    }

    public function testSampleOrderOpensOnlyForItsOwner(): void
    {
        // 見本注文 #2 は会員Bのもの。テストの注文テーブルは空なので、見本の控えが使われる。
        $own = $this->open(self::MEMBER_B, 2);
        self::assertNotNull($own);
        self::assertSame(2, $own['order']['member_id']);

        self::assertNull($this->open(self::MEMBER_A, 2), '他人の見本注文');
        self::assertNull(loadOrderDetail(self::MEMBER_A, 2), '他人の見本注文の住所やメモを読み込まない');
    }

    public function testNewOrderOpensOnlyForItsOwner(): void
    {
        $order = $this->placeOrder([1 => 1]);
        $id = (int) $order['id'];

        self::assertNotNull($this->open(self::MEMBER_A, $id));
        self::assertNull($this->open(self::MEMBER_B, $id), '他人の新しい注文');
        self::assertNull(orderConfirmation(2, $order), '持ち主でない会員には確認内容を返さない');
    }

    public function testNewOrderWithoutNoteIsNotFilledWithSampleNote(): void
    {
        // 空の注文テーブルなので、会員Aの最初の注文は見本と同じ #1、会員Bの次の注文は #2 になる。
        $first = $this->placeOrder([1 => 1]);
        self::assertSame(1, (int) $first['id']);
        self::assertSame('', $this->open(self::MEMBER_A, 1)['delivery_note'], '見本 #1 のメモに差し替えない');

        $key = bin2hex(random_bytes(16));
        $second = createOrder(2, [1 => 1], $key, cartSignature(cartRows([1 => 1])), '架空のお届け先', '', '');
        self::assertSame(2, $second);
        self::assertSame('', $this->open(self::MEMBER_B, 2)['delivery_note'], '見本 #2 のメモに差し替えない');
    }

    public function testSampleNoteTagsAreShownAsText(): void
    {
        $confirmation = $this->open(self::MEMBER_B, 2);

        self::assertSame(
            '&lt;b&gt;不在時は宅配ボックスへ&lt;/b&gt;',
            orderNoteHtml($confirmation['delivery_note']),
        );
    }

    public function testNewOrderNoteTagsAreShownAsText(): void
    {
        $note = '<script>alert(1)</script><b>置き配</b> &amp; "玄関"';
        $key = bin2hex(random_bytes(16));
        $id = createOrder(1, [1 => 1], $key, cartSignature(cartRows([1 => 1])), '架空のお届け先', '', $note);
        $confirmation = $this->open(self::MEMBER_A, $id);

        self::assertSame($note, $confirmation['delivery_note']);
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;&lt;b&gt;置き配&lt;/b&gt; &amp;amp; &quot;玄関&quot;',
            orderNoteHtml($confirmation['delivery_note']),
        );
    }
}
