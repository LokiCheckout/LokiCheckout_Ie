<?php
declare(strict_types=1);

namespace LokiCheckout\Ie\Test\Integration\Layout;

use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Core\ViewModel\CheckoutState;
use LokiCheckout\Ie\Test\Integration\ObjectManagerTrait;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class IrishAddressFieldsTest extends TestCase
{
    use ObjectManagerTrait;

    private const EIRCODE_MASK = 'a** ****';

    public function testIrishFieldsForBothAddresses(): void
    {
        $layout = $this->getLayout('IE', 'IE');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertIrishFields($layout, $addressType);
        }
    }

    public function testMixedCountriesWithIrishBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'IE');
        $this->assertIrishFields($layout, 'billing');
        $this->assertNotIrishFields($layout, 'shipping');
    }

    public function testMixedCountriesWithIrishShippingAddress(): void
    {
        $layout = $this->getLayout('IE', 'DE');
        $this->assertIrishFields($layout, 'shipping');
        $this->assertNotIrishFields($layout, 'billing');
    }

    private function assertIrishFields(LayoutInterface $layout, string $addressType): void
    {
        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('Eircode', (string)$postcode->getFieldLabel());
        $this->assertEquals('D02 AF30', (string)$postcode->getPlaceholder());
        $this->assertEquals(self::EIRCODE_MASK, $postcode->getFieldAttributes()['x-mask'] ?? null);
        $this->assertEquals('County', (string)$this->getBlock($layout, $addressType, 'region')->getFieldLabel());
    }

    private function assertNotIrishFields(LayoutInterface $layout, string $addressType): void
    {
        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('Eircode', (string)$postcode->getFieldLabel());
        $this->assertNotEquals(self::EIRCODE_MASK, $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        $this->assertInstanceOf(DataObject::class, $fixture);

        $cart = $this->get(CartRepositoryInterface::class)->get((int)$fixture->getId());
        $this->assertInstanceOf(Quote::class, $cart);
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $quoteId = $cart->getId();
        $this->assertIsNumeric($quoteId);
        $checkoutState->setQuoteId((int)$quoteId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        return $this->get(LayoutLoader::class)->load(['checkout_index_index'], [], true);
    }
}
