<?php declare(strict_types=1);

namespace LokiCheckout\Ie\Test\Integration\Validator;

use Laminas\Http\Headers;
use Loki\Components\Component\ComponentInterface;
use Loki\Components\Component\ComponentRegistry;
use Loki\Components\Util\Controller\LayoutLoader;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use Loki\Components\Validator\Validator;
use LokiCheckout\Ie\Test\Integration\CheckoutCartTrait;
use Magento\Framework\App\Request\Http;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[
    DbIsolation(true),
    AppArea('frontend'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
]
final class IrishPostcodeComponentTest extends TestCase
{
    use CheckoutCartTrait;

    private Quote $cart;
    private LayoutInterface $layout;

    private const ERROR = 'needs to be in the format "A65 F4E2"';

    private const BLOCK_NAMES = [
        'loki-checkout.shipping.address.postcode',
        'loki-checkout.billing.address.postcode',
    ];

    protected function setUp(): void
    {
        $this->cart = $this->prepareCart('IE', 'IE');
        $this->layout = $this->get(LayoutLoader::class)->load(['checkout_index_index'], [], true);
        $headers = $this->get(Http::class)->getHeaders();
        $this->assertInstanceOf(Headers::class, $headers);
        $headers->addHeaderLine('X-Alpine-Request', '1');
    }

    public function testPostcodeValidatorAndFilterAreAppliedToBothPostcodeComponents(): void
    {
        $validator = $this->get(Validator::class);

        foreach (self::BLOCK_NAMES as $blockName) {
            $component = $this->getComponent($blockName);
            $this->assertContains('postcode', $component->getValidators(), $blockName);
            $this->assertContains('uppercase', $component->getFilters(), $blockName);
            foreach (['D6W XY12', 'D6WXY12', 'A65 F4E2', 'D02 AF30'] as $value) {
                $this->assertTrue($validator->validate($component, $value), "$blockName: $value");
                $this->assertEmpty($component->getLocalMessageRegistry()->getMessages());
            }

            foreach (['B12 3456', 'D6X XY12', 'D02 AF3', '<b>D02</b>'] as $value) {
                $component->getLocalMessageRegistry()->clearMessages();
                $this->assertFalse($validator->validate($component, $value), "$blockName: $value");
                $this->assertPostcodeError($component);
            }
        }
    }

    public function testLowercaseD6wEircodeIsSavedUppercase(): void
    {
        $component = $this->getComponent(self::BLOCK_NAMES[0]);
        $this->get(RepositoryDispatcher::class)->dispatch($component, 'd6w xy12');
        $this->assertSame('D6W XY12', $this->cart->getShippingAddress()->getPostcode());
    }

    public function testInvalidEircodeIsNotSaved(): void
    {
        $component = $this->getComponent(self::BLOCK_NAMES[0]);
        $this->get(RepositoryDispatcher::class)->dispatch($component, 'B12 3456');
        $this->assertNotSame('B12 3456', $this->cart->getShippingAddress()->getPostcode());
        $this->assertPostcodeError($component);
    }

    private function getComponent(string $blockName): ComponentInterface
    {
        $block = $this->layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $this->get(ComponentRegistry::class)->getComponentFromBlock($block);
    }

    private function assertPostcodeError(ComponentInterface $component): void
    {
        $texts = [];
        foreach ($component->getLocalMessageRegistry()->getMessages() as $message) {
            $texts[] = (string)$message->getText();
        }

        $this->assertStringContainsString(self::ERROR, implode("\n", $texts));
    }
}
