<?php

header("Content-Type: application/json");

//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($session->access) {
    if ($data["function"] == "upload_file_chunk") {
        $session->user->upload_file_data_chunk($data["data"]["file"], $data["data"]["chunk"], json_encode($data["data"]["content"]));
        echo json_encode(array("success" => true));
    } else if ($data["function"] == "get_file_chunk") {
        $file_chunk = $session->user->get_file_data_chunk($data["data"]["file"], $data["data"]["chunk"]);
        if (!$file_chunk) {
            echo json_encode(array("success" => false));
        } else {
            echo json_encode(array("success" => true, "data" => $file_chunk));
        }
    } else if ($data["function"] == "delete_file") {
        if ($session->user->delete_file($data["data"]["file"])) {
            echo json_encode(array("success" => true));
        }
    } else if ($data["function"] == "update_vfsc") {
        if ($session->user->update_vfsc($data["data"]["vfsc"])) {
            echo json_encode(array("success" => true));
        }
    } else if ($data["function"] == "get_vfsc") {
        $vfsc = $session->user->get_vfsc();
        if (is_array($vfsc)) {
            echo json_encode(array("success" => true, "data" => $vfsc));
        } else {
            echo json_encode(array("success" => false));
        }
    }
} else {
    echo json_encode(array("success" => false, "error" => array("msg" => "user auth error")));
}
