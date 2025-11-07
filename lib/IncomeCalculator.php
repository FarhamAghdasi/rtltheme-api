<?php
/**
 * =============================================================================
 * RTL-Theme API – Income Calculator
 * =============================================================================
 *
 * Calculates estimated author income based on product sales and price.
 * Assumes 50% commission model (author receives 50% of sale price).
 *
 * @package RTLThemeAPI
 * @author  Farham Aghdasi
 * @version 1.1
 */
class IncomeCalculator
{
    /**
     * Calculate total estimated income for an author across all products.
     *
     * @param array $products List of products with details
     * @return array Income summary
     */
    public static function calculateTotalIncome(array $products): array
    {
        $totalIncome = 0;
        $totalSales = 0;
        $calculatedProducts = 0;
        $productsWithPrice = 0;
        $productsWithSales = 0;

        foreach ($products as $product) {
            $sales = $product['details']['sales'] ?? 0;
            $price = $product['details']['price'] ?? 0;

            if ($price > 0) $productsWithPrice++;
            if ($sales > 0) $productsWithSales++;

            if ($price > 0 && $sales > 0) {
                $productIncome = ($sales * $price) / 2;
                $totalIncome += $productIncome;
                $totalSales += $sales;
                $calculatedProducts++;
            }
        }

        return [
            'total_income'             => $totalIncome,
            'total_income_formatted'   => number_format($totalIncome) . ' تومان',
            'total_sales'              => $totalSales,
            'calculated_products'      => $calculatedProducts,
            'total_products'           => count($products),
            'products_with_price'      => $productsWithPrice,
            'products_with_sales'      => $productsWithSales,
            'currency'                 => 'IRR',
            'calculation_note'         => '50% commission deducted - Only products with known price and sales counted'
        ];
    }

    /**
     * Calculate income for a single product.
     *
     * @param array $product Product with details
     * @return array Income breakdown
     */
    public static function calculateProductIncome(array $product): array
    {
        $sales = $product['details']['sales'] ?? 0;
        $price = $product['details']['price'] ?? 0;

        if ($price > 0 && $sales > 0) {
            $income = ($sales * $price) / 2;
            return [
                'income'             => $income,
                'income_formatted'   => number_format($income) . ' تومان',
                'sales'              => $sales,
                'price'              => $price
            ];
        }

        return [
            'income'             => 0,
            'income_formatted'   => '0 تومان',
            'sales'              => $sales,
            'price'              => $price
        ];
    }
}
?>