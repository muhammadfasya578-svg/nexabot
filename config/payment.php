<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pending Transaction Expiration (Hours)
    |--------------------------------------------------------------------------
    */
    'pending_expiry_hours' => (int) env('PAYMENT_PENDING_EXPIRY_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Manual Bank & E-Wallet Accounts
    |--------------------------------------------------------------------------
    */
    'accounts' => array_values(array_filter([
        [
            'code' => env('PAYMENT_ACCOUNT_1_CODE', 'manual_seabank'),
            'name' => env('PAYMENT_ACCOUNT_1_NAME', 'Transfer Bank SeaBank (Manual)'),
            'bank_name' => env('PAYMENT_ACCOUNT_1_BANK', 'SeaBank'),
            'account_number' => env('PAYMENT_ACCOUNT_1_NUMBER', '9013 36566350'),
            'account_name' => env('PAYMENT_ACCOUNT_1_HOLDER', "Muhammad Fasya'a Khoirul Jamil"),
            'group' => 'Transfer Bank Manual',
            'fee' => 0,
            'active' => filter_var(env('PAYMENT_ACCOUNT_1_ACTIVE', true), FILTER_VALIDATE_BOOLEAN),
        ],
        [
            'code' => env('PAYMENT_ACCOUNT_2_CODE', 'manual_dana'),
            'name' => env('PAYMENT_ACCOUNT_2_NAME', 'E-Wallet DANA (Manual)'),
            'bank_name' => env('PAYMENT_ACCOUNT_2_BANK', 'DANA'),
            'account_number' => env('PAYMENT_ACCOUNT_2_NUMBER', '089605309300'),
            'account_name' => env('PAYMENT_ACCOUNT_2_HOLDER', "Muhammad Fasya'a Khoirul Jamil"),
            'group' => 'E-Wallet Manual',
            'fee' => 0,
            'active' => filter_var(env('PAYMENT_ACCOUNT_2_ACTIVE', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ], fn (array $account) => !empty($account['active']) && !empty($account['code']) && !empty($account['account_number']))),
];
