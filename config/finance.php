<?php

return [
    'seed_workbook' => env('FINANCE_SEED_WORKBOOK'),
    'seed_admin_id' => env('FINANCE_SEED_ADMIN_ID'),
    'seed_received_balances' => env('FINANCE_SEED_RECEIVED_BALANCES', false),
    'seed_opening_date' => env('FINANCE_SEED_OPENING_DATE'),
    'seed_verification_note' => env('FINANCE_SEED_VERIFICATION_NOTE'),
    'seed_fully_paid_references' => array_values(array_filter(array_map('trim', explode(',', (string) env('FINANCE_SEED_FULLY_PAID_REFERENCES', ''))))),
    'seed_project_aliases' => ['ALIPayGate' => 'ALIPayGate'],
];
