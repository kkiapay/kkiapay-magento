<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Gateway\Request;

use Magento\Payment\Gateway\Data\PaymentDataObjectInterface;
use Magento\Payment\Gateway\Request\BuilderInterface;

/**
 * Builds the server-side verification request: the transaction id sent by the widget
 * and what the order expects. Nothing here is trusted until the status API confirms it.
 */
class VerifyRequest implements BuilderInterface
{
    public const TRANSACTION_ID = 'transaction_id';
    public const EXPECTED_AMOUNT = 'expected_amount';
    public const CURRENCY = 'currency';
    public const STORE_ID = 'store_id';
    public const QUOTE_ID = 'quote_id';

    public function build(array $buildSubject)
    {
        if (!isset($buildSubject['payment']) || !$buildSubject['payment'] instanceof PaymentDataObjectInterface) {
            throw new \InvalidArgumentException('Payment data object should be provided');
        }

        $paymentDO = $buildSubject['payment'];
        $order = $paymentDO->getOrder();

        return [
            self::TRANSACTION_ID => (string) $paymentDO->getPayment()->getAdditionalInformation(self::TRANSACTION_ID),
            self::EXPECTED_AMOUNT => (float) $order->getGrandTotalAmount(),
            self::CURRENCY => (string) $order->getCurrencyCode(),
            self::STORE_ID => (int) $order->getStoreId(),
            self::QUOTE_ID => (int) $paymentDO->getPayment()->getOrder()->getQuoteId(),
        ];
    }
}
