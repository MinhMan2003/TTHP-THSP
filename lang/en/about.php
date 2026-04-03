<?php

return [
    'meta_title' => 'About - Tuition Payment Portal',
    'hero' => [
        'eyebrow' => 'About the system',
        'title' => 'The tuition payment portal is built so parents, students, and school staff can all rely on one clear, understandable, and easy-to-verify data source.',
        'description' => 'This page introduces the system goals, operating flow, and support scope. The portal is designed to help users look up information quickly, verify details before paying, and come back to reconcile transactions whenever needed.',
        'lookup_button' => 'Tuition lookup',
        'support_button' => 'Contact support',
    ],
    'goal' => [
        'title' => 'Portal goals',
        'description' => 'Not only to collect payments, but also to help users understand the data before taking the next step.',
        'points' => [
            'Reduce confusion when checking balances and choosing the charge item to pay.',
            'Shorten the number of steps while still keeping enough information for review.',
            'Create one consistent flow across lookup, payment, transaction history, and receipts.',
        ],
    ],
    'highlights' => [
        [
            'icon' => 'fa-eye',
            'title' => 'Transparent information',
            'text' => 'Each profile clearly shows the amount due, amount paid, remaining balance, discounts, and due dates for easier parent review.',
        ],
        [
            'icon' => 'fa-route',
            'title' => 'A coherent flow',
            'text' => 'The system follows the exact order users need: lookup, profile review, item selection, payment, and history review.',
        ],
        [
            'icon' => 'fa-shield-halved',
            'title' => 'Easy to review later',
            'text' => 'Transaction history and digital receipts are stored so users can reconcile information with the school when needed.',
        ],
    ],
    'audience_section' => [
        'title' => 'Who is this system for?',
        'description' => 'Different user groups see the same data, but each can approach it in a simple and understandable way.',
    ],
    'audiences' => [
        'Parents who need to quickly check the tuition amount due for each student.',
        'Students with an assigned account who want to review tuition status, remaining balance, and payment history.',
        'Finance staff who need a clear flow to support reconciliation and confirm transactions.',
    ],
    'features_section' => [
        'title' => 'What can users do?',
        'description' => 'The available functions stay focused on what is needed so daily use does not become confusing.',
    ],
    'features' => [
        'Look up the correct student profile by student code, full name, and school year when filtering is needed.',
        'Review each charge item by semester, school year, payment status, and due date.',
        'Track paid amounts, remaining balances, discounts, and overdue items.',
        'Pay by cash or online through PayOS depending on the applicable case.',
        'View transaction history, confirmation status, and digital receipt details after completion.',
    ],
    'process_section' => [
        'title' => 'Operating flow',
        'description' => 'The entire portal follows one short flow so even first-time users can follow along and act correctly.',
    ],
    'process' => [
        [
            'title' => 'Step 1: Look up and confirm the correct profile',
            'text' => 'Users enter basic information or sign in with a student account so the system can display the correct profile.',
        ],
        [
            'title' => 'Step 2: Review balances before paying',
            'text' => 'On the lookup screen, the system shows the total due, amount already paid, remaining balance, and items that are due soon or overdue.',
        ],
        [
            'title' => 'Step 3: Choose the charge item and payment method',
            'text' => 'Users choose the item to process, verify the payment amount, then choose between cash and online payment.',
        ],
        [
            'title' => 'Step 4: Save results and reconcile when needed',
            'text' => 'After a transaction is completed, the system stores its status so users can check it again in payment history.',
        ],
    ],
    'commitments_section' => [
        'title' => 'System commitments',
        'description' => 'Both the design and the interaction flow prioritize clarity, consistency, and easy reconciliation.',
    ],
    'commitments' => [
        'Help users see the correct information before paying and reduce mistakes with profiles or charge items.',
        'Use plain language and avoid visual clutter while working well on both desktop and mobile.',
        'Separate key areas such as profile, balance, payment methods, and transaction history so they are easier to understand.',
    ],
    'support_section' => [
        'title' => 'When should you contact the school?',
        'description' => 'Some cases still require finance staff or the school to verify details to keep the data accurate.',
        'contact_button' => 'View contact information',
        'history_button' => 'View transaction history',
    ],
    'support_cases' => [
        'Tuition is shown with the wrong class, school year, discount eligibility, or amount.',
        'Money was deducted but the status on the portal has not been updated correctly.',
        'You need to confirm a receipt, payment history, or reconcile details with the finance office.',
    ],
];
