<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Model\Ui;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\KkiapayPaymentGateway\Model\Adminhtml\Source\Environment;
use Magento\Payment\Gateway\ConfigInterface;

/**
 * Only public values are exposed to the storefront.
 */
final class ConfigProvider implements ConfigProviderInterface
{
    const CODE = 'kkiapay_gateway';

    private $config;

    public function __construct(ConfigInterface $config)
    {
        $this->config = $config;
    }

    public function getConfig()
    {
        return [
            'payment' => [
                self::CODE => [
                    'publicKey' => (string) $this->config->getValue('public_key'),
                    'sandbox' => $this->config->getValue('environment') !== Environment::ENVIRONMENT_PRODUCTION,
                    'theme' => (string) $this->config->getValue('theme'),
                ],
            ],
        ];
    }
}
