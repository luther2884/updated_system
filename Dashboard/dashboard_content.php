<?php
// Start session only if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// --- Dashboard Counters ---
$result = $conn->query("SELECT COUNT(*) AS total_inmates FROM inmates");
$totalInmates = ($row = $result->fetch_assoc()) ? (int) $row['total_inmates'] : 0;

$result = $conn->query("SELECT COUNT(*) AS total_cells FROM cells");
$totalCells = ($row = $result->fetch_assoc()) ? (int) $row['total_cells'] : 0;

// today's Visitors
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) FROM visitors WHERE DATE(check_in_time) = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$stmt->bind_result($todaysVisitors);
$stmt->fetch();
$stmt->close();
$todaysVisitors = (int) ($todaysVisitors ?? 0);

// Today's Bookings
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE DATE(booked_at) = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$stmt->bind_result($todaysBookings);
$stmt->fetch();
$stmt->close();
$todaysBookings = (int) ($todaysBookings ?? 0);

$result = $conn->query("SELECT COUNT(*) AS upcoming_events FROM events WHERE event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
$upcomingEvents = ($row = $result->fetch_assoc()) ? (int) $row['upcoming_events'] : 0;

// --- Analytics Data ---
// 1. Crime Distribution
$crimeData = [];
$result = $conn->query("SELECT crime, COUNT(*) AS count FROM inmates GROUP BY crime");
while ($row = $result->fetch_assoc()) {
    $crimeData[] = [$row['crime'], (int) $row['count']];
}

// 2. Inmates by Gender
$genderData = [];
$result = $conn->query("SELECT gender, COUNT(*) AS count FROM inmates GROUP BY gender");
while ($row = $result->fetch_assoc()) {
    $genderData[] = [$row['gender'], (int) $row['count']];
}

// 3. Cells Occupancy
$cellsData = [];
$result = $conn->query("SELECT cell_number, current_occupancy FROM cells");
while ($row = $result->fetch_assoc()) {
    $cellsData[] = [$row['cell_number'], (int) $row['current_occupancy']];
}

// 4. Inmates Age Groups (example: <20, 20-29, 30-39, 40+)
$ageGroups = [
    '<20' => 0,
    '20-29' => 0,
    '30-39' => 0,
    '40+' => 0
];
$result = $conn->query("SELECT age FROM inmates");
while ($row = $result->fetch_assoc()) {
    $age = (int) $row['age'];
    if ($age < 20)
        $ageGroups['<20']++;
    elseif ($age < 30)
        $ageGroups['20-29']++;
    elseif ($age < 40)
        $ageGroups['30-39']++;
    else
        $ageGroups['40+']++;
}
?>

<div class="row-1-cards">
    <div class="title-text">
        <h2>DASHBOARD</h2>
    </div>
    <div class="row-1-cards-content">
        <div class="cards-1">
            <img src="../Assets/images/booking-colored.png" height="35" width="35" alt="Booking Icon" />
            <h1><?php echo $todaysBookings; ?></h1>
            <p>Today's Booking</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/visitor-colored.png" height="35" width="35" alt="Visitor Icon" />
            <h1><?php echo $todaysVisitors; ?></h1>
            <p>Today's Visitor</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/inmate-colored.png" height="35" width="35" alt="Inmate Icon" />
            <h1><?php echo $totalInmates; ?></h1>
            <p>Total Inmates</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/prison.png" height="35" width="35" alt="Cell Icon" />
            <h1><?php echo $totalCells; ?></h1>
            <p>Total Cells</p>
        </div>
        <div class="cards-1">
            <img src="../Assets/images/event.png" height="35" width="35" alt="Event Icon" />
            <h1><?php echo $upcomingEvents; ?></h1>
            <p>Upcoming Events</p>
        </div>
    </div>
</div>

<div class="row-2-cards">
    <div class="row-2-cards-content">
        <div class="big-card">
            <div id="barchart_values" style="width: 100%; height: auto;"></div>
        </div>
        <div class="col-2-cards">
            <div class="cards-2">
                <div id="crime_piechart" style="width: 100%; height: auto;"></div>
            </div>
            <div class="cards-2">
                <div id="gender_piechart" style="width: 100%; height: auto;"></div>
            </div>
            <div class="cards-2">
                <div id="cells_barchart" style="width: 100%; height: auto;"></div>
            </div>
            <div class="cards-2">
                <div id="age_barchart" style="width: 100%; height: auto;"></div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    (function () {
        // Enhanced chart loading with error handling and retry logic
        let chartLoadAttempts = 0;
        const maxChartAttempts = 3;
        let googleChartsLoading = false;

        function ensureGoogleChartsLoaded(callback) {
            // If google.charts is already available, call back immediately
            if (typeof google !== 'undefined' && google.charts) {
                return callback();
            }

            // If loader is already being added, just poll for availability
            if (googleChartsLoading) {
                const poll = setInterval(() => {
                    if (typeof google !== 'undefined' && google.charts) {
                        clearInterval(poll);
                        callback();
                    }
                }, 500);
                return;
            }

            // Dynamically load the Google Charts loader script
            googleChartsLoading = true;
            const s = document.createElement('script');
            s.src = 'https://www.gstatic.com/charts/loader.js';
            s.async = true;
            s.onload = () => {
                console.log('Google Charts loader loaded');
                // Once loader is present, initialize the charts package and then callback
                try {
                    google.charts.load('current', { packages: ['corechart'] });
                    google.charts.setOnLoadCallback(() => callback());
                } catch (err) {
                    console.error('Error initializing Google Charts after loader load:', err);
                    // fallback: still call callback to allow drawCharts to attempt and handle errors
                    callback();
                }
            };
            s.onerror = () => {
                console.error('Failed to load Google Charts loader script');
                googleChartsLoading = false;
                callback();
            };
            document.head.appendChild(s);
        }

        function loadCharts() {
            chartLoadAttempts++;
            console.log('Loading Google Charts, attempt:', chartLoadAttempts);

            ensureGoogleChartsLoaded(() => {
                if (typeof google === 'undefined' || !google.charts) {
                    console.error('Google Charts not available after loader');
                    if (chartLoadAttempts < maxChartAttempts) {
                        console.log('Retrying chart load in 2 seconds...');
                        setTimeout(loadCharts, 2000);
                    } else {
                        showChartError();
                    }
                    return;
                }

                // At this point google.charts should be available; load packages and draw
                google.charts.load('current', {
                    'packages': ['corechart'],
                    'callback': drawCharts
                });
            });
        }

        function drawCharts() {
            try {
                console.log('Drawing charts...');

                // 1. Crime Distribution Pie Chart
                var crimeData = google.visualization.arrayToDataTable([
                    ['Crime', 'Count'],
                    <?php foreach ($crimeData as $c) {
                        echo "['" . $c[0] . "', " . $c[1] . "],";
                    } ?>
                ]);
                var crimeOptions = {
                    title: 'Crime Distribution',
                    pieHole: 0.4,
                    backgroundColor: 'transparent',
                    titleTextStyle: { fontSize: 14 }
                };
                var crimeChart = new google.visualization.PieChart(document.getElementById('crime_piechart'));
                crimeChart.draw(crimeData, crimeOptions);

                // 2. Gender Pie Chart
                var genderData = google.visualization.arrayToDataTable([
                    ['Gender', 'Count'],
                    <?php foreach ($genderData as $g) {
                        echo "['" . $g[0] . "', " . $g[1] . "],";
                    } ?>
                ]);
                var genderOptions = {
                    title: 'Inmates by Gender',
                    pieHole: 0.4,
                    backgroundColor: 'transparent',
                    titleTextStyle: { fontSize: 14 }
                };
                var genderChart = new google.visualization.PieChart(document.getElementById('gender_piechart'));
                genderChart.draw(genderData, genderOptions);

                // 3. Cells Occupancy Bar Chart
                var cellsData = google.visualization.arrayToDataTable([
                    ['Cell', 'Occupancy'],
                    <?php foreach ($cellsData as $cell) {
                        echo "['" . $cell[0] . "', " . $cell[1] . "],";
                    } ?>
                ]);
                var cellsOptions = {
                    title: 'Cells Occupancy',
                    legend: { position: 'none' },
                    backgroundColor: 'transparent',
                    titleTextStyle: { fontSize: 14 }
                };
                var cellsChart = new google.visualization.ColumnChart(document.getElementById('cells_barchart'));
                cellsChart.draw(cellsData, cellsOptions);

                // 4. Age Group Bar Chart
                var ageData = google.visualization.arrayToDataTable([
                    ['Age Group', 'Count'],
                    <?php foreach ($ageGroups as $group => $count) {
                        echo "['" . $group . "', " . $count . "],";
                    } ?>
                ]);
                var ageOptions = {
                    title: 'Inmates by Age Group',
                    legend: { position: 'none' },
                    backgroundColor: 'transparent',
                    titleTextStyle: { fontSize: 14 }
                };
                var ageChart = new google.visualization.ColumnChart(document.getElementById('age_barchart'));
                ageChart.draw(ageData, ageOptions);

                // 5. Main Bar Chart - Inmate Population by Gender (for big-card area)
                // Process gender data to ensure proper order and handle missing values
                var genderCounts = { 'Male': 0, 'Female': 0, 'Other': 0 };
                <?php
                foreach ($genderData as $gender) {
                    echo "genderCounts['" . $gender[0] . "'] = " . $gender[1] . ";";
                }
                ?>

                var mainBarData = google.visualization.arrayToDataTable([
                    ['Gender', 'Population', { role: 'style' }],
                    ['Male', genderCounts['Male'], '#3c49d2ff'],
                    ['Female', genderCounts['Female'], 'red'],
                    ['Other', genderCounts['Other'], 'gold']
                ]);

                var mainBarView = new google.visualization.DataView(mainBarData);
                mainBarView.setColumns([0, 1, {
                    calc: 'stringify',
                    sourceColumn: 1,
                    type: 'string',
                    role: 'annotation'
                }, 2]);

                var mainBarOptions = {
                    title: 'Inmate Population by Gender',
                    hAxis: {
                        title: 'Number of Inmates',
                        titleTextStyle: { color: '#333' }
                    },
                    vAxis: {
                        title: 'Gender'
                    },
                    backgroundColor: 'transparent',
                    titleTextStyle: { fontSize: 16, bold: true },
                    legend: { position: 'none' },
                    bar: { groupWidth: '75%' }
                };

                var mainBarChart = new google.visualization.BarChart(document.getElementById('barchart_values'));
                mainBarChart.draw(mainBarView, mainBarOptions);

                console.log('Charts drawn successfully');
            } catch (error) {
                console.error('Error drawing charts:', error);
                if (chartLoadAttempts < maxChartAttempts) {
                    console.log('Retrying chart draw in 2 seconds...');
                    setTimeout(drawCharts, 2000);
                } else {
                    showChartError();
                }
            }
        }

        function showChartError() {
            console.log('Showing chart error message');
            const chartContainers = [
                'crime_piechart', 'gender_piechart', 'cells_barchart', 'age_barchart', 'barchart_values'
            ];

            chartContainers.forEach(containerId => {
                const container = document.getElementById(containerId);
                if (container) {
                    container.innerHTML = `
                <div style="text-align: center; padding: 20px; color: #666; font-size: 12px;">
                    <i class="fa-solid fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 10px; color: #f39c12;"></i>
                    <p>Chart failed to load</p>
                    <p style="font-size: 10px;">Check your internet connection</p>
                </div>
            `;
                }
            });
        }

        // Immediately attempt to load charts (works when this HTML is injected dynamically)
        try {
            console.log('Starting chart load...');
            loadCharts();
        } catch (err) {
            console.warn('Immediate chart load failed, will retry:', err);
        }

        // Fallback: try loading charts after a delay in case loader is slow
        setTimeout(function () {
            if (typeof google === 'undefined' || !google.charts) {
                console.log('Fallback chart loading...');
                loadCharts();
            }
        }, 3000);
    })();
</script>

<!-- Recent Activities Section -->
<div class="recent-activities-section">
    <div class="recent-activities-header">
        <h3>Recent Activities</h3>
        <a href="../ActivityLog/activity_log.php" class="view-all-activities">View All Activities</a>
    </div>
    <div id="recentActivitiesList" class="recent-activities-list">
        <div style="text-align: center; padding: 20px; color: #7f8c8d;">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 1.5rem; margin-bottom: 10px;"></i>
            <p>Loading recent activities...</p>
        </div>
    </div>
</div>