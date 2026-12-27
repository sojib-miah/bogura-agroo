<?php

return [
    // Values the admin can change from Settings; these are only the starting defaults.
    'defaults' => [
        'name' => 'Bogura Agroo',
        'tagline' => 'The whole haat, one street.',
        'notice' => '',
        'notice_link' => '',
        'phone' => '',
        'email' => '',
        'address' => 'Bogura, Bangladesh',
        'facebook' => '',
        'whatsapp' => '',
        'commission_rate' => 10,
        'vendor_auto_approve' => false,
        'product_auto_approve' => true,
        'cod_collector' => 'platform', // platform | seller
        'shipping_inside' => 60,
        'shipping_outside' => 120,
        'min_withdrawal' => 500,
        'pay_cod' => true,
        'pay_bkash' => '',
        'pay_nagad' => '',
        'pay_rocket' => '',
        'page_about' => '',
        'page_terms' => '',
        'page_privacy' => '',
        'page_returns' => '',
    ],

    'payment_methods' => ['cod' => 'Cash on delivery', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'],

    'payout_methods' => ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank account'],

    'units' => ['pcs', 'kg', 'gram', 'litre', 'ml', 'pack', 'box', 'dozen', 'pair', 'set', 'metre', 'feet', 'bag', 'bundle', 'service'],

    'districts' => [
        'Barishal' => ['Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur'],
        'Chattogram' => ['Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati'],
        'Dhaka' => ['Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail'],
        'Khulna' => ['Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira'],
        'Mymensingh' => ['Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur'],
        'Rajshahi' => ['Bogura', 'Chapai Nawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj'],
        'Rangpur' => ['Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon'],
        'Sylhet' => ['Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet'],
    ],
];
