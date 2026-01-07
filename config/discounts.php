<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stacking Order
    |--------------------------------------------------------------------------
    |
    | Define whether discounts are applied by 'priority' (defined in DB)
    | or by 'value' (highest discount first).
    | Supported: 'priority', 'value_desc', 'value_asc'
    |
    */
    'stacking_order' => 'priority',

    /*
    |--------------------------------------------------------------------------
    | Max Percentage Cap
    |--------------------------------------------------------------------------
    |
    | The maximum total percentage discount that can be applied to an item/order.
    | Set to 100 for no cap.
    |
    */
    'max_percentage_cap' => 100,

    /*
    |--------------------------------------------------------------------------
    | Rounding
    |--------------------------------------------------------------------------
    |
    | The number of decimal places to round the discounted amount to.
    |
    */
    'rounding' => 2,
];
