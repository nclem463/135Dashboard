<?php
session_start();

header("Content-Type: text/html");

if (isset($_GET['clear'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

$saved_name = $_SESSION['name'] ?? '';
$saved_email = $_SESSION['email'] ?? '';
$saved_message = $_SESSION['message'] ?? '';
$saved_timestamp = $_SESSION['timestamp'] ?? '';
?>
<html><head><title>State Management - Input</title></head><body>
<h1>State Management Demo</h1>
<p>Data persists across page views (PHP Session)</p>

<form action="statedisplay.php" method="POST">
<label>Name:</label><br>
<input type="text" name="name" required><br>
<label>Email:</label><br>
<input type="email" name="email" required><br>
<label>Message:</label><br>
<textarea name="message" required></textarea><br>
<button type="submit">Save & View Data</button>
<button type="button" onclick="if(confirm('Clear all saved data?')) window.location.href='?clear=1'">Clear Data</button>
</form>

<?php if ($saved_name || $saved_email || $saved_message): ?>
<h2>Currently Saved Data</h2>
<p><strong>Name:</strong> <?php echo htmlspecialchars($saved_name); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($saved_email); ?></p>
<p><strong>Message:</strong> <?php echo htmlspecialchars($saved_message); ?></p>
<?php if ($saved_timestamp): ?>
<p><strong>Last Updated:</strong> <?php echo htmlspecialchars($saved_timestamp); ?></p>
<?php endif; ?>
<?php else: ?>
<p>No data saved yet. Fill out the form above to save data.</p>
<?php endif; ?>
</body></html>