<?php

namespace App\Services;

class PricingCalculatorService
{
    /**
     * Calculate exact financial breakdown on the server side.
     *
     * @param  array<int, array{line_total: float}>  $calculatedLines
     * @return array<string, float>
     */
    public function calculate(array $calculatedLines, float $tipAmount = 0.00, float $discountAmount = 0.00): array
    {
        $subtotal = round(
            array_reduce($calculatedLines, fn (float $sum, array $line) => $sum + $line['line_total'], 0.0),
            2
        );

        $serviceChargeRate = (float) config('ird.service_charge_rate', 10.00);
        $taxRate = (float) config('ird.tax_rate', 5.00);
        $deliveryFee = (float) config('ird.delivery_fee', 0.00);

        $taxableBase = max(0.0, $subtotal - $discountAmount);
        $serviceChargeAmount = round($taxableBase * ($serviceChargeRate / 100), 2);
        $taxAmount = round(($taxableBase + $serviceChargeAmount) * ($taxRate / 100), 2);
        $totalAmount = round($taxableBase + $serviceChargeAmount + $taxAmount + $deliveryFee + $tipAmount, 2);

        return [
            'subtotal' => $subtotal,
            'service_charge_rate' => $serviceChargeRate,
            'service_charge_amount' => $serviceChargeAmount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'delivery_fee' => $deliveryFee,
            'tip_amount' => round($tipAmount, 2),
            'discount_amount' => round($discountAmount, 2),
            'total_amount' => $totalAmount,
        ];
    }
}
