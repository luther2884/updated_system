<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get sentences data
$sentences = [];
// Order by oldest first so new records appear at bottom in the UI
$result = $conn->query("SELECT 
    s.sentence_id,
    s.inmate_id,
    i.first_name,
    i.last_name,
    s.date_arrested,
    s.date_convicted,
    s.sentence_length_years,
    s.sentence_length_months,
    s.sentence_length_days,
    s.credits_months,
    s.expected_release_date,
    s.status
    FROM sentences s
    JOIN inmates i ON s.inmate_id = i.inmate_id
    ORDER BY s.sentence_id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sentences[] = $row;
    }
}

// Get available inmates for dropdown
$availableInmates = [];
$result = $conn->query("SELECT 
    inmate_id, 
    first_name, 
    last_name, 
    middle_name,
    CONCAT(last_name, ', ', first_name, IF(middle_name IS NOT NULL, CONCAT(' ', middle_name), '')) as full_name,
    status
    FROM inmates 
    WHERE status IN ('Active', 'Awaiting Trial', 'Sentenced')
    ORDER BY last_name, first_name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $availableInmates[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/SentenceTracking.css">

<div class="container">
    <div class="title">
        <h1><i class="fa-solid fa-gavel"></i> Sentence Tracking</h1>
        <button id="openModalBtn" class="btn-primary">
            <i class="fa-solid fa-plus"></i> Add Record
        </button>
    </div>

    <main>
        <section class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Inmate ID</th>
                        <th>Inmate Name</th>
                        <th>Date Arrested</th>
                        <th>Date Convicted</th>
                        <th>Sentence Length</th>
                        <th>Credits</th>
                        <th>Remaining Time</th>
                        <th>Expected Release</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="sentenceTableBody">
                    <?php foreach ($sentences as $index => $sentence):
                        // Calculate remaining time dynamically using individual fields
                        $convictedDate = new DateTime($sentence['date_convicted']);
                        $today = new DateTime();
                        $timeServed = $today->diff($convictedDate)->days; // days served
                    
                        $years = (int) $sentence['sentence_length_years'];
                        $months = (int) $sentence['sentence_length_months'];
                        $days = (int) $sentence['sentence_length_days'];

                        $totalDays = ($years * 365) + ($months * 30) + $days; // Total sentence in days
                        $creditsDays = floor(($sentence['credits_months'] ?? 0) * 30); // Credits in days
                        $remainingDays = max(0, $totalDays - $timeServed - $creditsDays);

                        // Convert remaining days to years, months, days
                        $remainingYears = floor($remainingDays / 365.25);
                        $remainingMonthsOnly = floor(($remainingDays % 365.25) / 30.44);
                        $remainingDaysOnly = floor(($remainingDays % 365.25) % 30.44);

                        $remainingDisplay = '';
                        if ($remainingYears > 0)
                            $remainingDisplay .= $remainingYears . ' yr' . ($remainingYears !== 1 ? 's' : '');
                        if ($remainingMonthsOnly > 0)
                            $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingMonthsOnly . ' mo' . ($remainingMonthsOnly !== 1 ? 's' : '');
                        if ($remainingDaysOnly > 0)
                            $remainingDisplay .= ($remainingDisplay ? ', ' : '') . $remainingDaysOnly . ' day' . ($remainingDaysOnly !== 1 ? 's' : '');
                        if (!$remainingDisplay)
                            $remainingDisplay = 'Completed';

                        // Color coding for remaining time
                        $remainingColor = '#28a745'; // Green for plenty of time
                        if ($remainingDays <= 30)
                            $remainingColor = '#ffc107'; // Yellow for less than 30 days
                        if ($remainingDays <= 7)
                            $remainingColor = '#dc3545'; // Red for less than 7 days
                        ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo $sentence['inmate_id']; ?></td>
                            <td><?php echo htmlspecialchars($sentence['first_name'] . ' ' . $sentence['last_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($sentence['date_arrested'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($sentence['date_convicted'])); ?></td>
                            <td><?php
                            $sentenceDisplay = '';
                            if ($years > 0)
                                $sentenceDisplay .= $years . ' yr' . ($years !== 1 ? 's' : '');
                            if ($months > 0)
                                $sentenceDisplay .= ($sentenceDisplay ? ', ' : '') . $months . ' mo' . ($months !== 1 ? 's' : '');
                            if ($days > 0)
                                $sentenceDisplay .= ($sentenceDisplay ? ', ' : '') . $days . ' day' . ($days !== 1 ? 's' : '');
                            if (!$sentenceDisplay)
                                $sentenceDisplay = '0 days';
                            echo $sentenceDisplay;
                            ?></td>
                            <td><?php echo $sentence['credits_months']; ?> months</td>
                            <td style="color: <?php echo $remainingColor; ?>; font-weight: bold;">
                                <?php echo $remainingDisplay; ?></td>
                            <td><?php echo date('M d, Y', strtotime($sentence['expected_release_date'])); ?></td>
                            <td><span
                                    class="status <?php echo strtolower($sentence['status']); ?>"><?php echo $sentence['status']; ?></span>
                            </td>
                            <td>
                                <button class="edit-btn" data-id="<?php echo $sentence['sentence_id']; ?>">Edit</button>
                                <button class="delete-btn" data-id="<?php echo $sentence['sentence_id']; ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <!-- Sentence Modal -->
    <div id="sentenceModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" id="closeModalBtn">&times;</span>
            <h2 id="modalTitle">Add Sentence Record</h2>
            <form id="sentenceForm">
                <input type="hidden" name="sentence_id" id="sentence_id">

                <label>Select Inmate</label>
                <div class="inmate-search-container">
                    <input type="text" id="inmate_search"
                        placeholder="Type to search inmates or click dropdown arrow..." autocomplete="off">
                    <div class="dropdown-arrow" id="dropdown_arrow">▼</div>
                    <div class="inmate-dropdown" id="inmate_dropdown" style="display: none;"></div>
                </div>

                <input type="hidden" name="inmate_id" id="inmate_id" required>
                <input type="hidden" name="inmate_name" id="inmate_name">

                <label>Date Arrested</label>
                <input type="date" name="date_arrested" id="date_arrested" required>

                <label>Date Convicted</label>
                <input type="date" name="date_convicted" id="date_convicted" required>

                <label>Expected Release (Inmate)</label>
                <input type="date" id="expected_release_inmate" disabled style="background:#f5f5f5;"
                    title="Expected release date from inmate record">

                <label>Sentence Length</label>
                <div class="sentence-length-container">
                    <div class="sentence-field">
                        <label for="sentence_years">Years</label>
                        <input type="number" name="sentence_years" id="sentence_years" min="0" step="1" value="0"
                            required>
                    </div>
                    <div class="sentence-field">
                        <label for="sentence_months">Months</label>
                        <input type="number" name="sentence_months" id="sentence_months" min="0" max="11" step="1"
                            value="0">
                    </div>
                    <div class="sentence-field">
                        <label for="sentence_days">Days</label>
                        <input type="number" name="sentence_days" id="sentence_days" min="0" max="30" step="1"
                            value="0">
                    </div>
                </div>
                <input type="hidden" name="sentence_length" id="sentence_length">

                <label>Credits (Months)</label>
                <input type="number" name="credits" id="credits" min="0" value="0">

                <label>Status</label>
                <select name="status" id="status" required>
                    <option value="Active">Active</option>
                    <option value="Completed">Completed</option>
                    <option value="Appealed">Appealed</option>
                </select>

                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-rotate fa-spin" id="loadingIcon" style="display:none;"></i>
                    Save Record
                </button>
            </form>
        </div>
    </div>
</div>

<script src="../Assets/js/GlobalUppercase.js"></script>
<script src="../Assets/js/SentenceTracking.js"></script>