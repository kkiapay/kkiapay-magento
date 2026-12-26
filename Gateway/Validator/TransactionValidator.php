<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Gateway\Validator;

use Magento\KkiapayPaymentGateway\Gateway\Http\Client\KkiapayClient;
use Magento\KkiapayPaymentGateway\Gateway\Request\VerifyRequest;
use Magento\Payment\Gateway\Validator\AbstractValidator;
use Magento\Payment\Gateway\Validator\ResultInterfaceFactory;
use Magento\Sales\Model\ResourceModel\Order\Payment\Transaction\CollectionFactory as TransactionCollectionFactory;

/**
 * Accepts the payment only if kkiapay confirms a successful transaction with the same id,
 * in XOF, for at least the order amount and for this cart, and that transaction was never used by another order.
 */
class TransactionValidator extends AbstractValidator
{
    private $transactionCollectionFactory;

    public function __construct(
        ResultInterfaceFactory $resultFactory,
        TransactionCollectionFactory $transactionCollectionFactory
    ) {
        parent::__construct($resultFactory);
        $this->transactionCollectionFactory = $transactionCollectionFactory;
    }

    public function validate(array $validationSubject)
    {
        if (!isset($validationSubject['response']) || !is_array($validationSubject['response'])) {
            throw new \InvalidArgumentException('Response does not exist');
        }

        $response = $validationSubject['response'];
        $error = $this->findError($response);

        return $error === null
            ? $this->createResult(true, [])
            : $this->createResult(false, [__('kkiapay payment could not be verified (%1).', $error)]);
    }

    private function findError(array $response)
    {
        $transactionId = (string) ($response[VerifyRequest::TRANSACTION_ID] ?? '');
        $api = $response[KkiapayClient::API_RESPONSE] ?? null;

        if ($transactionId === '') {
            return 'missing transaction';
        }
        if (!is_array($api) || !isset($api['status'])) {
            return 'status unavailable';
        }
        if ($api['status'] !== 'SUCCESS') {
            return 'status ' . preg_replace('/[^A-Z_]/', '', (string) $api['status']);
        }
        if (isset($api['transactionId']) && (string) $api['transactionId'] !== $transactionId) {
            return 'transaction mismatch';
        }
        if (strtoupper((string) ($response[VerifyRequest::CURRENCY] ?? '')) !== 'XOF') {
            return 'unsupported currency';
        }
        if (!isset($api['amount']) || !is_numeric($api['amount'])
            || round((float) $api['amount']) < round((float) ($response[VerifyRequest::EXPECTED_AMOUNT] ?? INF))) {
            return 'amount mismatch';
        }
        // The widget "data" comes back as "state": the payment must have been made for this very cart.
        $state = $api['state'] ?? null;
        if (is_string($state)) {
            $state = json_decode($state, true);
        }
        $quoteId = (int) ($response[VerifyRequest::QUOTE_ID] ?? 0);
        if (!is_array($state) || ($state['sdk'] ?? '') !== 'magento'
            || $quoteId === 0 || (int) ($state['quote_id'] ?? 0) !== $quoteId) {
            return 'cart mismatch';
        }
        $used = $this->transactionCollectionFactory->create()
            ->addFieldToFilter('txn_id', $transactionId)
            ->getSize();
        if ($used > 0) {
            return 'transaction already used';
        }

        return null;
    }
}
