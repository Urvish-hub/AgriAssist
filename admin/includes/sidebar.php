<?php
/**
 * AgriAssist - Admin Role Sidebar Menu
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$adminBase = url('admin/dashboard.php');

$sidebarMenu = [
    [
        'section_label' => 'Overview',
        'slug'          => 'dashboard',
        'label'         => 'Dashboard',
        'icon'          => 'bi-speedometer2',
        'href'          => $adminBase,
    ],
    [
        'section_label' => 'Management',
        'label'         => 'User Management',
        'icon'          => 'bi-people',
        'children'      => [
            ['slug' => 'farmers', 'label' => 'Farmers', 'href' => url('admin/users/index.php?role=farmer'), 'match_paths' => ['admin/users/index.php', 'admin/users/view.php', 'admin/users/form.php']],
            ['slug' => 'experts', 'label' => 'Experts', 'href' => url('admin/users/index.php?role=expert'), 'match_paths' => ['admin/users/view.php', 'admin/users/form.php']],
            ['slug' => 'owners', 'label' => 'Equipment Owners', 'href' => url('admin/users/index.php?role=owner'), 'match_paths' => ['admin/users/view.php', 'admin/users/form.php']],
            ['slug' => 'approvals', 'label' => 'Account Approvals', 'href' => url('admin/users/pending_approvals.php')],
        ],
    ],
    [
        'label'    => 'Crop Assistance',
        'icon'     => 'bi-flower1',
        'children' => [
            ['slug' => 'all-cases', 'label' => 'All Cases', 'href' => url('admin/cases/index.php'), 'match_paths' => ['admin/cases/view.php']],
            ['slug' => 'case-assignments', 'label' => 'Case Assignments', 'href' => url('admin/cases/index.php?status=submitted')],
            ['slug' => 'escalations', 'label' => 'Urgent & Delayed', 'href' => url('admin/cases/index.php?priority=urgent')],
        ],
    ],
    [
        'label'    => 'Equipment',
        'icon'     => 'bi-truck-front',
        'children' => [
            ['slug' => 'all-equipment', 'label' => 'All Equipment', 'href' => url('admin/equipment/index.php')],
            ['slug' => 'pending-equipment', 'label' => 'Pending Approvals', 'href' => url('admin/equipment/index.php?status=pending')],
            ['slug' => 'equipment-categories', 'label' => 'Equipment Categories', 'href' => url('admin/equipment/categories.php')],
        ],
    ],
    [
        'label'    => 'Bookings',
        'icon'     => 'bi-calendar2-check',
        'children' => [
            ['slug' => 'all-bookings', 'label' => 'All Bookings', 'href' => url('admin/bookings/index.php')],
            ['slug' => 'booking-history', 'label' => 'Booking History', 'href' => url('admin/bookings/index.php?status=completed')],
            ['slug' => 'disputes', 'label' => 'Disputes', 'href' => url('admin/bookings/disputes.php')],
        ],
    ],
    [
        'label'    => 'Payments',
        'icon'     => 'bi-cash-stack',
        'children' => [
            ['slug' => 'payment-verification', 'label' => 'Payment Verification', 'href' => url('admin/payments/index.php?tab=payments')],
            ['slug' => 'payment-history', 'label' => 'Payment History', 'href' => url('admin/payments/history.php')],
            ['slug' => 'refunds', 'label' => 'Refunds', 'href' => url('admin/payments/index.php?tab=refunds')],
        ],
    ],
    [
        'slug'  => 'reviews',
        'label' => 'Reviews',
        'icon'  => 'bi-star',
        'href'  => url('admin/reviews/index.php'),
    ],
    [
        'section_label' => 'Community & Content',
        'label'         => 'Farmer Forum',
        'icon'          => 'bi-chat-dots',
        'children'      => [
            ['slug' => 'forum-posts', 'label' => 'Posts', 'href' => url('forum/index.php'), 'match_paths' => ['forum/view.php']],
            ['slug' => 'forum-reports', 'label' => 'Reports & Moderation', 'href' => url('admin/forum/index.php')],
            ['slug' => 'forum-categories', 'label' => 'Categories', 'href' => url('admin/forum/categories.php')],
        ],
    ],
    [
        'label'    => 'Agricultural Blogs',
        'icon'     => 'bi-journal-richtext',
        'children' => [
            ['slug' => 'all-blogs', 'label' => 'All Blogs', 'href' => url('admin/blogs/index.php')],
            ['slug' => 'pending-blogs', 'label' => 'Pending Approvals', 'href' => url('admin/blogs/index.php?status=pending')],
            ['slug' => 'blog-categories', 'label' => 'Public Blogs', 'href' => url('blogs/index.php')],
        ],
    ],
    [
        'label'    => 'Inquiries',
        'icon'     => 'bi-envelope-open',
        'children' => [
            ['slug' => 'all-inquiries', 'label' => 'All Inquiries', 'href' => url('admin/inquiries/index.php'), 'match_paths' => ['admin/inquiries/view.php']],
            ['slug' => 'inquiry-assignments', 'label' => 'Expert Assignments', 'href' => url('admin/inquiries/index.php?status=open')],
        ],
    ],
    [
        'section_label' => 'Insights & Account',
        'slug'          => 'notifications',
        'label'         => 'Notifications',
        'icon'          => 'bi-bell',
        'href'          => url('notifications/index.php'),
    ],
    [
        'slug'  => 'analytics',
        'label' => 'Analytics',
        'icon'  => 'bi-graph-up',
        'href'  => url('admin/analytics/index.php'),
    ],
    [
        'slug'  => 'reports',
        'label' => 'Reports',
        'icon'  => 'bi-file-earmark-bar-graph',
        'href'  => url('admin/analytics/index.php'),
    ],
    [
        'slug'  => 'settings',
        'label' => 'Settings',
        'icon'  => 'bi-sliders',
        'href'  => $adminBase . '?section=settings',
    ],
    [
        'slug'  => 'profile',
        'label' => 'Profile',
        'icon'  => 'bi-person-circle',
        'href'  => $adminBase . '?section=profile',
    ],
    [
        'slug'  => 'logout',
        'label' => 'Logout',
        'icon'  => 'bi-box-arrow-right',
        'href'  => url('auth/logout.php'),
    ],
];

require dirname(__DIR__, 2) . '/includes/dashboard_sidebar.php';
