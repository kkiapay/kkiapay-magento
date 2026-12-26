/*browser:true*/
/*global define*/
define(
    [
        'Magento_Checkout/js/view/payment/default',
        'Magento_Checkout/js/model/quote',
        'Magento_Checkout/js/model/full-screen-loader'
    ],
    function (Component, quote, fullScreenLoader) {
        'use strict';

        return Component.extend({
            defaults: {
                template: 'Magento_KkiapayPaymentGateway/payment/form',
                transactionId: ''
            },

            initObservable: function () {
                this._super().observe(['transactionId']);
                return this;
            },

            getCode: function () {
                return 'kkiapay_gateway';
            },

            /**
             * Only the transaction id is sent: the server verifies status, amount and
             * currency with the kkiapay status API before the order is accepted.
             */
            getData: function () {
                return {
                    'method': this.item.method,
                    'additional_data': {
                        'transaction_id': this.transactionId()
                    }
                };
            },

            openWidget: function (data, event) {
                var self = this,
                    config = window.checkoutConfig.payment.kkiapay_gateway || {},
                    totals = quote.totals(),
                    billing = quote.billingAddress() || {},
                    amount = totals ? Math.round(parseFloat(totals.grand_total)) : 0;

                if (event) {
                    event.preventDefault();
                }
                if (!this.validate() || !amount || typeof window.openKkiapayWidget !== 'function') {
                    return false;
                }

                if (!this.successListenerAdded) {
                    this.successListenerAdded = true;
                    window.addSuccessListener(function (response) {
                        if (!response || !response.transactionId || self.transactionId()) {
                            return;
                        }
                        self.transactionId(response.transactionId);
                        self.placeOrder();
                    });
                }

                window.openKkiapayWidget({
                    amount: amount,
                    key: config.publicKey,
                    sandbox: !!config.sandbox,
                    theme: config.theme || undefined,
                    name: [billing.firstname, billing.lastname].filter(Boolean).join(' '),
                    email: quote.guestEmail || (window.customerData && window.customerData.email) || '',
                    sdk: 'magento',
                    // Returned by the status API as "state" and checked by the server.
                    data: { sdk: 'magento', quote_id: config.quoteId }
                });

                return false;
            }
        });
    }
);
