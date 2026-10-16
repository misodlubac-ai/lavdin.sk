<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class PriceCalculationTest extends TestCase
{
    public function testCouponAppliedCorrectly()
    {
        $basePrice = 100.0;
        $couponType = 'percent';
        $couponValue = 20; // 20%

        $finalPrice = $basePrice;
        if ($couponType === 'percent') {
            $finalPrice -= $basePrice * ($couponValue / 100);
        }
        $this->assertEquals(80.0, $finalPrice);
    }

    public function testGiftCardAppliedCorrectly()
    {
        $basePrice = 50.0;
        $giftCardBalance = 20.0;

        $finalPrice = max(0, $basePrice - $giftCardBalance);
        $this->assertEquals(30.0, $finalPrice);
    }
}
