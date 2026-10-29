<?php

namespace App\Services\Billing;

use Stripe\Checkout\Session;
use Stripe\Stripe;

/**
 * نقطة اتصال وحيدة مع Stripe Checkout. منفصلة عشان الاختبارات تقدر تفحص الباراميترز
 * اللي بنبعتها (التجربة المجانية، العميل...) بدون ما تتصل بـ Stripe فعلياً.
 */
class StripeCheckoutGateway
{
    /**
     * @return string رابط صفحة الدفع
     *
     * @throws \Stripe\Exception\ApiErrorException
     */
    public function createSubscriptionSession(array $params): string
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        return Session::create($params)->url;
    }
}