<?php
header("Content-Type: text/html");
?>
<html><head><title>Environment Variables</title></head><body>
<h1>Environment Variables</h1>
<table border='1'>
<tr><th>Variable Name</th><th>Value</th></tr>
<?php
ksort($_SERVER);
foreach ($_SERVER as $key => $value) {
    if (is_string($value)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($key) . "</td>";
        echo "<td>" . htmlspecialchars($value) . "</td>";
        echo "</tr>";
    }
}
?>
</table>
</body></html>