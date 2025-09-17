// Chart.js initialization for Dashboard
let chartInstance = null;

// Initialize Charts Function
window.initializeCharts = function(region = 'all') {
    console.log('Initializing charts for region:', region);
    
    const canvas = document.getElementById('lossTrendChart');
    if (!canvas) {
        console.error('Chart canvas not found');
        return;
    }

    const ctx = canvas.getContext('2d');
    
    // Get current time period selection
    const timePeriodSelect = document.getElementById('timePeriodSelect');
    const timePeriod = timePeriodSelect ? timePeriodSelect.value : '7_hari';
    
    console.log('Fetching chart data for region:', region, 'period:', timePeriod);
    
    // Destroy existing chart if it exists
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
    
    // Show loading state
    canvas.style.opacity = '0.5';
    
    // Fetch data from API
    const apiUrl = new URL('/api/dashboard/chart-data', window.location.origin);
    apiUrl.searchParams.set('region', region);
    apiUrl.searchParams.set('time_period', timePeriod);
    
    fetch(apiUrl.toString(), {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        credentials: 'same-origin'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Chart data received:', data);
        
        if (data.error) {
            throw new Error(data.message || 'Failed to fetch chart data');
        }
        
        // Create the chart
        chartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels || [],
                datasets: [
                    {
                        label: 'Jaringan ONLINE',
                        data: data.online || [],
                        borderColor: '#48BB78',
                        backgroundColor: 'rgba(72, 187, 120, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#48BB78',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    },
                    {
                        label: 'Jaringan LOS',
                        data: data.loss || [],
                        borderColor: '#E4002B',
                        backgroundColor: 'rgba(228, 0, 43, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#E4002B',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    },
                    {
                        label: 'Jaringan OFFLINE',
                        data: data.offline || [],
                        borderColor: '#ED8936',
                        backgroundColor: 'rgba(237, 137, 54, 0.1)',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: '#ED8936',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    title: {
                        display: true,
                        text: `Tren Jaringan ${region === 'all' ? 'Semua Wilayah' : region}`,
                        font: {
                            size: 16,
                            weight: 'bold'
                        },
                        color: '#333333'
                    },
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        borderColor: '#E2E8F0',
                        borderWidth: 1,
                        cornerRadius: 6,
                        displayColors: true,
                        callbacks: {
                            title: function(tooltipItems) {
                                return `Tanggal: ${tooltipItems[0].label}`;
                            },
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y.toLocaleString()} jaringan`;
                            },
                            footer: function(tooltipItems) {
                                const total = tooltipItems.reduce((sum, item) => sum + item.parsed.y, 0);
                                return `Total: ${total.toLocaleString()} jaringan`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Tanggal',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.1)'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Jumlah Jaringan',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        beginAtZero: true,
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.1)'
                        },
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                },
                elements: {
                    point: {
                        hoverRadius: 8
                    }
                }
            }
        });
        
        // Remove loading state
        canvas.style.opacity = '1';
        
        console.log('Chart created successfully');
        
        // Show debug info if available
        if (data.debug_info) {
            console.log('Chart debug info:', data.debug_info);
        }
    })
    .catch(error => {
        console.error('Error loading chart data:', error);
        
        // Remove loading state
        canvas.style.opacity = '1';
        
        // Show error message on canvas
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#666666';
        ctx.font = '16px Poppins, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('Gagal memuat data grafik', canvas.width / 2, canvas.height / 2 - 10);
        ctx.fillText(`Error: ${error.message}`, canvas.width / 2, canvas.height / 2 + 20);
    });
};

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Check if we're on dashboard page
    if (document.getElementById('lossTrendChart')) {
        console.log('Dashboard detected, initializing charts...');
        // Small delay to ensure everything is loaded
        setTimeout(() => {
            window.initializeCharts('all');
        }, 100);
    }
});