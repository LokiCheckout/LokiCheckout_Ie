<?php declare(strict_types=1);

namespace LokiCheckout\Ie\Test\Integration\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Util\Controller\RepositoryDispatcher;
use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

#[
    DbIsolation(true),
    AppArea('frontend'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
]
final class IrishPostcodeComponentTest extends LokiCheckoutTestCase
{
    private const ERROR = 'needs to be in the format "A65 F4E2"';

    private const BLOCK_NAMES = [
        'loki-checkout.shipping.address.postcode',
        'loki-checkout.billing.address.postcode',
    ];

    public function testPostcodeValidatorAndFilterAreAppliedToBothPostcodeComponents(): void
    {
        $this->setCountries('IE', 'IE');

        foreach (self::BLOCK_NAMES as $blockName) {
            $component = $this->getCheckoutComponent($blockName);
            $this->assertComponentValidators(['postcode'], $component);
            $this->assertContains('uppercase', $component->getFilters(), $blockName);
            $this->assertComponentValidationCases($component, [
                ['D6W XY12', true, []],
                ['D6WXY12', true, []],
                ['A65 F4E2', true, []],
                ['D02 AF30', true, []],
                ['B12 3456', false, [self::ERROR]],
                ['D6X XY12', false, [self::ERROR]],
                ['D02 AF3', false, [self::ERROR]],
                ['<b>D02</b>', false, [self::ERROR]],
            ]);
        }
    }

    public function testLowercaseD6wEircodeIsSavedUppercase(): void
    {
        $this->setCountries('IE', 'IE');
        $component = $this->getCheckoutComponent(self::BLOCK_NAMES[0]);

        $this->postValue($component, 'd6w xy12');
        $this->assertSame('D6W XY12', $this->getQuote()->getShippingAddress()->getPostcode());
    }

    public function testInvalidEircodeIsNotSaved(): void
    {
        $this->setCountries('IE', 'IE');
        $component = $this->getCheckoutComponent(self::BLOCK_NAMES[0]);

        $this->postValue($component, 'B12 3456');
        $this->assertNotSame('B12 3456', $this->getQuote()->getShippingAddress()->getPostcode());
        $this->assertComponentHasError($component, self::ERROR);
    }

    private function setCountries(string $shippingCountryId, string $billingCountryId): void
    {
        $quote = $this->getCart();
        $quote->getShippingAddress()->setCountryId($shippingCountryId);
        $quote->getBillingAddress()->setCountryId($billingCountryId);
    }

    private function postValue(ComponentInterface $component, string $value): void
    {
        $this->setAsAjaxRequest();
        /** @var RepositoryDispatcher $repositoryDispatcher */
        $repositoryDispatcher = $this->getObjectManager()->get(RepositoryDispatcher::class);
        $repositoryDispatcher->dispatch($component, $value);
    }
}
