<?php
/**
 * AgriAssist - Equipment Owner Role Sidebar Menu
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$ownerBase = url('owner/dashboard.php');

$sidebarMenu = [
    [
        'section_label' => 'Workspace',
        'slug'          => 'dashboard',
        'label'         => 'Dashboard',
        'icon'          => 'bi-speedometer2',
        'href'          => $ownerBase,
    ],
    [
        'slug'  => 'profile',
        'label' => 'My Profile',
        'icon'  => 'bi-person-circle',
        'href'  => url('owner/profile.php'),
    ],
    [
        'section_label' => 'Machinery & Rentals',
        'label'         => 'Equipment Management',
        'icon'          => 'bi-truck-front',
        'children'      => [
            ['slug' => 'add-equipment', 'label' => 'Add Equipment', 'href' => url('owner/equipment/form.php')],
            ['slug' => 'all-equipment', 'label' => 'All Equipment', 'href' => url('owner/equipment/index.php')],
            ['slug' => 'approved-equipment', 'label' => 'Approved Equipment', 'href' => url('owner/equipment/index.php?status=approved')],
            ['slug' => 'pending-equipment', 'label' => 'Pending Equipment', 'href' => url('owner/equipment/index.php?status=pending')],
            ['slug' => 'rejected-equipment', 'label' => 'Rejected Equipment', 'href' => url('owner/equipment/index.php?status=rejected')],
        ],
    ],
    [
        'slug'  => 'availability',
        'label' => 'Availability Management',
        'icon'  => 'bi-calendar-range',
        'href'  => url('owner/equipment/index.php'),
    ],
    [
        'label'    => 'Booking Management',
        'icon'     => 'bi-calendar2-check',
        'children' => [
            ['slug' => 'new-requests', 'label' => 'New Requests', 'href' => url('owner/bookings/index.php?status=pending')],
            ['slug' => 'confirmed-bookings', 'label' => 'Confirmed Bookings', 'href' => url('owner/bookings/index.php?status=confirmed')],
            ['slug' => 'booking-history', 'label' => 'Booking History', 'href' => url('owner/bookings/index.php')],
        ],
    ],
    [
        'section_label' => 'Finance & Feedback',
        'label'         => 'Payments',
        'icon'          => 'bi-cash-stack',
        'children'      => [
            ['slug' => 'payment-status', 'label' => 'Booking Payments', 'href' => url('owner/payments/index.php')],
            ['slug' => 'rental-earnings', 'label' => 'Rental Earnings', 'href' => url('owner/payments/index.php')],
            ['slug' => 'payment-history', 'label' => 'Payment History', 'href' => url('owner/payments/index.php')],
        ],
    ],
    [
        'slug'  => 'reviews',
        'label' => 'Equipment Reviews',
        'icon'  => 'bi-star',
        'href'  => url('owner/reviews/index.php'),
    ],
    [
        'slug'  => 'forum-home',
        'label' => 'Community Forum',
        'icon'  => 'bi-chat-dots',
        'href'  => url('forum/index.php'),
    ],
    [
        'slug'  => 'browse-blogs',
        'label' => 'Agricultural Blogs',
        'icon'  => 'bi-journal-richtext',
        'href'  => url('blogs/index.php'),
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
        'href'  => $ownerBase . '?section=change-password',
    ],
    [
        'slug'  => 'logout',
        'label' => 'Logout',
        'icon'  => 'bi-box-arrow-right',
        'href'  => url('auth/logout.php'),
    ],
];

require dirname(__DIR__, 2) . '/includes/dashboard_sidebar.php';
