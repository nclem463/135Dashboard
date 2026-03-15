<?php
session_start();

header("Content-Type: text/html");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['name'] = $_POST['name'] ?? '';
    $_SESSION['email'] = $_POST['email'] ?? '';
    $_SESSION['message'] = $_POST['message'] ?? '';
    $_SESSION['timestamp'] = date("l, F j, Y g:i:s A T");
}

$saved_name = $_SESSION['name'] ?? '';
$saved_email = $_SESSION['email'] ?? '';
$saved_message = $_SESSION['message'] ?? '';
$saved_timestamp = $_SESSION['timestamp'] ?? '';
?>
<html><head><title>State Management - Display</title></head><body>
<h1>Saved Data Display</h1>
<p>Data retrieved from PHP Session</p>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
<p>Data successfully saved to session!</p>
<?php endif; ?>

<?php if ($saved_name || $saved_email || $saved_message): ?>
<p><strong>Name:</strong> <?php echo htmlspecialchars($saved_name); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($saved_email); ?></p>
<p><strong>Message:</strong> <?php echo nl2br(htmlspecialchars($saved_message)); ?></p>
<?php if ($saved_timestamp): ?>
<p><strong>Last Updated:</strong> <?php echo htmlspecialchars($saved_timestamp); ?></p>
<?php endif; ?>
<?php else: ?>
<p>No data available in session. Please go back and enter some data.</p>
<?php endif; ?>

<p><a href="state.php">Back to Input Form</a></p>
</body></html>