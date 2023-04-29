<?php

header("Content-Type: application/json");

echo json_encode(array("success" => true, "data" => array("user" => array("id" => $session->user->id, "displayName" => $session->user->get_display_name(), "statusIcon" => $session->user->get_status_icon()))));
