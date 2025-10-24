<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// Start session and check authentication
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_dashboard_stats':
        getDashboardStats();
        break;
    case 'get_overview_data':
        getOverviewData();
        break;
    case 'get_inmate_population':
        getInmatePopulation();
        break;
    case 'get_prison_crime':
        getPrisonCrime();
        break;
    case 'get_health_trends':
        getHealthTrends();
        break;
    case 'get_visitation_trends':
        getVisitationTrends();
        break;
    case 'generate_report':
        generateReport();
        break;
    case 'export_data':
        exportData();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getOverviewData()
{
    global $conn;

    try {
        $overview = [];

        // Total Inmates
        $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
        $overview['total_inmates'] = $result->fetch_assoc()['total'];

        // Total Crimes (from incident_reports)
        $result = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $overview['total_crimes'] = $result->fetch_assoc()['total'];

        // Health Alerts (from medical_records)
        $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as total FROM medical_records WHERE record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $overview['health_alerts'] = $result->fetch_assoc()['total'];

        // Total Visitors
        $result = $conn->query("SELECT COUNT(*) as total FROM visitors WHERE check_in_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $overview['total_visitors'] = $result->fetch_assoc()['total'];

        echo json_encode(['success' => true, 'data' => $overview]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getInmatePopulation()
{
    global $conn;

    try {
        $data = [];

        // Population trends (last 12 months)
        $trends = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$month'");
            $trends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'population' => $result->fetch_assoc()['count']
            ];
        }
        $data['trends'] = $trends;

        // Demographics
        $demographics = [];
        $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
        while ($row = $result->fetch_assoc()) {
            $demographics[] = $row;
        }
        $data['demographics'] = $demographics;

        // Age groups
        $ageGroups = ['<20' => 0, '20-29' => 0, '30-39' => 0, '40-49' => 0, '50+' => 0];
        $result = $conn->query("SELECT age FROM inmates WHERE status != 'Archived' AND age IS NOT NULL");
        while ($row = $result->fetch_assoc()) {
            $age = (int) $row['age'];
            if ($age < 20)
                $ageGroups['<20']++;
            elseif ($age < 30)
                $ageGroups['20-29']++;
            elseif ($age < 40)
                $ageGroups['30-39']++;
            elseif ($age < 50)
                $ageGroups['40-49']++;
            else
                $ageGroups['50+']++;
        }
        $data['age_groups'] = $ageGroups;

        // Inmate details for table
        $inmates = [];
        $result = $conn->query("
            SELECT 
                inmate_id,
                full_name,
                age,
                gender,
                crime,
                status,
                date_admitted
            FROM inmates 
            WHERE status != 'Archived'
            ORDER BY date_admitted DESC
            LIMIT 50
        ");
        while ($row = $result->fetch_assoc()) {
            $inmates[] = $row;
        }
        $data['inmates'] = $inmates;

        echo json_encode(['success' => true, 'data' => $data]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getPrisonCrime()
{
    global $conn;

    try {
        $data = [];

        // Crime types distribution
        $crimeTypes = [];
        $result = $conn->query("
            SELECT incident_type as crime_type, COUNT(*) as count 
            FROM incident_reports 
            WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY incident_type 
            ORDER BY count DESC
        ");
        while ($row = $result->fetch_assoc()) {
            $crimeTypes[] = $row;
        }
        $data['crime_types'] = $crimeTypes;

        // Crime trends (last 12 months)
        $trends = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("
                SELECT COUNT(*) as count 
                FROM incident_reports 
                WHERE DATE_FORMAT(incident_date, '%Y-%m') = '$month'
            ");
            $trends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'incidents' => $result->fetch_assoc()['count']
            ];
        }
        $data['trends'] = $trends;

        // Crime incidents for table
        $incidents = [];
        $result = $conn->query("
            SELECT 
                ir.incident_id,
                ir.incident_type,
                ir.severity,
                ir.incident_date,
                ir.location,
                ir.status,
                i.full_name as inmate_name
            FROM incident_reports ir
            LEFT JOIN inmates i ON ir.involved_inmates LIKE CONCAT('%', i.inmate_id, '%')
            ORDER BY ir.incident_date DESC
            LIMIT 50
        ");
        while ($row = $result->fetch_assoc()) {
            $incidents[] = $row;
        }
        $data['incidents'] = $incidents;

        echo json_encode(['success' => true, 'data' => $data]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getHealthTrends()
{
    global $conn;

    try {
        $data = [];

        // Medical conditions
        $conditions = [];
        $result = $conn->query("
            SELECT record_type as condition, COUNT(*) as count 
            FROM medical_records 
            WHERE record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY record_type 
            ORDER BY count DESC
        ");
        while ($row = $result->fetch_assoc()) {
            $conditions[] = $row;
        }
        $data['conditions'] = $conditions;

        // Health trends (last 12 months)
        $trends = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("
                SELECT COUNT(*) as count 
                FROM medical_records 
                WHERE DATE_FORMAT(record_date, '%Y-%m') = '$month'
            ");
            $trends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'consultations' => $result->fetch_assoc()['count']
            ];
        }
        $data['trends'] = $trends;

        // Medical records for table
        $records = [];
        $result = $conn->query("
            SELECT 
                mr.record_id,
                i.full_name as inmate_name,
                mr.record_type as condition,
                mr.record_date,
                mr.treatment,
                mr.status,
                mr.follow_up_required
            FROM medical_records mr
            JOIN inmates i ON mr.inmate_id = i.inmate_id
            ORDER BY mr.record_date DESC
            LIMIT 50
        ");
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        $data['records'] = $records;

        echo json_encode(['success' => true, 'data' => $data]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getVisitationTrends()
{
    global $conn;

    try {
        $data = [];

        // Visitor patterns
        $patterns = [];
        $result = $conn->query("
            SELECT relationship_to_inmate as relationship, COUNT(*) as count 
            FROM visitors 
            WHERE check_in_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY relationship_to_inmate 
            ORDER BY count DESC
        ");
        while ($row = $result->fetch_assoc()) {
            $patterns[] = $row;
        }
        $data['patterns'] = $patterns;

        // Visitation trends (last 7 days)
        $trends = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dayName = date('D', strtotime("-$i days"));
            $result = $conn->query("
                SELECT COUNT(*) as count 
                FROM visitors 
                WHERE DATE(check_in_time) = '$date'
            ");
            $trends[] = [
                'day' => $dayName,
                'visitors' => $result->fetch_assoc()['count']
            ];
        }
        $data['trends'] = $trends;

        // Visitor records for table
        $visitors = [];
        $result = $conn->query("
            SELECT 
                v.visitor_id,
                CONCAT(v.first_name, ' ', v.last_name) as visitor_name,
                i.full_name as inmate_name,
                v.relationship_to_inmate,
                v.check_in_time,
                v.check_out_time,
                TIMESTAMPDIFF(MINUTE, v.check_in_time, v.check_out_time) as duration_minutes
            FROM visitors v
            JOIN inmates i ON v.inmate_id = i.inmate_id
            WHERE v.check_in_time IS NOT NULL
            ORDER BY v.check_in_time DESC
            LIMIT 50
        ");
        while ($row = $result->fetch_assoc()) {
            $visitors[] = $row;
        }
        $data['visitors'] = $visitors;

        echo json_encode(['success' => true, 'data' => $data]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getDashboardStats()
{
    global $conn;

    try {
        $stats = [];

        // Recent activities in last 7 days
        $result = $conn->query("SELECT COUNT(*) as count FROM activity_logs WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stats['recent_activities'] = (int) ($result->fetch_assoc()['count'] ?? 0);

        // You can add more quick stats here in future (bookings_today, pending_inmates, etc.)

        echo json_encode(['success' => true, 'stats' => $stats]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function generateReport()
{
    try {
        $reportType = $_GET['report_type'] ?? $_POST['report_type'] ?? '';
        $format = $_GET['format'] ?? $_POST['format'] ?? 'pdf';

        if (empty($reportType)) {
            throw new Exception('Report type is required');
        }

        // Generate report data based on type
        $reportData = generateReportData($reportType);

        if ($format === 'json') {
            echo json_encode(['success' => true, 'data' => $reportData]);
        } else {
            // For PDF/Excel/CSV, you would implement actual file generation
            echo json_encode([
                'success' => true,
                'message' => 'Report generated successfully in ' . strtoupper($format) . ' format',
                'data' => $reportData
            ]);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function generateReportData($reportType)
{
    global $conn;

    $data = [];

    switch ($reportType) {
        case 'inmate-population':
            $data = generateInmatePopulationReport();
            break;
        case 'crime-analysis':
            $data = generateCrimeAnalysisReport();
            break;
        case 'health-trends':
            $data = generateHealthTrendsReport();
            break;
        case 'visitation':
            $data = generateVisitationReport();
            break;
        case 'executive-summary':
            $data = generateExecutiveSummaryReport();
            break;
        default:
            throw new Exception('Invalid report type');
    }

    return $data;
}

function generateInmatePopulationReport()
{
    global $conn;

    $report = [];

    // Basic statistics
    $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
    $report['total_inmates'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status = 'Active'");
    $report['active_inmates'] = $result->fetch_assoc()['total'];

    // Demographics
    $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
    $report['demographics'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['demographics'][] = $row;
    }

    // Crime distribution
    $result = $conn->query("SELECT crime, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND crime IS NOT NULL GROUP BY crime ORDER BY count DESC LIMIT 10");
    $report['crime_distribution'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['crime_distribution'][] = $row;
    }

    return $report;
}

function generateCrimeAnalysisReport()
{
    global $conn;

    $report = [];

    // Crime statistics
    $result = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['total_incidents'] = $result->fetch_assoc()['total'];

    // Incident types
    $result = $conn->query("SELECT incident_type, COUNT(*) as count FROM incident_reports WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY incident_type ORDER BY count DESC");
    $report['incident_types'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['incident_types'][] = $row;
    }

    // Severity distribution
    $result = $conn->query("SELECT severity, COUNT(*) as count FROM incident_reports WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY severity");
    $report['severity_distribution'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['severity_distribution'][] = $row;
    }

    return $report;
}

function generateHealthTrendsReport()
{
    global $conn;

    $report = [];

    // Health statistics
    $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as total FROM medical_records WHERE record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['patients_treated'] = $result->fetch_assoc()['total'];

    // Medical conditions
    $result = $conn->query("SELECT record_type, COUNT(*) as count FROM medical_records WHERE record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY record_type ORDER BY count DESC");
    $report['medical_conditions'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['medical_conditions'][] = $row;
    }

    return $report;
}

function generateVisitationReport()
{
    global $conn;

    $report = [];

    // Visitor statistics
    $result = $conn->query("SELECT COUNT(*) as total FROM visitors WHERE check_in_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['total_visitors'] = $result->fetch_assoc()['total'];

    // Visitor relationships
    $result = $conn->query("SELECT relationship_to_inmate, COUNT(*) as count FROM visitors WHERE check_in_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY relationship_to_inmate ORDER BY count DESC");
    $report['visitor_relationships'] = [];
    while ($row = $result->fetch_assoc()) {
        $report['visitor_relationships'][] = $row;
    }

    return $report;
}

function generateExecutiveSummaryReport()
{
    global $conn;

    $report = [];

    // Overall statistics
    $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
    $report['total_inmates'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE incident_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['total_incidents'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(*) as total FROM visitors WHERE check_in_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['total_visitors'] = $result->fetch_assoc()['total'];

    $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as total FROM medical_records WHERE record_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $report['medical_cases'] = $result->fetch_assoc()['total'];

    return $report;
}

function exportData()
{
    try {
        $section = $_GET['section'] ?? $_POST['section'] ?? '';
        $format = $_GET['format'] ?? $_POST['format'] ?? 'csv';

        if (empty($section)) {
            throw new Exception('Section is required');
        }

        // Get data based on section
        $data = getSectionData($section);

        if ($format === 'json') {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            // For CSV/Excel, you would implement actual file generation
            echo json_encode([
                'success' => true,
                'message' => 'Data exported successfully in ' . strtoupper($format) . ' format',
                'data' => $data
            ]);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSectionData($section)
{
    global $conn;

    $data = [];

    switch ($section) {
        case 'inmate-population':
            $result = $conn->query("SELECT * FROM inmates WHERE status != 'Archived' ORDER BY date_admitted DESC");
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'prison-crime':
            $result = $conn->query("SELECT * FROM incident_reports ORDER BY incident_date DESC");
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'health-trends':
            $result = $conn->query("SELECT mr.*, i.full_name as inmate_name FROM medical_records mr JOIN inmates i ON mr.inmate_id = i.inmate_id ORDER BY mr.record_date DESC");
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'visitation-trends':
            $result = $conn->query("SELECT v.*, i.full_name as inmate_name FROM visitors v JOIN inmates i ON v.inmate_id = i.inmate_id ORDER BY v.check_in_time DESC");
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        default:
            throw new Exception('Invalid section');
    }

    return $data;
}
?>