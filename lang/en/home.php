<?php

return [
    'meta_title' => 'Practice High School',
    'hero' => [
        'title' => 'Tuition lookup & payment',
        'lead' => 'Look up by student code → verify details → pay. Includes history and digital receipts.',
        'primary_button_guest' => 'Tuition lookup',
        'primary_button_student' => 'Open your profile',
        'secondary_button' => 'Support',
        'metrics_aria' => 'Quick overview',
        'lookup_title' => 'Quick lookup by student code',
        'student_code_label' => 'Student code',
        'student_code_placeholder' => 'Example: HS001',
        'lookup_button' => 'Look up now',
    ],
    'quick_cards' => [
        [
            'action' => 'lookup',
            'icon' => 'fa-magnifying-glass-dollar',
            'title' => 'Tuition lookup',
            'text' => 'Open the correct student profile and review the item that needs attention.',
            'button' => 'Open lookup',
        ],
        [
            'action' => 'payment',
            'icon' => 'fa-credit-card',
            'title' => 'Payment',
            'text' => 'Move straight to the payment step once the profile has been verified.',
            'button' => 'Go to payment',
        ],
        [
            'action' => 'history',
            'icon' => 'fa-clock-rotate-left',
            'title' => 'History',
            'text' => 'Review previous transactions and generated digital receipts.',
            'button' => 'View history',
        ],
    ],
    'hero_metrics' => [
        ['value' => '3', 'label' => 'Clear steps'],
        ['value' => '24/7', 'label' => 'Anytime access'],
        ['value' => '1', 'label' => 'Place for history'],
    ],
    'marquee_aria' => 'Brand messages',
    'marquee_items' => [
        'Open the right profile',
        'Pay with less friction',
        'Review receipts anytime',
    ],
    'journey_steps' => [
        [
            'step' => 'Step 1',
            'icon' => 'fa-id-card',
            'title' => 'Enter the student code',
            'text' => 'Start from the correct profile so every detail that follows stays consistent and easy to verify.',
        ],
        [
            'step' => 'Step 2',
            'icon' => 'fa-wallet',
            'title' => 'Review the charge items',
            'text' => 'Check paid amounts, remaining balance, discounts, and decide whether to proceed on the same flow.',
        ],
        [
            'step' => 'Step 3',
            'icon' => 'fa-receipt',
            'title' => 'Keep receipts and history',
            'text' => 'After the transaction, you still have a place to review, re-download, and reconcile with the school when needed.',
        ],
    ],
    'process' => [
        'kicker' => 'Usage flow',
        'title' => 'A clear path so parents never have to guess the next step.',
        'description' => 'Instead of spreading information across multiple places, the homepage gathers everything into one short flow: lookup, verification, payment, and history review.',
    ],
    'support_highlights' => [
        [
            'icon' => 'fa-shield-heart',
            'title' => 'Easy to follow',
            'text' => 'The layout follows the real-world order of actions so parents do not get lost on the first screen.',
        ],
        [
            'icon' => 'fa-mobile-screen-button',
            'title' => 'Optimized for phones',
            'text' => 'Lookup, verification, and payment blocks remain easy to read on smaller screens.',
        ],
        [
            'icon' => 'fa-headset',
            'title' => 'A way back when needed',
            'text' => 'Transaction history and digital receipts stay available for review or support requests.',
        ],
    ],
    'assurance' => [
        'kicker' => 'Experience commitment',
        'title' => 'Not just better looking, but also easier to use in every step.',
        'description' => 'The interface is more layered visually while staying practical: clear call-to-action buttons, focused content, and a constant sense of where the user is in the flow.',
    ],
    'faq_section' => [
        'kicker' => 'Quick answers',
        'title' => 'Frequently asked questions right on the homepage.',
    ],
    'faq' => [
        [
            'question' => 'What if I do not remember the student code yet?',
            'answer' => 'You can sign in with the provided account or contact the school for help matching the correct profile.',
        ],
        [
            'question' => 'Can I review the payment afterward?',
            'answer' => 'Yes. Digital receipts and transaction history remain available for review at any time.',
        ],
        [
            'question' => 'Do I need to go through many different screens?',
            'answer' => 'No. The homepage now gathers the main entry points and makes the usage order clear from the start.',
        ],
    ],
];
