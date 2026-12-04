<?php
/**
 * AgriAssist - Farmer Role Sidebar Menu
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$farmerBase = url('farmer/dashboard.php');

$sidebarMenu = [
    [
        'section_label' => 'Workspace',
        'slug'          => 'dashboard',
        'label'         => 'Dashboard',
        'icon'          => 'bi-speedometer2',
        'href'          => $farmerBase,
    ],
    [
        'slug'  => 'profile',
        'label' => 'My Profile',
        'icon'  => 'bi-person-circle',
        'href'  => url('farmer/profile.php'),
    ],
    [
        'section_label' => 'Farming Services',
        'label'         => 'Crop Assistance',
        'icon'          => 'bi-flower1',
        'children'      => [
            ['slug' => 'submit-case', 'label' => 'Submit Crop Case', 'href' => url('farmer/submit_crop_case.php')],
            ['slug' => 'my-cases', 'label' => 'My Crop Cases', 'href' => url('farmer/my_crop_cases.php')],
            ['slug' => 'similar-cases', 'label' => 'Similar Cases', 'href' => url('farmer/my_crop_cases.php')],
            ['slug' => 'expert-responses', 'label' => 'Expert Responses', 'href' => url('farmer/my_crop_cases.php?status=diagnosed')],
        ],
    ],
    [
        'label'    => 'Equipment Rental',
        'icon'     => 'bi-truck-front',
        'children' => [
            ['slug' => 'browse-equipment', 'label' => 'Browse Equipment', 'href' => url('farmer/equipment/index.php')],
            ['slug' => 'equipment-recommendations', 'label' => 'Equipment Recommendations', 'href' => url('farmer/equipment/index.php')],
            ['slug' => 'my-bookings', 'label' => 'My Bookings', 'href' => url('farmer/bookings/index.php')],
        ],
    ],
    [
        'label'    => 'Payments',
        'icon'     => 'bi-cash-stack',
        'children' => [
            ['slug' => 'submit-payment', 'label' => 'Submit Payment', 'href' => url('farmer/payments/index.php')],
            ['slug' => 'payment-history', 'label' => 'Payment History', 'href' => url('farmer/payments/index.php')],
            ['slug' => 'receipts', 'label' => 'Refund Requests', 'href' => url('farmer/payments/index.php')],
        ],
    ],
    [
        'label'    => 'Reviews',
        'icon'     => 'bi-star',
        'children' => [
            ['slug' => 'my-reviews', 'label' => 'My Reviews', 'href' => url('farmer/reviews/index.php')],
        ],
    ],
    [
        'section_label' => 'Community & Support',
        'label'         => 'Community Forum',
        'icon'          => 'bi-chat-dots',
        'children'      => [
            ['slug' => 'forum-home', 'label' => 'Forum Home', 'href' => url('forum/index.php')],
            ['slug' => 'my-posts', 'label' => 'My Posts', 'href' => url('forum/index.php?mine=1')],
            ['slug' => 'liked-posts', 'label' => 'All Discussions', 'href' => url('forum/index.php')],
        ],
    ],
    [
        'label'    => 'Agricultural Blogs',
        'icon'     => 'bi-journal-richtext',
        'children' => [
            ['slug' => 'browse-blogs', 'label' => 'Browse Blogs', 'href' => url('blogs/index.php')],
            ['slug' => 'bookmarks', 'label' => 'Bookmarks', 'href' => url('blogs/bookmarks.php')],
        ],
    ],
    [
        'label'    => 'Inquiries',
        'icon'     => 'bi-envelope-open',
        'children' => [
            ['slug' => 'submit-inquiry', 'label' => 'Submit Inquiry', 'href' => url('farmer/inquiries/index.php')],
            ['slug' => 'my-inquiries', 'label' => 'My Inquiries', 'href' => url('farmer/inquiries/index.php')],
        ],
    ],
    [
        'section_label' => 'Account',
        'slug'          => 'notifications',
        'label'         => 'Notifications',
        'icon'          => 'bi-bell',
        'href'          => url('notifications/index.php'),
    ],
    [
        'slug'  => 'change-password',
        'label' => 'Change Password',
        'icon'  => 'bi-key',
        'href'  => $farmerBase . '?section=change-password',
    ],
    [
        'slug'  => 'logout',
        'label' => 'Logout',
        'icon'  => 'bi-box-arrow-right',
        'href'  => url('auth/logout.php'),
    ],
];

require dirname(__DIR__, 2) . '/includes/dashboard_sidebar.php';
