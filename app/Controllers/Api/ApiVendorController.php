<?php

namespace App\Controllers\Api;

use App\Models\Marketing;
use Throwable;

/**
 * Vendor API Controller for validating promotional discount coupons during booking checkout.
 *
 * Depends on: `App\Models\Marketing`, `App\Core\Classes\BaseController`.
 */
class ApiVendorController extends \App\Core\Classes\BaseController
{
    /**
     * Validates a promo code against a company's active coupons and calculates the discounted service price.
     *
     * @return void
     */
    public function validateCoupon(): void
    {
        $this->requireMethod('POST');

        $companyId = (int)(request()->post('company_id') ?? 0);
        $code = trim(request()->post('code') ?? '');
        $servicePrice = (float)(request()->post('service_price') ?? 0.0);

        if (!$companyId || !$code) {
            $this->jsonResponse(false, [], 'Neplatné vstupné dáta.', 400);
            return;
        }

        try {
            $result = Marketing::validateCoupon($companyId, $code, $servicePrice);
            if (!$result) {
                $this->jsonResponse(false, [], 'Neplatný zľavový kód.', 400);
                return;
            }
            $this->jsonResponse(true, $result);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 400);
        }
    }
}
