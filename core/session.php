<?php

header("Content-Type: application/json");

//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($session->access) {
    if ($data["function"] == "get_session") {
        echo json_encode(array("success" => true, "data" => array("user" => array("id" => $session->user->id, "displayName" => $session->user->get_display_name(), "statusIcon" => $session->user->get_status_icon()))));
    } else if ($data["function"] == "destroy_session") {
        $session->destroy();
        echo json_encode(array("success" => true));
    }
} else {
    echo json_encode(array("success" => false, "error" => array("msg" => "user auth error")));
}
