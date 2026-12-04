/**
 * AgriAssist - Dashboard Shell & Live Chart.js Renderer
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const mobileCloseBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('sidebarBackdrop');

    const isDesktop = () => window.innerWidth >= 992;

    if (isDesktop() && localStorage.getItem('agri_sidebar_collapsed') === '1') {
        body.classList.add('sidebar-collapsed');
    }

    const closeMobileSidebar = () => {
        body.classList.remove('sidebar-mobile-open');
        if (backdrop) backdrop.classList.remove('show');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (isDesktop()) {
                body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(
                    'agri_sidebar_collapsed',
                    body.classList.contains('sidebar-collapsed') ? '1' : '0'
                );
            } else {
                const opening = !body.classList.contains('sidebar-mobile-open');
                body.classList.toggle('sidebar-mobile-open', opening);
                if (backdrop) backdrop.classList.toggle('show', opening);
            }
        });
    }

    if (mobileCloseBtn) {
        mobileCloseBtn.addEventListener('click', closeMobileSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    window.addEventListener('resize', () => {
        if (isDesktop()) {
            closeMobileSidebar();
        }
    });

    if (typeof Chart !== 'undefined' && window.AGRI_ADMIN_CHARTS) {
        initAdminLiveCharts(window.AGRI_ADMIN_CHARTS);
    }
});

function initAdminLiveCharts(chartData) {
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'bottom',
                labels: { boxWidth: 12, usePointStyle: true },
            },
        },
    };

    const regCanvas = document.getElementById('chartUserRegistrations');
    if (regCanvas) {
        const rows = chartData.registrations || [];
        new Chart(regCanvas, {
            type: 'line',
            data: {
                labels: rows.length ? rows.map((r) => r.ym) : ['No Data'],
                datasets: [{
                    label: 'Registrations',
                    data: rows.length ? rows.map((r) => Number(r.cnt)) : [0],
                    borderColor: '#172B27',
                    backgroundColor: 'rgba(23, 43, 39, 0.12)',
                    fill: true,
                    tension: 0.35,
                }],
            },
            options: commonOptions,
        });
    }

    const caseCanvas = document.getElementById('chartCropCases');
    if (caseCanvas) {
        const rows = chartData.cases || [];
        new Chart(caseCanvas, {
            type: 'doughnut',
            data: {
                labels: rows.length ? rows.map((r) => r.status) : ['No Cases'],
                datasets: [{
                    data: rows.length ? rows.map((r) => Number(r.cnt)) : [1],
                    backgroundColor: rows.length
                        ? ['#172B27', '#28443A', '#B9E769', '#D16D4B', '#718C80']
                        : ['#D8D9CD'],
                    borderWidth: 0,
                }],
            },
            options: commonOptions,
        });
    }

    const bookCanvas = document.getElementById('chartEquipmentBookings');
    if (bookCanvas) {
        const rows = chartData.bookings || [];
        new Chart(bookCanvas, {
            type: 'bar',
            data: {
                labels: rows.length ? rows.map((r) => r.category_name) : ['No Categories'],
                datasets: [{
                    label: 'Bookings',
                    data: rows.length ? rows.map((r) => Number(r.cnt)) : [0],
                    backgroundColor: '#28443A',
                    borderRadius: 6,
                }],
            },
            options: commonOptions,
        });
    }

    const payCanvas = document.getElementById('chartPaymentSummary');
    if (payCanvas) {
        const rows = chartData.payments || [];
        new Chart(payCanvas, {
            type: 'bar',
            data: {
                labels: rows.length ? rows.map((r) => r.payment_method.toUpperCase()) : ['No Verified Payments'],
                datasets: [{
                    label: 'Verified Payments',
                    data: rows.length ? rows.map((r) => Number(r.cnt)) : [0],
                    backgroundColor: ['#172B27', '#28443A', '#D16D4B'],
                    borderRadius: 6,
                }],
            },
            options: commonOptions,
        });
    }
}
