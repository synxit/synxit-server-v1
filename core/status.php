<?php

header("Content-Type: application/json");

$return = array("code" => 200, "msg" => "Everything operating normally");
//$return = array("code" => 500, "msg" => "Internal error occurred, please contact an administrator");
echo json_encode($return);
