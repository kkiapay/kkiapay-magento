# kkiapay-magento

kkiapay payment gateway for Magento 2 (Mobile Money and bank cards, XOF).

## Installation

1. Copy this repository into `app/code/Magento/KkiapayPaymentGateway/` of your project.
2. Run `bin/magento setup:upgrade && bin/magento setup:di:compile && bin/magento cache:flush`.

## Configuration

*Stores > Configuration > Sales > Payment Methods > kkiapay Payment Gateway*

* **Environment**: Sandbox or Production
* **Public key**, **Private key**, **Secret**: from the kkiapay dashboard (Developers section).
  The private key and secret are stored encrypted and are only used server-side.
* Store currency: XOF

Use a Magento Open Source / Adobe Commerce 2.4.x release that still receives security patches.

## How payments are verified

The checkout opens the kkiapay widget and only sends the returned `transaction_id` with the order.
When the order is placed, the module calls `POST /api/v1/transactions/status` with the merchant keys
and accepts the payment only if the transaction is `SUCCESS`, has the same id, is in XOF, covers the
order grand total, and has never been used by another order. Otherwise the order is refused.

## Changelog

### 2.1.0
* Important update: security fixes and server-side payment verification with the kkiapay status API.
* The public key and environment come from the admin configuration.
* Removed unused sample classes.
