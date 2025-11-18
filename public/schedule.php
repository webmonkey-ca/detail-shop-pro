<?php
// public/schedule.php
include_once __DIR__ . '/../includes/header.php';
require_login();

$user_role = get_user_role($user_id, $mysqli); 

// Only Admins and Finance managers can see this page
if ($user_role !== 'Admin' && $user_role !== 'Finance') {
    header('Location: dashboard.php?error=unauthorized');
    exit();
}

// --- Fetch jobs to display on the calendar based on user role ---
$jobs_sql = "";
if ($user_role === 'Admin') {
    // Admins see all jobs that are not yet fully completed
    $jobs_sql = "
        SELECT 
            j.id, j.date_created, j.status, j.requested_completion_date,
            v.make, v.model
        FROM jobs j
        JOIN vehicles v ON j.vehicle_id = v.id
        WHERE j.status != 'Completed'
    ";
} elseif ($user_role === 'Finance') {
    // Finance managers see only reactivated jobs
    $jobs_sql = "
        SELECT 
            j.id, j.date_created, j.status, j.requested_completion_date,
            v.make, v.model, u.username as customer_name
        FROM jobs j
        JOIN vehicles v ON j.vehicle_id = v.id
        JOIN users u ON j.customer_id = u.id
        WHERE j.is_reactivated = 1
    ";
}

$jobs_result = $mysqli->query($jobs_sql);
$all_jobs = $jobs_result->fetch_all(MYSQLI_ASSOC);

// --- Format the jobs into a JSON array for the calendar ---
$calendar_events = [];
foreach ($all_jobs as $job) {
    $event_color = '#6c757d'; // Default color
    $event_date = $job['requested_completion_date'] ?? $job['date_created'];
    $event_title = $job['make'] . ' ' . $job['model'];
    if ($user_role === 'Finance') {
        $event_title .= ' (' . $job['customer_name'] . ')';
    }

    switch ($job['status']) {
        case 'Pending Approval':
        case 'Pending Date Approval':
            $event_color = '#ffc107'; break; // Yellow
        case 'Assigned': $event_color = '#0dcaf0'; break; // Cyan
        case 'In Progress': $event_color = '#0d6efd'; break; // Blue
        case 'Pending Inspection': $event_color = '#212529'; break; // Black
        case 'Ready for Pickup': $event_color = '#198754'; break; // Green
    }

    $calendar_events[] = [
        'title' => $event_title,
        'start' => $event_date,
        'url' => 'job_assign.php?job_id=' . $job['id'],
        'backgroundColor' => $event_color,
        'borderColor' => $event_color
    ];
}
?>

<div class="container-fluid">
    <h2 class="mb-4">Shop Schedule</h2>
    <div class="card">
        <div class="card-body">
            <div id='calendar'></div>
        </div>
    </div>
</div>

<!-- Add FullCalendar library -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.14/index.global.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: <?php echo json_encode($calendar_events); ?>,
        eventClick: function(info) {
            // Prevent the default browser action
            info.jsEvent.preventDefault(); 
            // Manually go to the URL if it exists
            if (info.event.url) {
                window.location.href = info.event.url;
            }
        }
    });
    calendar.render();
});
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
