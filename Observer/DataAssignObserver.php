<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Observer;

use Magento\Framework\Event\Observer;
use Magento\KkiapayPaymentGateway\Gateway\Request\VerifyRequest;
use Magento\Payment\Observer\AbstractDataAssignObserver;
use Magento\Quote\Api\Data\PaymentInterface;

/**
 * Copies the kkiapay transaction id sent by the checkout into the payment.
 */
class DataAssignObserver extends AbstractDataAssignObserver
{
    public function execute(Observer $observer)
    {
        $data = $this->readDataArgument($observer);
        $additionalData = $data->getData(PaymentInterface::KEY_ADDITIONAL_DATA);
        if (!is_array($additionalData) || !isset($additionalData[VerifyRequest::TRANSACTION_ID])) {
            return;
        }

        $transactionId = (string) $additionalData[VerifyRequest::TRANSACTION_ID];
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $transactionId)) {
            return;
        }

        $this->readPaymentModelArgument($observer)
            ->setAdditionalInformation(VerifyRequest::TRANSACTION_ID, $transactionId);
    }
}
