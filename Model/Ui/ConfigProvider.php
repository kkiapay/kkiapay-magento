<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Model\Ui;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session;
use Magento\KkiapayPaymentGateway\Model\Adminhtml\Source\Environment;
use Magento\Payment\Gateway\ConfigInterface;

/**
 * Only public values are exposed to the storefront.
 */
final class ConfigProvider implements ConfigProviderInterface
{
    const CODE = 'kkiapay_gateway';

    private $config;
    private $checkoutSession;

    public function __construct(ConfigInterface $config, Session $checkoutSession)
    {
        $this->config = $config;
        $this->checkoutSession = $checkoutSession;
    }

    public function getConfig()
    {
        return [
            'payment' => [
                self::CODE => [
                    'publicKey' => (string) $this->config->getValue('public_key'),
                    'sandbox' => $this->config->getValue('environment') !== Environment::ENVIRONMENT_PRODUCTION,
                    'theme' => (string) $this->config->getValue('theme'),
                    'quoteId' => (int) $this->checkoutSession->getQuoteId(),
                ],
            ],
        ];
    }
}
