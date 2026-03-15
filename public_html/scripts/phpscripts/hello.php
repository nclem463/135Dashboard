<?php
header("Content-Type: text/html");
$team_members = ["Nicholas Clements"];
$language = "PHP";
$datetime = date("l, F j, Y g:i:s A T");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
?>
<html><head><title>Hello from PHP Team</title></head><body>
<h1>Greetings from Our PHP Development Team!</h1>
<p>Team Members:</p>
<ul>
<?php foreach ($team_members as $member): ?>
    <li><?php echo htmlspecialchars($member); ?></li>
<?php endforeach; ?>
</ul>
<p>Programming Language: <?php echo htmlspecialchars($language); ?></p>
<p>Page Generated: <?php echo htmlspecialchars($datetime); ?></p>
<p>Your IP Address: <?php echo htmlspecialchars($ip_address); ?></p>
</body></html>