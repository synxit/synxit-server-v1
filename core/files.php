<?php
//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($data["function"] == "upload_file_chunk") {
    $synxit->upload_file_data_chunk($session->user->id, $data["data"]["file"], $data["data"]["chunk"], json_encode($data["data"]["content"]));
    echo json_encode(array("success" => true));
} else if ($data["function"] == "get_file_chunk") {
    $file_chunk = $synxit->get_file_data_chunk($session->user->id, $data["data"]["file"], $data["data"]["chunk"]);
    if (!$file_chunk) {
        echo json_encode(array("success" => false));
    } else {
        echo json_encode(array("success" => true, "data" => $file_chunk));
    }
} else if ($data["function"] == "delete_file") {
    if ($synxit->delete_file($session->user->id, $data["data"]["file"])) {
        echo json_encode(array("success" => true));
    }
}
