<?php
$avatar_user = new \synxit\core\user($matches[1]);
$tmp = $avatar_user->get_user_avatar();
header("Content-Type: " . $tmp["data"]["mime"]);
echo base64_decode($tmp["data"]["img"]);
