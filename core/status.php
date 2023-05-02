<?php
header("Content-Type: application/json");
$return = $synxit->get_synxit_status();
echo json_encode($return);
