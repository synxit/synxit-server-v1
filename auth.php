<?php
require_once("synxit.php");
if (isset($_COOKIE["synxit_session"])) {
    setcookie("synxit_session", $_COOKIE["synxit_session"], time() + 60 * 60 * 24, "/");
} else {
    setcookie("synxit_session", bin2hex(random_bytes(32)), time() + 60 * 60 * 24, "/");
}
$session = new \synxit\core\session($_COOKIE["synxit_session"]);
$data = json_decode(file_get_contents("php://input"), true);
if ($data["function"] == "get_challenge") {
    $challenge_data = $session->generate_challenge($data["data"]["user"]);
    echo json_encode(array("success" => true, "data" => $challenge_data));
} else if ($data["function"] == "validate_challenge") {
    if ($session->validate_challenge($data["data"]["challenge"])) {
        $user = new \synxit\core\user($session->data["login"]["user"]);
        if ($user->require_2fa()) {
            echo json_encode(array("success" => true, "data" => array("require_2FA" => true)));
        } else {
            $session->login($user);
            echo json_encode(array("success" => true, "data" => array("user" => $user->id, "privateKeyRing" => $user->get_private_key_ring())));
        }
    } else {
        echo json_encode(array("success" => false));
        $blocked_ips = json_decode(file_get_contents($synxit->config["paths"]["data"] . "/blocked_ips.json"), true);
        $IP = $_SERVER['REMOTE_ADDR'];
        $blocked_ips[$IP] += 1;
        file_put_contents($synxit->config["paths"]["data"] . "/blocked_ips.json", json_encode($blocked_ips));
    }
} else if ($data["function"] == "auth_totp") {
    $user = new \synxit\core\user($session->data["login"]["user"]);
    if ($synxit->verify_totp($user->user_data["secure"]["login_data"]["totp_secret"], $data["data"]["totp"]) && $session->data["login"]["valid_challenge"]) {
        echo json_encode(array("success" => true, "data" => array("require_2FA" => false)));
        $session->login($user);
    } else {
        echo json_encode(array("success" => false, "data" => array("require_2FA" => true)));
    }
}
