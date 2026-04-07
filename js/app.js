// Chart instances
let categoryChart, productRevenueChart, ordersChart, customersChart, revenueChart;
let calendar;

// Load charts and calendar on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCharts();
    loadCalendar();
});

// Load chart data
async function loadCharts() {
    try {
        const data = window.chartData;
        if (!data) {
            throw new Error('Chart data is not available');
        }

        // Sales by Category Chart
        updateCategoryChart(data.salesByCategory);
        
        // Orders by Month Chart
        updateOrdersChart(data.ordersByMonth);
        
        // Product Revenue Chart
        updateProductRevenueChart(data.productRevenue);
        
        // Top Customers Chart
        updateCustomersChart(data.topCustomers);
        
        // Total Revenue by Year Chart
        updateRevenueChart(data.revenueByYear);
        
    } catch (error) {
        console.error('Error loading chart data:', error);
    }
}

// Load calendar events
async function loadCalendar() {
    try {
        const events = window.calendarEvents;
        if (!events) {
            throw new Error('Calendar data is not available');
        }

        const calendarEl = document.getElementById('calendar');
        calendarEl.innerHTML = ''; // Clear existing calendar
        
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listMonth'
            },
            events: events,
            eventClick: function(info) {
                showEventDetails(info.event);
            }
        });
        
        calendar.render();
        
    } catch (error) {
        console.error('Error loading calendar data:', error);
    }
}

// Update Category Sales Chart
function updateCategoryChart(data) {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    
    if (categoryChart) {
        categoryChart.destroy();
    }
    
    categoryChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Total Sales ($)',
                data: data.data,
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF',
                    '#FF9F40',
                    '#FF6384',
                    '#C9CBCF'
                ],
                borderColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF',
                    '#FF9F40',
                    '#FF6384',
                    '#C9CBCF'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Update Orders by Month Chart
function updateOrdersChart(data) {
    const ctx = document.getElementById('ordersChart').getContext('2d');
    
    if (ordersChart) {
        ordersChart.destroy();
    }
    
    ordersChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Order Count',
                    data: data.orderCounts,
                    borderColor: '#36A2EB',
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    tension: 0.1,
                    yAxisID: 'y'
                },
                {
                    label: 'Total Freight ($)',
                    data: data.freights,
                    borderColor: '#FF6384',
                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
                    tension: 0.1,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            interaction: {
                mode: 'index',
                intersect: false
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left'
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
}

// Update Top Customers Chart
function updateCustomersChart(data) {
    const ctx = document.getElementById('customersChart').getContext('2d');
    
    if (customersChart) {
        customersChart.destroy();
    }
    
    customersChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Total Sales ($)',
                data: data.data,
                backgroundColor: '#36A2EB',
                borderColor: '#36A2EB',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Update Revenue by Product Chart
function updateProductRevenueChart(data) {
    const ctx = document.getElementById('productRevenueChart').getContext('2d');
    if (productRevenueChart) {
        productRevenueChart.destroy();
    }

    productRevenueChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Revenue ($)',
                data: data.data,
                backgroundColor: 'rgba(75, 192, 192, 0.6)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Update Total Revenue by Year Chart
function updateRevenueChart(data) {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    if (revenueChart) {
        revenueChart.destroy();
    }
    
    revenueChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Total Revenue ($)',
                data: data.data,
                backgroundColor: 'rgba(75, 192, 192, 0.6)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Show event details in a modal or alert
function showEventDetails(event) {
    const props = event.extendedProps;
    const details = `Order #${props.orderID}\n` +
        `Customer: ${props.customer}\n` +
        `Total Order Value: $${props.totalAmount}\n` +
        `Freight: $${props.freight}\n` +
        `Shipped: ${props.shippedDate || 'Pending'}`;
    alert(details);
}
