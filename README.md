# Northwind Dashboard - SIA Lab 10 Setup Guide

## Project Overview
This application demonstrates querying Northwind data with visualization using charts and calendar, along with Redis caching for performance optimization.

**Features:**
- Sales by Category Chart
- Orders by Month Chart
- Top 10 Customers by Sales Chart
- Interactive Order Calendar
- Performance Benchmarking (Raw vs Cached queries)
- Real-time metrics display

---

## Part 1: Setup Instructions

### Step 1: Import Northwind Database

1. **Download the Northwind SQL file:**
   - Go to: https://github.com/slidescope/data/blob/master/northwind-mysql.sql
   - Click "Raw" and save the file as `northwind-mysql.sql`

2. **Import into MySQL:**
   - Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
   - Click "Import" tab
   - Choose the `northwind-mysql.sql` file
   - Click "Go" to import

   **Or via Command Line:**
   ```bash
   mysql -u root -p < northwind-mysql.sql
   ```

3. **Verify the import:**
   - In phpMyAdmin, you should see the `northwind` database with tables like:
     - Orders
     - Customers
     - Products
     - Categories
     - Order_Details
     - Employees
     - etc.

---

### Step 2: Install Redis

#### Option A: Windows Installation (Recommended)

1. **Download Redis for Windows:**
   - Visit: https://redis.io/docs/latest/operate/oss_and_stack/install/archive/install-redis/install-redis-on-windows/
   - Download the Windows executable package

2. **Install Redis:**
   - Extract the ZIP file to a location (e.g., `C:\redis`)
   - Open Command Prompt as Administrator
   - Navigate to the Redis folder: `cd C:\redis`
   - Run: `redis-server.exe`

3. **Verify Redis is running:**
   - You should see: `The server is now ready to accept connections on port 6379`

4. **(Optional) Run Redis as a Service:**
   ```bash
   redis-server.exe --service-install
   redis-server.exe --service-start
   ```

#### Option B: Using Windows Subsystem for Linux (WSL)
```bash
wsl
sudo apt-get update
sudo apt-get install redis-server
redis-server
```

#### Option C: Using Docker (If Docker is installed)
```bash
docker run -d -p 6379:6379 redis:latest
```

---

### Step 3: Install PHP Redis Extension

1. **Check if Redis extension is installed:**
   - Open Command Prompt
   - Run: `php -m | findstr redis` (Windows)
   - If it shows `redis`, you're good!

2. **If not installed:**
   - Download the PHP Redis DLL from: https://pecl.php.net/package/redis
   - Copy the `.dll` file to your PHP `ext` folder
   - Edit `php.ini` and add: `extension=php_redis.dll`
   - Restart Apache

---

## Part 2: Application Structure

```
SIA10TOLEDANO/
├── index.php               # Main dashboard page
├── config.php              # Database & Redis configuration
├── api/
│   ├── chart_data.php      # API: Chart data with cache support
│   ├── calendar_data.php   # API: Calendar events with cache support
│   └── benchmark.php       # API: Performance benchmarking
├── js/
│   └── app.js              # Frontend JavaScript logic
└── css/
    └── style.css           # Custom styling
```

---

## Part 3: Running the Application

1. **Make sure XAMPP is running:**
   - Start Apache and MySQL from XAMPP Control Panel

2. **Make sure Redis is running:**
   - Keep the Redis server running in a terminal

3. **Open the application:**
   - Go to: `http://localhost/SIA10TOLEDANO/`

---

## Part 4: Using the Dashboard

### Charts Section
- **Sales by Category:** Bar chart showing total sales per product category
- **Orders by Month:** Line chart with order count and freight costs over time
- **Top 10 Customers:** Horizontal bar chart of highest-selling customers

### Calendar Section
- Click on any date to see orders placed that day
- Green dots indicate dates with orders
- Click an event to see order details

### Performance Testing
1. **Enable/Disable Caching:**
   - Check "Use Cache" checkbox above each section
   - Metrics show query time and whether data came from cache

2. **Run Benchmark:**
   - Click "Run Benchmark" button
   - Compares raw query performance vs Redis caching
   - Shows improvement percentage

---

## Part 5: API Endpoints

### GET `/api/chart_data.php`
**Parameters:**
- `cache=true|false` - Use Redis cache
- `metrics=true|false` - Include performance metrics

**Response:** JSON with:
- `salesByCategory`: Category names and sales amounts
- `ordersByMonth`: Monthly order counts and freight costs
- `topCustomers`: Top 10 customer names and sales
- `metrics`: (Optional) Query time, cache status

### GET `/api/calendar_data.php`
**Parameters:**
- `cache=true|false` - Use Redis cache
- `metrics=true|false` - Include performance metrics

**Response:** JSON array of events or JSON object with:
- `events`: Array of calendar events
- `metrics`: (Optional) Query time, cache status, event count

### GET `/api/benchmark.php`
**Response:** JSON with performance statistics:
- Raw query times (chart and calendar)
- Cached query times
- Average, min, max execution times
- Improvement percentages

---

## Part 6: Troubleshooting

### "Connection failed" error
- Verify MySQL is running
- Check database credentials in `config.php`
- Ensure `northwind` database exists

### Redis connection errors
- Verify Redis is running on port 6379
- Check REDIS_HOST and REDIS_PORT in `config.php`
- Install Redis PHP extension if not present

### Charts not loading
- Check browser console for errors (F12)
- Verify Chart.js library loaded correctly
- Check API response in Network tab

### Calendar not showing
- Verify calendar data API is accessible
- Check browser console for JavaScript errors
- Ensure FullCalendar library loaded

---

## Part 7: Learning Objectives Checklist

- [x] Query and display Northwind data using chart diagram libraries (Chart.js)
- [x] Query and display Northwind orders in a calendar UI (FullCalendar.js)
- [x] Measure SQL query performance using standard tools (microtime())
- [x] Improve performance using Redis caching
- [x] Compare raw query vs cached query benchmarks

---

## Additional Resources

- Chart.js Documentation: https://www.chartjs.org/
- FullCalendar Documentation: https://fullcalendar.io/
- Redis Documentation: https://redis.io/docs/latest/
- Northwind Database: https://github.com/slidescope/data

---

## Notes

- Redis cache timeout: 1 hour (3600 seconds)
- Benchmark runs 5 iterations of each query type
- All monetary values are rounded to 2 decimal places
- Timestamps use system timezone

