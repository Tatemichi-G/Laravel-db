<?php

return [
    'customers' => (int) env('DB_PRACTICE_CUSTOMERS', 10000),
    'products' => (int) env('DB_PRACTICE_PRODUCTS', 5000),
    'orders' => (int) env('DB_PRACTICE_ORDERS', 100000),
];
