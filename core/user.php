<?php
$user_id = $_GET["user"];
if ($synxit->validate_user($user_id)) {
    $user = new \synxit\core\user($user_id);
    echo json_encode(array("info" => $user->user_data["info"], "badges" => $user->user_data["badges"]));
} else {
    echo json_encode(array("success" => false, "error" => array("msg" => "user not found")));
}
