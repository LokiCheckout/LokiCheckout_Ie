<?php
declare(strict_types=1);

namespace LokiCheckout\Ie\Test\Integration;

use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;

trait CheckoutCartTrait
{
    use ObjectManagerTrait;

    private function prepareCart(string $shippingCountryId, string $billingCountryId): Quote
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        $this->assertInstanceOf(Quote::class, $fixture);
        $quoteId = $fixture->getId();
        $this->assertIsNumeric($quoteId);

        $cart = $this->get(CartRepositoryInterface::class)->get((int)$quoteId);
        $this->assertInstanceOf(Quote::class, $cart);
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $checkoutState->setQuoteId((int)$quoteId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        return $cart;
    }
}
