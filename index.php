<?php
require_once("synxit.php");
header("Access-Control-Allow-Origin: *");
$url = $_SERVER["PHP_SELF"];

$data = json_decode(file_get_contents("php://input"), true);
if ($data != null) {
    $session = new \synxit\core\session($data["session"]);
} else {
    $session = new \synxit\core\session("undefined");
}

if ($url === "/status") {
    include $synxit->config["paths"]["main"] . "/core/status.php";
} else if ($url === "/api/auth") {
    include $synxit->config["paths"]["main"] . "/core/auth.php";
} else if ($url === "/api/session") {
    include $synxit->config["paths"]["main"] . "/core/session.php";
} else if ($url === "/api/files") {
    include $synxit->config["paths"]["main"] . "/core/files.php";
} else if ($url === "/api/user") {
    include $synxit->config["paths"]["main"] . "/core/user.php";
} else if (preg_match("/\/avatar\/([a-zA-Z0-9.]+$)/", $url, $matches)) {
    $avatar_user = new \synxit\core\user($matches[1]);
    include $synxit->config["paths"]["main"] . "/core/avatar.php";
} else if ($url === "/privacy/") {
    echo $synxit->translate(file_get_contents($synxit->config["paths"]["main"] . "/pages/privacy.html"));
} else if ($url === "/imprint/") {
    echo $synxit->translate(file_get_contents($synxit->config["paths"]["main"] . "/pages/imprint.html"));
} else {
    new \synxit\core\error(4);
}
