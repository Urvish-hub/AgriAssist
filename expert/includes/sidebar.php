<?php
/**
 * AgriAssist - Agricultural Expert Role Sidebar Menu
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}

$expertBase = url('expert/dashboard.php');

$sidebarMenu = [
    [
        'section_label' => 'Workspace',
        'slug'          => 'dashboard',
        'label'         => 'Dashboard',
        'icon'          => 'bi-speedometer2',
        'href'          => $expertBase,
    ],
    [
        'slug'  => 'profile',
        'label' => 'My Profile',
        'icon'  => 'bi-person-circle',
        'href'  => url('expert/profile.php'),
    ],
    [
        'section_label' => 'Advisory & Cases',
        'label'         => 'Crop Cases',
        'icon'          => 'bi-clipboard2-pulse',
        'children'      => [
            ['slug' => 'assigned-cases', 'label' => 'Assigned Cases', 'href' => url('expert/cases.php')],
            ['slug' => 'in-progress-cases', 'label' => 'In Progress', 'href' => url('expert/cases.php?status=in_progress')],
            ['slug' => 'resolved-cases', 'label' => 'Resolved Cases', 'href' => url('expert/cases.php?status=resolved')],
            ['slug' => 'escalated-cases', 'label' => 'Urgent Cases', 'href' => url('expert/cases.php?priority=urgent')],
        ],
    ],
    [
        'slug'  => 'case-responses',
        'label' => 'Case Responses',
        'icon'  => 'bi-chat-square-text',
        'href'  => url('expert/cases.php?status=diagnosed'),
    ],
    [
        'label'    => 'Farmer Inquiries',
        'icon'     => 'bi-envelope-open',
        'children' => [
            ['slug' => 'assigned-inquiries', 'label' => 'Assigned Inquiries', 'href' => url('expert/inquiries/index.php')],
            ['slug' => 'in-progress-inquiries', 'label' => 'In Progress', 'href' => url('expert/inquiries/index.php?status=in_progress')],
            ['slug' => 'resolved-inquiries', 'label' => 'Resolved', 'href' => url('expert/inquiries/index.php?status=resolved')],
        ],
    ],
    [
        'section_label' => 'Knowledge & Community',
        'label'         => 'Agricultural Blogs',
        'icon'          => 'bi-journal-richtext',
        'children'      => [
            ['slug' => 'create-blog', 'label' => 'Create Blog', 'href' => url('expert/blogs/index.php')],
            ['slug' => 'my-blogs', 'label' => 'My Blogs', 'href' => url('expert/blogs/index.php')],
            ['slug' => 'pending-blogs', 'label' => 'Pending Approval', 'href' => url('expert/blogs/index.php')],
            ['slug' => 'published-blogs', 'label' => 'Published Blogs', 'href' => url('blogs/index.php')],
        ],
    ],
    [
        'slug'  => 'farmer-forum',
        'label' => 'Farmer Forum',
        'icon'  => 'bi-chat-dots',
        'href'  => url('forum/index.php'),
    ],
    [
        'section_label' => 'Account',
        'slug'          => 'performance',
        'label'         => 'Performance',
        'icon'          => 'bi-bar-chart-line',
        'href'          => $expertBase . '?section=performance',
    ],
    [
        'slug'  => 'notifications',
        'label' => 'Notifications',
        'icon'  => 'bi-bell',
        'href'  => url('notifications/index.php'),
    ],
    [
        'slug'  => 'change-password',
        'label' => 'Change Password',
        'icon'  => 'bi-key',
        'href'  => $expertBase . '?section=change-password',
    ],
    [
        'slug'  => 'logout',
        'label' => 'Logout',
        'icon'  => 'bi-box-arrow-right',
        'href'  => url('auth/logout.php'),
    ],
];

require dirname(__DIR__, 2) . '/includes/dashboard_sidebar.php';
