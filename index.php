<?php
require_once 'config.php';

$redis = getRedis();

$chartData = null;
if ($redis) {
    $cached = $redis->get('northwind_chart_data');
    if ($cached) {
        $chartData = json_decode($cached, true);
    }
}

if (!$chartData) {
    // Sales by Category
    $sql = "SELECT Categories.CategoryName, SUM(Order_Details.Quantity * Order_Details.UnitPrice) as TotalSales
            FROM Categories
            JOIN Products ON Categories.CategoryID = Products.CategoryID
            JOIN Order_Details ON Products.ProductID = Order_Details.ProductID
            GROUP BY Categories.CategoryID, Categories.CategoryName
            ORDER BY TotalSales DESC";
    $result = $conn->query($sql);
    $categories = [];
    $sales = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['CategoryName'];
            $sales[] = round($row['TotalSales'], 2);
        }
    }

    // Revenue by Product
    $sql = "SELECT Products.ProductName, SUM(Order_Details.Quantity * Order_Details.UnitPrice) as revenue
            FROM Products
            JOIN Order_Details ON Products.ProductID = Order_Details.ProductID
            GROUP BY Products.ProductID, Products.ProductName
            ORDER BY revenue DESC
            LIMIT 10";
    $result = $conn->query($sql);
    $products = [];
    $productRevenue = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row['ProductName'];
            $productRevenue[] = round($row['revenue'], 2);
        }
    }

    // Orders by Month
    $sql = "SELECT DATE_FORMAT(OrderDate, '%Y-%m') as Month, COUNT(*) as OrderCount, SUM(Freight) as TotalFreight
            FROM Orders
            WHERE OrderDate IS NOT NULL
            GROUP BY DATE_FORMAT(OrderDate, '%Y-%m')
            ORDER BY Month ASC";
    $result = $conn->query($sql);
    $months = [];
    $orderCounts = [];
    $freights = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $months[] = $row['Month'];
            $orderCounts[] = (int)$row['OrderCount'];
            $freights[] = round($row['TotalFreight'], 2);
        }
    }

    // Top 10 Customers by Sales
    $sql = "SELECT Customers.CompanyName, SUM(Order_Details.Quantity * Order_Details.UnitPrice) as TotalSales
            FROM Customers
            JOIN Orders ON Customers.CustomerID = Orders.CustomerID
            JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
            GROUP BY Customers.CustomerID, Customers.CompanyName
            ORDER BY TotalSales DESC
            LIMIT 10";
    $result = $conn->query($sql);
    $customers = [];
    $customerSales = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row['CompanyName'];
            $customerSales[] = round($row['TotalSales'], 2);
        }
    }

    // Total Revenue by Year
    $sql = "SELECT YEAR(Orders.OrderDate) as year, SUM(Order_Details.Quantity * Order_Details.UnitPrice) as total_revenue
            FROM Orders
            JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
            WHERE Orders.OrderDate IS NOT NULL
            GROUP BY YEAR(Orders.OrderDate)
            ORDER BY year ASC";
    $result = $conn->query($sql);
    $years = [];
    $revenue = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $years[] = $row['year'];
            $revenue[] = round($row['total_revenue'], 2);
        }
    }

    $chartData = [
        'salesByCategory' => [
            'labels' => $categories,
            'data' => $sales
        ],
        'productRevenue' => [
            'labels' => $products,
            'data' => $productRevenue
        ],
        'ordersByMonth' => [
            'labels' => $months,
            'orderCounts' => $orderCounts,
            'freights' => $freights
        ],
        'topCustomers' => [
            'labels' => $customers,
            'data' => $customerSales
        ],
        'revenueByYear' => [
            'labels' => $years,
            'data' => $revenue
        ]
    ];

    if ($redis) {
        $redis->setex('northwind_chart_data', 3600, json_encode($chartData));
    }
}

$calendarEvents = null;
if ($redis) {
    $cached = $redis->get('northwind_calendar_data');
    if ($cached) {
        $calendarEvents = json_decode($cached, true);
    }
}

if (!$calendarEvents) {
    $sql = "SELECT
            Orders.OrderID,
            Orders.CustomerID,
            Customers.CompanyName,
            Orders.OrderDate,
            Orders.ShippedDate,
            Orders.Freight,
            SUM(Order_Details.Quantity * Order_Details.UnitPrice) as TotalAmount
            FROM Orders
            LEFT JOIN Customers ON Orders.CustomerID = Customers.CustomerID
            LEFT JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
            WHERE Orders.OrderDate IS NOT NULL
            GROUP BY Orders.OrderID, Orders.CustomerID, Customers.CompanyName, Orders.OrderDate, Orders.ShippedDate, Orders.Freight
            ORDER BY Orders.OrderDate DESC";
    $result = $conn->query($sql);
    $calendarEvents = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $calendarEvents[] = [
                'id' => $row['OrderID'],
                'title' => 'Order #' . $row['OrderID'] . ' - ' . $row['CompanyName'] . ' ($' . number_format($row['TotalAmount'], 2) . ')',
                'start' => date('Y-m-d', strtotime($row['OrderDate'])),
                'extendedProps' => [
                    'customerID' => $row['CustomerID'],
                    'customer' => $row['CompanyName'],
                    'orderID' => $row['OrderID'],
                    'freight' => round($row['Freight'], 2),
                    'totalAmount' => round($row['TotalAmount'], 2),
                    'shippedDate' => $row['ShippedDate']
                ]
            ];
        }
    }
    if ($redis) {
        $redis->setex('northwind_calendar_data', 3600, json_encode($calendarEvents));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Northwind Dashboard - SIA Lab 10</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet" />
    
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">Northwind Data Dashboard</span>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="page-header p-4 rounded-4 bg-white shadow-sm">
                    <h1 class="mb-2">Northwind Data Dashboard</h1>
                    <p class="text-muted mb-0">Insights into sales, orders, customer performance, and order history with cache-aware reporting.</p>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">1. Sales Performance Reports (Core Analytics)</h3>
                                <h5 class="mb-1 text-secondary">1.1 Total Revenue</h5>
                                <p class="report-description mb-1"><strong>What it shows:</strong> Annual business performance</p>
                                <p class="report-description mb-0"><strong>Metric:</strong> SUM of all sales per year</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Bar chart</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">SQL Query</h6>
                                    <pre class="sql-query">SELECT YEAR(Orders.OrderDate) AS year,
       SUM(Order_Details.Quantity * Order_Details.UnitPrice) AS total_revenue
FROM Orders
JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
WHERE Orders.OrderDate IS NOT NULL
GROUP BY YEAR(Orders.OrderDate)
ORDER BY year ASC;</pre>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">Chart Preview</h6>
                                    <canvas id="revenueChart" width="400" height="220"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">2. Product Performance Reports</h3>
                                <h5 class="mb-1 text-secondary">2.1 Best-Selling Products</h5>
                                <p class="report-description mb-0"><strong>What it shows:</strong> Demand distribution by product</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Bar chart</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">SQL Query</h6>
                                    <pre class="sql-query">SELECT Categories.CategoryName AS category,
       SUM(Order_Details.Quantity * Order_Details.UnitPrice) AS TotalSales
FROM Categories
JOIN Products ON Categories.CategoryID = Products.CategoryID
JOIN Order_Details ON Products.ProductID = Order_Details.ProductID
GROUP BY Categories.CategoryID, Categories.CategoryName
ORDER BY TotalSales DESC;</pre>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">Chart Preview</h6>
                                    <canvas id="categoryChart" width="400" height="220"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">2. Product Performance Reports</h3>
                                <h5 class="mb-1 text-secondary">2.2 Revenue by Product</h5>
                                <p class="report-description mb-0"><strong>What it shows:</strong> Revenue generated by top products</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Bar chart</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">SQL Query</h6>
                                    <pre class="sql-query">SELECT Products.ProductName AS product,
       SUM(Order_Details.Quantity * Order_Details.UnitPrice) AS revenue
FROM Products
JOIN Order_Details ON Products.ProductID = Order_Details.ProductID
GROUP BY Products.ProductID, Products.ProductName
ORDER BY revenue DESC
LIMIT 10;</pre>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">Chart Preview</h6>
                                    <canvas id="productRevenueChart" width="400" height="220"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">2. Product Performance Reports</h3>
                                <h5 class="mb-1 text-secondary">2.3 Orders by Month</h5>
                                <p class="report-description mb-0"><strong>What it shows:</strong> Monthly order volume and freight trends</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Line chart</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">SQL Query</h6>
                                    <pre class="sql-query">SELECT DATE_FORMAT(OrderDate, '%Y-%m') AS Month,
       COUNT(*) AS OrderCount,
       SUM(Freight) AS TotalFreight
FROM Orders
WHERE OrderDate IS NOT NULL
GROUP BY DATE_FORMAT(OrderDate, '%Y-%m')
ORDER BY Month ASC;</pre>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">Chart Preview</h6>
                                    <canvas id="ordersChart" width="400" height="220"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">3. Customer Analytics</h3>
                                <h5 class="mb-1 text-secondary">3.1 Top 10 Customers by Sales</h5>
                                <p class="report-description mb-0"><strong>What it shows:</strong> Highest customer spend</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Horizontal bar chart</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-4 align-items-start">
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">SQL Query</h6>
                                    <pre class="sql-query">SELECT Customers.CompanyName AS companyname,
       SUM(Order_Details.Quantity * Order_Details.UnitPrice) AS total_spent
FROM Customers
JOIN Orders ON Customers.CustomerID = Orders.CustomerID
JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
GROUP BY Customers.CustomerID, Customers.CompanyName
ORDER BY total_spent DESC
LIMIT 10;</pre>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="report-box">
                                    <h6 class="report-box-title">Chart Preview</h6>
                                    <canvas id="customersChart" width="400" height="220"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card report-card">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-start align-items-md-center">
                            <div>
                                <h3 class="card-title mb-2">4. Order Calendar</h3>
                                <h5 class="mb-1 text-secondary">Calendar View of Orders</h5>
                                <p class="report-description mb-0"><strong>What it shows:</strong> All orders plotted by OrderDate with customer and order value details.</p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Best for: Calendar</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <h6 class="report-box-title">SQL Query</h6>
                        <pre class="sql-query">SELECT Orders.OrderID,
       Customers.CompanyName,
       Orders.OrderDate,
       SUM(Order_Details.Quantity * Order_Details.UnitPrice) AS TotalAmount
FROM Orders
JOIN Customers ON Orders.CustomerID = Customers.CustomerID
JOIN Order_Details ON Orders.OrderID = Order_Details.OrderID
WHERE Orders.OrderDate IS NOT NULL
GROUP BY Orders.OrderID, Customers.CompanyName, Orders.OrderDate
ORDER BY Orders.OrderDate ASC;</pre>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card calendar-card h-100">
                    <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
                        <h5 class="card-title mb-0">Order Calendar</h5>
                        <small class="text-muted">Click an event to view order details.</small>
                    </div>
                    <div class="card-body p-3">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    
    <script>
        window.chartData = <?= json_encode($chartData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
        window.calendarEvents = <?= json_encode($calendarEvents, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
    </script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="js/app.js"></script>
</body>
</html>
