<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Gateway\Response;

use Magento\KkiapayPaymentGateway\Gateway\Request\VerifyRequest;
use Magento\Payment\Gateway\Data\PaymentDataObjectInterface;
use Magento\Payment\Gateway\Response\HandlerInterface;

/**
 * Stores the verified kkiapay transaction id on the payment (also used for replay detection).
 */
class TxnIdHandler implements HandlerInterface
{
    public function handle(array $handlingSubject, array $response)
    {
        if (!isset($handlingSubject['payment']) || !$handlingSubject['payment'] instanceof PaymentDataObjectInterface) {
            throw new \InvalidArgumentException('Payment data object should be provided');
        }

        $payment = $handlingSubject['payment']->getPayment();
        $payment->setTransactionId($response[VerifyRequest::TRANSACTION_ID]);
        $payment->setIsTransactionClosed(true);
    }
}
