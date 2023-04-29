<?php

header("Content-Type: application/json");

//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($data["function"] == "get_challenge") {
    $session->generate_session();
    $challenge_data = $session->generate_challenge($data["data"]["user"]);
    echo json_encode(array("success" => true, "data" => $challenge_data));
} else if ($data["function"] == "validate_challenge") {
    if ($session->validate_challenge($data["data"]["challenge"])) {
        $user = new \synxit\core\user($session->data["login"]["user"]);
        //check if second factor required
        if ($user->require_2fa()) {
            //redirects user to the two-factor login page
            echo json_encode(array("success" => true, "data" => array("require_2FA" => true)));
        } else {
            //login the user and redirects him to the home page
            $session->login($user);
            echo json_encode(array("success" => true, "data" => array("user" => $user->id, "privateKeyRing" => $user->get_private_key_ring())));
        }
    } else {
        echo json_encode(array("success" => false));
        //reports invalid credentials to the user
        $blocked_ips = json_decode(file_get_contents($synxit->config["paths"]["data"] . "/blocked_ips.json"), true);
        $IP = $_SERVER['REMOTE_ADDR'];
        $blocked_ips[$IP] += 1;
        file_put_contents($synxit->config["paths"]["data"] . "/blocked_ips.json", json_encode($blocked_ips));
    }
} else if ($data["function"] == "auth_totp") {
    $user = new \synxit\core\user($session->data["login"]["user"]);
    if ($synxit->verify_totp($user->user_data["secure"]["login_data"]["totp_secret"], $data["data"]["totp"]) && $session->data["login"]["valid_challenge"]) {
        //login the user and redirects him to the home page
        $session->login($user);
        echo json_encode(array("success" => true, "data" => array("require_2FA" => false)));
    } else {
        //redirects user to the two-factor login page again
        echo json_encode(array("success" => false, "data" => array("require_2FA" => true)));
    }
}
