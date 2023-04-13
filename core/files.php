<?php
//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($data["function"] == "upload_file_chunk") {
    if ($synxit->upload_file_data_chunk($session->user->id, $data["data"]["file"], $data["data"]["chunk"], json_encode($data["data"]["content"]))) {
        echo json_encode(array("success" => true));
    }
}
