<?php

header("Content-Type: application/json");

//read the json input into $data
$data = json_decode(file_get_contents("php://input"), true);

if ($data["function"] == "get_challenge") {
    $blocked = $synxit->check_blocked($data["data"]["user"], $_SERVER["REMOTE_ADDR"]);
    if ($blocked) {
        echo json_encode(array("success" => false));
        return;
    }
    $challenge_data = $session->generate_challenge($data["data"]["user"]);
    echo json_encode(array("success" => true, "data" => $challenge_data));
} else if ($data["function"] == "validate_challenge") {
    if ($session->validate_challenge($data["data"]["challenge"])) {
        $user = new \synxit\core\user($session->data["login"]["user"]);
        //check if second factor required
        if (!$user->is_locked()) {
            if ($user->require_2fa()) {
                //redirects user to the two-factor login page
                echo json_encode(array("success" => true, "data" => array("require_2FA" => true)));
            } else {
                //login the user and redirects him to the home page
                $session->login($user);
                echo json_encode(array("success" => true, "data" => array("user" => $user->id, "privateKeyRing" => $user->get_private_key_ring())));
            }
        } else {
            echo json_encode(array("success" => false, "error" => array("msg" => "user blocked")));
        }
    } else {
        echo json_encode(array("success" => false));
        //reports invalid credentials to the user
        if (isset($session->data["login"]["user"])) {
            $synxit->failed_auth($session->data["login"]["user"], $_SERVER["REMOTE_ADDR"]);
        } else {
            $synxit->failed_auth("unknown", $_SERVER["REMOTE_ADDR"]);
        }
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
} else if ($data["function"] == "setup_user") {
    $user = new \synxit\core\user($data["data"]["user"]);
    if ($user->check_setup_key($data["data"]["setup_key"])) {
        $user->set_private_key_ring($data["data"]["keyRing"]);
        $user->set_auth_data($data["data"]["authData"]);
        echo json_encode(array("success" => true));
    } else {
        echo json_encode(array("success" => false, "error" => array("msg" => "wrong setup key")));
    }
} else if ($data["function"] == "change_password") {
    $user = new \synxit\core\user($session->data["login"]["user"]);
    $user->set_auth_data($data["data"]["authData"]);
    $user->set_private_key_ring($data["data"]["keyRing"]);
} else {
    echo json_encode(array("success" => false, "error" => array("msg" => "unknown function")));
}
