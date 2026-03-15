<?php
header("Content-Type: application/json");
$team_members = ["Nicholas Clements"];
$language = "PHP";
$datetime = date("l, F j, Y g:i:s A T");
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$response = [
    "greeting" => "Greetings from Our PHP Development Team!",
    "team_members" => $team_members,
    "programming_language" => $language,
    "page_generated" => $datetime,
    "client_ip_address" => $ip_address
];
echo json_encode($response);
?>