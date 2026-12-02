<?php
/**
 * kkiapay - Magento 2 payment gateway
 */
namespace Magento\KkiapayPaymentGateway\Gateway\Http\Client;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\KkiapayPaymentGateway\Gateway\Request\VerifyRequest;
use Magento\KkiapayPaymentGateway\Model\Adminhtml\Source\Environment;
use Magento\Payment\Gateway\ConfigInterface;
use Magento\Payment\Gateway\Http\ClientInterface;
use Magento\Payment\Gateway\Http\TransferInterface;
use Magento\Payment\Model\Method\Logger;

/**
 * Calls POST /api/v1/transactions/status with the merchant private key and secret.
 */
class KkiapayClient implements ClientInterface
{
    public const BASE_URL = 'https://api.kkiapay.me';
    public const SANDBOX_URL = 'https://api-sandbox.kkiapay.me';

    /** Key of the decoded API answer in the response array (null when unreachable). */
    public const API_RESPONSE = 'api_response';

    private $config;
    private $encryptor;
    private $curlFactory;
    private $logger;

    public function __construct(
        ConfigInterface $config,
        EncryptorInterface $encryptor,
        CurlFactory $curlFactory,
        Logger $logger
    ) {
        $this->config = $config;
        $this->encryptor = $encryptor;
        $this->curlFactory = $curlFactory;
        $this->logger = $logger;
    }

    public function placeRequest(TransferInterface $transferObject)
    {
        $request = $transferObject->getBody();
        $storeId = isset($request[VerifyRequest::STORE_ID]) ? (int) $request[VerifyRequest::STORE_ID] : null;
        $transactionId = (string) ($request[VerifyRequest::TRANSACTION_ID] ?? '');

        $response = $request;
        $response[self::API_RESPONSE] = null;

        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $transactionId)) {
            return $response;
        }

        $sandbox = $this->config->getValue('environment', $storeId) !== Environment::ENVIRONMENT_PRODUCTION;
        $url = ($sandbox ? self::SANDBOX_URL : self::BASE_URL) . '/api/v1/transactions/status';

        try {
            $curl = $this->curlFactory->create();
            $curl->setTimeout(20);
            $curl->setHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-API-KEY' => (string) $this->config->getValue('public_key', $storeId),
                'X-PRIVATE-KEY' => $this->encryptor->decrypt((string) $this->config->getValue('private_key', $storeId)),
                'X-SECRET-KEY' => $this->encryptor->decrypt((string) $this->config->getValue('secret_key', $storeId)),
            ]);
            $curl->post($url, json_encode(['transactionId' => $transactionId]));

            if ($curl->getStatus() >= 200 && $curl->getStatus() < 300) {
                $decoded = json_decode($curl->getBody(), true);
                $response[self::API_RESPONSE] = is_array($decoded) ? $decoded : null;
            }
        } catch (\Exception $e) {
            $this->logger->debug(['kkiapay_error' => $e->getMessage()]);
        }

        $this->logger->debug(['request' => [VerifyRequest::TRANSACTION_ID => $transactionId], 'response' => $response[self::API_RESPONSE]]);

        return $response;
    }
}
