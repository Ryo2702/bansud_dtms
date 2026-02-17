<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // === Performance Metrics ===
        async function loadPerformanceMetrics() {
            try {
                const response = await fetch('{{ route("admin.stats.workflow-usage") }}?range=30');
                const data = await response.json();

                // Update performance metrics
                const avgDays = data.kpis?.avg_completion_days || 0;
                document.getElementById('avgProcessingTime').textContent = avgDays ? avgDays.toFixed(1) : '—';

                // Calculate on-time rate
                const completedCount = data.data?.reduce((sum, item) => {
                    return sum + (item.status === 'completed' ? item.count : 0);
                }, 0) || 0;
                const totalCount = data.data?.reduce((sum, item) => sum + item.count, 0) || 0;
                const onTimeRate = totalCount > 0 ? ((completedCount / totalCount) * 100).toFixed(1) : 0;
                document.getElementById('onTimeRate').textContent = onTimeRate + '%';

                // Get active transactions count
                const activeResponse = await fetch('{{ route("admin.stats.transaction-status") }}');
                const activeData = await activeResponse.json();
                const activeCount = activeData.data.reduce((sum, item) => sum + item.count, 0);
                document.getElementById('activeTransactions').textContent = activeCount;
            } catch (error) {
                console.error('Failed to load performance metrics', error);
            }
        }

        // === Transaction Types Chart ===
        let transactionTypeChart = null;
        const transactionTypeFilter = document.getElementById('transactionTypeFilter');

        function loadTransactionTypeChart() {
            const typeId = transactionTypeFilter ? transactionTypeFilter.value : '';
            const endpoint = '{{ route("admin.stats.workflow-usage") }}' + (typeId ? '?transaction_type_id=' + typeId : '');

            fetch(endpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.name);
                    const data = json.data.map(d => d.count);

                    const ctx = document.getElementById('workflowUsageChart').getContext('2d');

                    // Destroy existing chart if it exists
                    if (transactionTypeChart) {
                        transactionTypeChart.destroy();
                    }

                    transactionTypeChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                backgroundColor: '#6366F1',
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                }
                            }
                        }
                    });
                })
                .catch(err => {
                    console.error('Failed to load transaction type stats', err);
                });
        }

        // Load initial chart
        loadTransactionTypeChart();

        // Add event listener for filter change
        if (transactionTypeFilter) {
            transactionTypeFilter.addEventListener('change', loadTransactionTypeChart);
        }

        // === Department Requests Pie Chart ===
        function loadDepartmentChart() {
            const deptEndpoint = '{{ route("admin.stats.department-requests") }}';
            fetch(deptEndpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                const labels = json.data.map(d => d.department);
                const data = json.data.map(d => d.count);

                // Generate colors for pie chart
                const colors = [
                    '#6366F1', '#8B5CF6', '#EC4899', '#F59E0B',
                    '#10B981', '#3B82F6', '#EF4444', '#14B8A6',
                    '#F97316', '#06B6D4', '#84CC16', '#A855F7'
                ];

                const ctx = document.getElementById('departmentRequestsChart').getContext('2d');
                new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Requests',
                            data,
                            backgroundColor: colors.slice(0, labels.length),
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    padding: 15,
                                    font: {
                                        size: 12
                                    },
                                    generateLabels: function(chart) {
                                        const data = chart.data;
                                        if (data.labels.length && data.datasets.length) {
                                            return data.labels.map((label, i) => {
                                                const value = data.datasets[0].data[i];
                                                const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                                                const percentage = ((value / total) * 100).toFixed(1);
                                                return {
                                                    text: `${label}: ${value} (${percentage}%)`,
                                                    fillStyle: data.datasets[0].backgroundColor[i],
                                                    hidden: false,
                                                    index: i
                                                };
                                            });
                                        }
                                        return [];
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return `${label}: ${value} requests (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            })
                .catch(err => {
                    console.error('Failed to load department requests stats', err);
                });
        }

        // === Transaction Status Bar Chart ===
        function loadStatusChart() {
            const statusEndpoint = '{{ route("admin.stats.transaction-status") }}';
            fetch(statusEndpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                const labels = json.data.map(d => d.status);
                const data = json.data.map(d => d.count);

                // Colors for status
                const statusColors = {
                    'Pending': '#F59E0B',
                    'In Progress': '#3B82F6',
                    'Completed': '#10B981',
                    'Resubmitted': '#8B5CF6',
                    'Cancelled': '#EF4444',
                    'Returned': '#F97316'
                };
                const backgroundColors = labels.map(label => statusColors[label] || '#6B7280');

                const ctx = document.getElementById('transactionStatusChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Transactions',
                            data,
                            backgroundColor: backgroundColors,
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        }
                    }
                });
            })
                .catch(err => {
                    console.error('Failed to load transaction status stats', err);
                });
        }

        // === Transaction Trends Chart ===
        let transactionTrendsChart = null;
        function loadTransactionTrendsChart() {
            const period = document.getElementById('trendPeriod')?.value || '30';
            const endpoint = '{{ route("admin.stats.transaction-trends") }}?days=' + period;

            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.date);
                    const data = json.data.map(d => d.count);

                    const ctx = document.getElementById('transactionTrendsChart').getContext('2d');

                    if (transactionTrendsChart) {
                        transactionTrendsChart.destroy();
                    }

                    transactionTrendsChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                borderColor: '#6366F1',
                                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                                fill: true,
                                tension: 0.4,
                                borderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12,
                                    titleColor: '#fff',
                                    bodyColor: '#fff'
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load transaction trends', err));
        }

        // === Processing Time by Department Chart ===
        function loadProcessingTimeChart() {
            const endpoint = '{{ route("admin.stats.processing-time-department") }}';

            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.department);
                    const data = json.data.map(d => parseFloat(d.avg_days));

                    const ctx = document.getElementById('processingTimeChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Avg. Days',
                                data,
                                backgroundColor: '#10B981',
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    ticks: { precision: 1 }
                                }
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12,
                                    callbacks: {
                                        label: function(context) {
                                            return context.parsed.x.toFixed(1) + ' days';
                                        }
                                    }
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load processing time stats', err));
        }

        // === Reviewer Performance Chart ===
        function loadReviewerPerformanceChart() {
            const endpoint = '{{ route("admin.stats.reviewer-performance") }}';

            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.reviewer);
                    const data = json.data.map(d => d.count);

                    const ctx = document.getElementById('reviewerPerformanceChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Reviews Completed',
                                data,
                                backgroundColor: '#8B5CF6',
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load reviewer performance', err));
        }

        // Trend period filter
        const trendPeriodFilter = document.getElementById('trendPeriod');
        if (trendPeriodFilter) {
            trendPeriodFilter.addEventListener('change', loadTransactionTrendsChart);
        }

        // === Refresh All Charts ===
        const refreshAllBtn = document.getElementById('refreshAllCharts');
        if (refreshAllBtn) {
            refreshAllBtn.addEventListener('click', function() {
                loadPerformanceMetrics();
                loadTransactionTypeChart();
                loadDepartmentChart();
                loadStatusChart();
                loadTransactionTrendsChart();
                loadProcessingTimeChart();
                loadReviewerPerformanceChart();
            });
        }

        // === Initial Load ===
        @if(auth()->user()->hasRole('Admin'))
            loadPerformanceMetrics();
            loadTransactionTypeChart();
            loadDepartmentChart();
            loadStatusChart();
            loadTransactionTrendsChart();
            loadProcessingTimeChart();
            loadReviewerPerformanceChart();

            // Auto-refresh every 5 minutes
            setInterval(function() {
                loadPerformanceMetrics();
                loadTransactionTypeChart();
                loadDepartmentChart();
                loadStatusChart();
                loadTransactionTrendsChart();
                loadProcessingTimeChart();
                loadReviewerPerformanceChart();
            }, 300000);
        @else
            // Load Head dashboard charts
            loadMyTransactionStatus();
            loadMyReviewActivity();
            loadMyTransactionTrends();

            // Auto-refresh every 5 minutes
            setInterval(function() {
                loadMyTransactionStatus();
                loadMyReviewActivity();
                loadMyTransactionTrends();
            }, 300000);
        @endif

        // === Head Dashboard Functions ===
        function loadMyTransactionStatus() {
            const endpoint = '/api/head/my-transaction-status';
            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.status);
                    const data = json.data.map(d => d.count);

                    const statusColors = {
                        'Pending': '#F59E0B',
                        'In Progress': '#3B82F6',
                        'Completed': '#10B981',
                        'Resubmitted': '#8B5CF6',
                        'Cancelled': '#EF4444'
                    };
                    const backgroundColors = labels.map(label => statusColors[label] || '#6B7280');

                    const ctx = document.getElementById('myTransactionStatusChart')?.getContext('2d');
                    if (!ctx) return;

                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels,
                            datasets: [{
                                data,
                                backgroundColor: backgroundColors,
                                borderWidth: 2,
                                borderColor: '#fff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        font: { size: 12 }
                                    }
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12,
                                    callbacks: {
                                        label: function(context) {
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                                            return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                        }
                                    }
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load my transaction status', err));
        }

        function loadMyReviewActivity() {
            const endpoint = '/api/head/my-review-activity';
            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.action);
                    const data = json.data.map(d => d.count);

                    const actionColors = {
                        'Approved': '#10B981',
                        'Rejected': '#EF4444',
                        'Returned': '#F59E0B'
                    };
                    const backgroundColors = labels.map(label => actionColors[label] || '#6B7280');

                    const ctx = document.getElementById('myReviewActivityChart')?.getContext('2d');
                    if (!ctx) return;

                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Reviews',
                                data,
                                backgroundColor: backgroundColors,
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load my review activity', err));
        }

        function loadMyTransactionTrends() {
            const endpoint = '/api/head/my-transaction-trends?days=30';
            fetch(endpoint, { credentials: 'same-origin' })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.date);
                    const data = json.data.map(d => d.count);

                    const ctx = document.getElementById('myTransactionTrendsChart')?.getContext('2d');
                    if (!ctx) return;

                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                borderColor: '#6366F1',
                                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                                fill: true,
                                tension: 0.4,
                                borderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 }
                                }
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12
                                }
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to load my transaction trends', err));
        }
        
        // Initialize Lucide icons
        lucide.createIcons();
    });
</script>
