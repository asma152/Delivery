import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/* ======================================================
   NOTIFICATIONS
====================================================== */

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-notifications]');
    const userMenu = document.querySelector('[data-user-menu]');

    if (root) {
        const indexUrl = root.dataset.indexUrl;
        const markAllUrl = root.dataset.markAllUrl;
        const markUrlTemplate = root.dataset.markUrlTemplate;
        const toggle = root.querySelector('[data-notification-toggle]');
        const panel = root.querySelector('[data-notification-panel]');
        const list = root.querySelector('[data-notification-list]');
        const countBadge = root.querySelector('[data-notification-count]');
        const bellDot = root.querySelector('.tb-bell-dot');
        const totalLabel = root.querySelector('[data-notification-total]');
        const markAllButton = root.querySelector('[data-notification-mark-all]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        let notificationState = null;
        let markAllInFlight = false;

        const escapeHtml = (value) => String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');

        const clonePayload = (payload) => ({
            ...payload,
            notifications: (payload.notifications || []).map((notification) => ({ ...notification })),
        });

        const formatMessage = (message, barcode) => {
            const safeMessage = escapeHtml(message);
            const safeBarcode = escapeHtml(barcode);

            if (!safeBarcode) {
                return safeMessage;
            }

            return safeMessage.replace(safeBarcode, `<b>${safeBarcode}</b>`);
        };

        const renderOrderLink = (notification) => {
            if (!notification.order_url) {
                return '';
            }

            return `
                <a class="izo-notification-link" href="${escapeHtml(notification.order_url)}">
                    <i class="ti ti-external-link"></i>
                    ${escapeHtml(notification.action_label || 'Ouvrir')}
                </a>
            `;
        };

        const syncUnreadIndicators = (unreadCount) => {
            if (countBadge) {
                countBadge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                countBadge.style.display = unreadCount > 0 ? 'flex' : 'none';
            }

            if (bellDot) {
                bellDot.style.display = unreadCount > 0 ? 'block' : 'none';
            }
        };

        const render = (payload) => {
            notificationState = clonePayload(payload);

            const unreadCount = Number(payload.unread_count || 0);
            const total = Number(payload.total || 0);
            const notifications = payload.notifications || [];

            syncUnreadIndicators(unreadCount);

            if (totalLabel) {
                totalLabel.textContent = total;
            }

            if (!notifications.length) {
                list.innerHTML = '<div class="izo-notification-empty">Aucune notification pour le moment.</div>';
                return;
            }

            list.innerHTML = notifications.map((notification) => `
                <article
                    class="izo-notification-item ${notification.is_read ? 'is-read' : ''}"
                    data-notification-id="${notification.id}"
                    data-color="${escapeHtml(notification.color)}"
                >
                    <div class="izo-notification-icon">
                        <i class="${escapeHtml(notification.icon)}"></i>
                    </div>

                    <div>
                        <div class="izo-notification-message">
                            ${formatMessage(notification.message, notification.barcode)}
                        </div>

                        <div class="izo-notification-time">
                            <i class="ti ti-clock"></i>
                            ${escapeHtml(notification.created_label || '')}
                        </div>

                        ${renderOrderLink(notification)}
                    </div>

                    <span class="izo-notification-dot"></span>
                </article>
            `).join('');
        };

        const fetchNotifications = async () => {
            try {
                const response = await fetch(indexUrl, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    return;
                }

                render(await response.json());
            } catch (error) {
                console.error(error);
            }
        };

        const postJson = async (url) => {
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                if (!response.ok) {
                    return null;
                }

                const payload = await response.json();
                render(payload);

                return payload;
            } catch (error) {
                console.error(error);
                return null;
            }
        };

        const markAllAsRead = async () => {
            if (markAllInFlight || !notificationState || Number(notificationState.unread_count || 0) < 1) {
                return;
            }

            markAllInFlight = true;

            const optimisticPayload = clonePayload(notificationState);

            optimisticPayload.unread_count = 0;
            optimisticPayload.notifications = optimisticPayload.notifications.map((notification) => ({
                ...notification,
                is_read: true,
            }));

            render(optimisticPayload);

            const payload = await postJson(markAllUrl);

            if (!payload) {
                fetchNotifications();
            }

            markAllInFlight = false;
        };

        toggle?.addEventListener('click', async () => {
            const isOpening = !panel?.classList.contains('is-open');

            panel?.classList.toggle('is-open');

            if (!isOpening) {
                return;
            }

            if (!notificationState) {
                await fetchNotifications();
            }

            await markAllAsRead();
            fetchNotifications();
        });

        markAllButton?.addEventListener('click', () => {
            markAllAsRead();
        });

        list?.addEventListener('click', (event) => {
            if (event.target.closest('.izo-notification-link')) {
                return;
            }

            const item = event.target.closest('[data-notification-id]');

            if (!item) {
                return;
            }

            const id = item.dataset.notificationId;
            const url = markUrlTemplate.replace('__ID__', id);

            postJson(url);
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target)) {
                panel?.classList.remove('is-open');
            }
        });

        fetchNotifications();
        window.setInterval(fetchNotifications, 30000);
    }

    if (userMenu) {
        const toggle = userMenu.querySelector('[data-user-menu-toggle]');
        const panel = userMenu.querySelector('[data-user-menu-panel]');

        const setOpenState = (isOpen) => {
            userMenu.classList.toggle('is-open', isOpen);

            if (toggle) {
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
        };

        toggle?.addEventListener('click', () => {
            const isOpen = userMenu.classList.contains('is-open');
            setOpenState(!isOpen);
        });

        document.addEventListener('click', (event) => {
            if (!userMenu.contains(event.target)) {
                setOpenState(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setOpenState(false);
            }
        });

        panel?.addEventListener('click', (event) => {
            const target = event.target.closest('a, button');

            if (target) {
                setOpenState(false);
            }
        });
    }

    renderIntegrationChartsV2();
});

/* ======================================================
   INTEGRATION MODALS
   Important: outside DOMContentLoaded for stable delegated click
====================================================== */

document.addEventListener('click', function (event) {
    const openButton = event.target.closest('[data-open-integration-modal]');
    const closeButton = event.target.closest('[data-close-integration-modal]');

    if (openButton) {
        const target = openButton.dataset.openIntegrationModal;
        const modal = document.querySelector(`[data-integration-modal="${target}"]`);

        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        return;
    }

    if (closeButton) {
        const modal = closeButton.closest('.integration-mini-modal');

        if (modal) {
            modal.classList.remove('active');
        }

        if (!document.querySelector('.integration-mini-modal.active')) {
            document.body.style.overflow = '';
        }

        return;
    }

    if (event.target.classList.contains('integration-mini-modal')) {
        event.target.classList.remove('active');

        if (!document.querySelector('.integration-mini-modal.active')) {
            document.body.style.overflow = '';
        }
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.integration-mini-modal.active').forEach((modal) => {
            modal.classList.remove('active');
        });

        document.body.style.overflow = '';
    }
});

/* ======================================================
   PREMIUM INTEGRATION PILOTAGE CHARTS
====================================================== */

function renderIntegrationCharts() {
    if (!window.integrationPilotageData || typeof Chart === 'undefined') {
        return;
    }

    const data = window.integrationPilotageData;

    Chart.defaults.color = '#64748b';
    Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    const paymentCanvas = document.getElementById('iccPaymentChart');

    if (paymentCanvas) {
        const labels = Object.keys(data.payments || {});
        const values = Object.values(data.payments || {});

        if (labels.length && values.length) {
            new Chart(paymentCanvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: [
                            '#22c55e',
                            '#f59e0b',
                            '#ef4444',
                            '#8b5cf6',
                            '#3b82f6',
                        ],
                        borderWidth: 0,
                        hoverOffset: 8,
                        cutout: '72%',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#475569',
                                padding: 18,
                                boxWidth: 10,
                                boxHeight: 10,
                                font: {
                                    size: 11,
                                    weight: 800,
                                },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#ffffff',
                            titleColor: '#0f172a',
                            bodyColor: '#475569',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            padding: 14,
                            cornerRadius: 14,
                            displayColors: true,
                        },
                    },
                },
            });
        }
    }

    const statusCanvas = document.getElementById('iccStatusChart');

    if (statusCanvas) {
        const labels = Object.keys(data.statuses || {});
        const values = Object.values(data.statuses || {});

        if (labels.length && values.length) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: [
                            '#22c55e',
                            '#8b5cf6',
                            '#ef4444',
                            '#f59e0b',
                            '#3b82f6',
                            '#14b8a6',
                        ],
                        borderWidth: 0,
                        hoverOffset: 8,
                        cutout: '72%',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#475569',
                                padding: 18,
                                boxWidth: 10,
                                boxHeight: 10,
                                font: {
                                    size: 11,
                                    weight: 800,
                                },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#ffffff',
                            titleColor: '#0f172a',
                            bodyColor: '#475569',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            padding: 14,
                            cornerRadius: 14,
                            displayColors: true,
                        },
                    },
                },
            });
        }
    }

    const cityCanvas = document.getElementById('iccCityChart');

    if (cityCanvas && Array.isArray(data.cities) && data.cities.length) {
        const cities = data.cities;

        new Chart(cityCanvas, {
            type: 'bar',
            data: {
                labels: cities.map(row => row.city),
                datasets: [
                    {
                        label: 'Livré',
                        data: cities.map(row => Number(row.delivered || 0)),
                        backgroundColor: '#22c55e',
                        borderRadius: 6,
                        barThickness: 12,
                    },
                    {
                        label: 'En livraison',
                        data: cities.map(row => Number(row.in_delivery || 0)),
                        backgroundColor: '#8b5cf6',
                        borderRadius: 6,
                        barThickness: 12,
                    },
                    {
                        label: 'Retours',
                        data: cities.map(row => Number(row.returned || 0)),
                        backgroundColor: '#ef4444',
                        borderRadius: 6,
                        barThickness: 12,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        stacked: false,
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#475569',
                            maxRotation: 45,
                            minRotation: 45,
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(148, 163, 184, 0.25)',
                            borderDash: [4, 4],
                        },
                        ticks: {
                            precision: 0,
                            color: '#64748b',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#475569',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            font: {
                                size: 11,
                                weight: 800,
                            },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#0f172a',
                        bodyColor: '#475569',
                        borderColor: '#e2e8f0',
                        borderWidth: 1,
                        padding: 14,
                        cornerRadius: 14,
                        displayColors: true,
                        callbacks: {
                            afterBody: function (items) {
                                const index = items[0].dataIndex;
                                const row = cities[index];

                                const delivered = Number(row.delivered || 0);
                                const total = Number(row.total || 0);
                                const rate = total > 0 ? ((delivered / total) * 100).toFixed(1) : 0;

                                return [
                                    '',
                                    `Total commandes : ${total}`,
                                    `Taux livraison : ${rate}%`,
                                ];
                            },
                        },
                    },
                },
            },
        });
    }
}

function renderIntegrationChartsV2() {
    if (!window.integrationPilotageData) {
        return;
    }

    if (window.__izoIntegrationPilotageRendered) {
        return;
    }

    const pilotageRoot = document.querySelector('[data-integration-pilotage]');
    const chartCanvases = document.querySelectorAll('#integrationOrdersTimelineChart, #integrationDeliveryDonutChart, #integrationCitiesChart, #integrationComparisonChart, #integrationPaymentDonutChart');

    if (typeof Chart === 'undefined') {
        if (pilotageRoot && chartCanvases.length) {
            chartCanvases.forEach((canvas) => {
                const fallback = document.createElement('div');
                fallback.className = 'empty-state';
                fallback.textContent = 'Graphique indisponible : Chart.js n’est pas chargé dans le layout.';
                canvas.replaceWith(fallback);
            });
        }

        return;
    }

    window.__izoIntegrationPilotageRendered = true;

    const data = window.integrationPilotageData;

    Chart.defaults.color = '#64748b';
    Chart.defaults.font.family = 'Nunito, ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    const palette = {
        primary: '#2e2161',
        primarySoft: '#6d5cb8',
        success: '#22c55e',
        warning: '#f59e0b',
        danger: '#ef4444',
        blue: '#3b82f6',
    };

    const tooltipDefaults = {
        backgroundColor: '#ffffff',
        titleColor: '#0f172a',
        bodyColor: '#475569',
        borderColor: '#e2e8f0',
        borderWidth: 1,
        padding: 14,
        cornerRadius: 14,
        displayColors: true,
    };

    const buildDoughnut = (canvasId, breakdown, colors) => {
        const canvas = document.getElementById(canvasId);

        if (!canvas || !breakdown) {
            return;
        }

        const labels = Object.keys(breakdown);
        const values = Object.values(breakdown).map(value => Number(value || 0));

        if (!labels.length || !values.some(value => value > 0)) {
            return;
        }

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: 0,
                    hoverOffset: 10,
                    cutout: '72%',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#475569',
                            padding: 18,
                            boxWidth: 10,
                            boxHeight: 10,
                            font: {
                                size: 11,
                                weight: 800,
                            },
                        },
                    },
                    tooltip: tooltipDefaults,
                },
            },
        });
    };

    const timelineCanvas = document.getElementById('integrationOrdersTimelineChart');

    if (timelineCanvas && Array.isArray(data.timeline) && data.timeline.length) {
        const timeline = data.timeline;

        new Chart(timelineCanvas, {
            type: 'line',
            data: {
                labels: timeline.map(row => row.label),
                datasets: [
                    {
                        label: 'Commandes intégrées',
                        data: timeline.map(row => Number(row.total_orders || 0)),
                        borderColor: palette.primary,
                        backgroundColor: 'rgba(46, 33, 97, 0.16)',
                        pointBackgroundColor: palette.primary,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 3,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Livrées',
                        data: timeline.map(row => Number(row.delivered_orders || 0)),
                        borderColor: palette.success,
                        backgroundColor: 'rgba(34, 197, 94, 0.14)',
                        pointBackgroundColor: palette.success,
                        pointRadius: 3,
                        borderWidth: 2,
                        tension: 0.32,
                        fill: false,
                    },
                    {
                        label: 'Paiements confirmés',
                        data: timeline.map(row => Number(row.paid_orders || 0)),
                        borderColor: palette.warning,
                        backgroundColor: 'rgba(245, 158, 11, 0.14)',
                        pointBackgroundColor: palette.warning,
                        pointRadius: 3,
                        borderWidth: 2,
                        tension: 0.32,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#64748b',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(148, 163, 184, 0.22)',
                            borderDash: [4, 4],
                        },
                        ticks: {
                            precision: 0,
                            color: '#64748b',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#475569',
                            padding: 18,
                            font: {
                                size: 11,
                                weight: 800,
                            },
                        },
                    },
                    tooltip: tooltipDefaults,
                },
            },
        });
    }

    const cityCanvas = document.getElementById('integrationCitiesChart');

    if (cityCanvas && Array.isArray(data.cities) && data.cities.length) {
        const cities = data.cities;

        new Chart(cityCanvas, {
            type: 'bar',
            data: {
                labels: cities.map(row => row.city),
                datasets: [
                    {
                        label: 'Livrées',
                        data: cities.map(row => Number(row.delivered_orders || 0)),
                        backgroundColor: palette.success,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                    {
                        label: 'En livraison',
                        data: cities.map(row => Number(row.in_delivery_orders || 0)),
                        backgroundColor: palette.primarySoft,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                    {
                        label: 'Retours',
                        data: cities.map(row => Number(row.returned_orders || 0)),
                        backgroundColor: palette.danger,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#475569',
                            maxRotation: 0,
                            minRotation: 0,
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(148, 163, 184, 0.22)',
                            borderDash: [4, 4],
                        },
                        ticks: {
                            precision: 0,
                            color: '#64748b',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#475569',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            font: {
                                size: 11,
                                weight: 800,
                            },
                        },
                    },
                    tooltip: {
                        ...tooltipDefaults,
                        callbacks: {
                            afterBody(items) {
                                const row = cities[items[0].dataIndex];

                                return [
                                    '',
                                    `Total commandes : ${Number(row.total_orders || 0)}`,
                                    `Taux livraison : ${Number(row.delivery_rate || 0)}%`,
                                ];
                            },
                        },
                    },
                },
            },
        });
    }

    const comparisonCanvas = document.getElementById('integrationComparisonChart');

    if (comparisonCanvas && Array.isArray(data.comparison) && data.comparison.length) {
        const comparison = data.comparison;

        new Chart(comparisonCanvas, {
            type: 'bar',
            data: {
                labels: comparison.map(row => row.integration),
                datasets: [
                    {
                        label: 'Total',
                        data: comparison.map(row => Number(row.total || 0)),
                        backgroundColor: palette.primary,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                    {
                        label: 'Livrées',
                        data: comparison.map(row => Number(row.delivered || 0)),
                        backgroundColor: palette.success,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                    {
                        label: 'Retours',
                        data: comparison.map(row => Number(row.returned || 0)),
                        backgroundColor: palette.danger,
                        borderRadius: 8,
                        barThickness: 14,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#475569',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(148, 163, 184, 0.22)',
                            borderDash: [4, 4],
                        },
                        ticks: {
                            precision: 0,
                            color: '#64748b',
                            font: {
                                size: 10,
                                weight: 700,
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#475569',
                            padding: 18,
                            font: {
                                size: 11,
                                weight: 800,
                            },
                        },
                    },
                    tooltip: tooltipDefaults,
                },
            },
        });
    }

    buildDoughnut(
        'integrationDeliveryDonutChart',
        data.delivery_breakdown,
        [palette.success, palette.primarySoft, palette.danger, palette.warning]
    );

    buildDoughnut(
        'integrationPaymentDonutChart',
        data.payment_breakdown,
        [palette.success, palette.warning, palette.blue]
    );
}
