<?php
header("Content-Type: text/html");

$method = $_SERVER['REQUEST_METHOD'];

$data = [];
if ($method === 'GET') {
    $data = $_GET;
} elseif ($method === 'POST') {
    $data = $_POST;
} elseif ($method === 'PUT' || $method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $data);
}

$hostname = gethostname();
$datetime = date("l, F j, Y g:i:s A T");
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$content_type = $_SERVER['CONTENT_TYPE'] ?? 'Not specified';

?>
<html><head><title>Echo Response</title></head><body>
<h1>Echo Response</h1>
<h2>Request Info</h2>
<p>Method: <?php echo htmlspecialchars($method); ?></p>
<p>Content Type: <?php echo htmlspecialchars($content_type); ?></p>
<p>Hostname: <?php echo htmlspecialchars($hostname); ?></p>
<p>Time: <?php echo htmlspecialchars($datetime); ?></p>
<p>User Agent: <?php echo htmlspecialchars($user_agent); ?></p>
<p>IP: <?php echo htmlspecialchars($ip_address); ?></p>

<h2>Data Received</h2>
<?php if (empty($data)): ?>
    <p>No data</p>
<?php else: ?>
    <table border='1'>
    <tr><th>Field</th><th>Value</th></tr>
    <?php foreach ($data as $key => $value): ?>
        <tr>
            <td><?php echo htmlspecialchars($key); ?></td>
            <td><?php echo htmlspecialchars(is_array($value) ? json_encode($value) : $value); ?></td>
        </tr>
    <?php endforeach; ?>
    </table>
<?php endif; ?>
</body></html>