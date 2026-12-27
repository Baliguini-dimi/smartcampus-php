<?php

/** What a school pays to use SmartCampus. Amounts in F CFA, before any tax. See docs/decisions/0003. */
return [
    // Who collects the money: jeko, paystack, or simulation without money. See docs/decisions/0004.
    'provider' => env('BILLING_PROVIDER', 'jeko'),

    'student_price' => 2500,
    // First paid year of a pilot school.
    'pilot_price' => 1500,
    // A smaller school pays for this number of students: 250 000 F at the normal price.
    'minimum_students' => 100,
    // Import of the students and training, on the first invoice only.
    'setup_fee' => 100000,

    'trial_days' => 30,
    // After the last day, before the school becomes read-only.
    'grace_days' => 7,
    // A new year can be ordered this many days before the end.
    'renewal_days' => 60,

    // Printed on invoices. Empty: the document says it has no accounting value.
    'issuer' => [
        'name' => null,
        'address' => null,
        'registration' => null,
        'contact' => null,
    ],
];
