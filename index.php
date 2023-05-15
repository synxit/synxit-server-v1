<?php
require_once("synxit.php");
$url = $_SERVER["PHP_SELF"];

$data = json_decode(file_get_contents("php://input"), true);
if ($data != null) {
    $session = new \synxit\core\session($data["session"]);
}



$allowed_files = array(
    array(
        "url" => [
            "/privacy",
            "/privacy/"
        ],
        "file" => "pages/privacy.html"
    ),
    array(
        "url" => [
            "/imprint",
            "/imprint/"
        ],
        "file" => "pages/imprint.html"
    ),
    array(
        "url" => [
            "/favicon.ico"
        ],
        "file" => "static/img/favicon.ico"
    ),
    array(
        "url" => [
            "/robots.txt"
        ],
        "file" => "pages/robots.txt"
    ),
    array(
        "url" => [
            "/"
        ],
        "file" => "pages/index.html",
        "require_auth" => true,
    ),
    array(
        "url" => [
            "/auth/",
            "/auth"
        ],
        "file" => "pages/login.html",
        "login" => true
    ),
    array(
        "url" => [
            "/signup/",
            "/signup"
        ],
        "file" => "pages/signup.html"
    ),
    array(
        "url" => [
            "/_test/enc_upload.html",
        ],
        "file" => "_test/enc_upload.html"
    )
);
function load_file(string $f, string $mime = null): void
{
    global $synxit;
    if ($mime === null) {
        header("Content-Type: " . mime_content_type($f));
    } else {
        header("Content-Type: " . stripcslashes($mime));
    }
    header("Content-Length: " . filesize($f));
    if (str_starts_with(realpath($f), $synxit->config["paths"]["main"])) {
        $c = file_get_contents($f);
        echo $synxit->translate($c);
    }
}

foreach ($allowed_files as $af) {
    if (in_array($url, $af["url"])) {
        if (isset($af["require_auth"])) {
            if ($af["require_auth"] && !$session->access) {
                header("Location: /auth/");
                exit;
            }
        }
        if (isset($af["login"])) {
            if ($af["login"] && $session->access) {
                header("Location: /");
                exit;
            }
        }
        load_file($af["file"]);
        exit();
    }
}
if ($url === "/status") {
    include $synxit->config["paths"]["main"] . "/core/status.php";
} else if ($url === "/api/auth") {
    include $synxit->config["paths"]["main"] . "/core/auth.php";
} else if ($url === "/api/session") {
    include $synxit->config["paths"]["main"] . "/core/session.php";
} else if ($url === "/api/files") {
    include $synxit->config["paths"]["main"] . "/core/files.php";
} else if ($url === "/api/user") {
    include $synxit->config["paths"]["main"] . "/core/user.php";
} else if (preg_match("/\/apps\/([a-z]\w+)\/index.html/", $url, $matches)) {
    load_file("apps/" . $matches[1] . "/index.html", "text/html");
} else if (preg_match("/\/apps\/([a-z]\w+)\/script.js/", $url, $matches)) {
    load_file("apps/" . $matches[1] . "/script.js", "text/javascript");
} else if (preg_match("/\/avatar\/([a-zA-Z0-9.]+$)/", $url, $matches)) {
    $avatar_user = new \synxit\core\user($matches[1]);
    include $synxit->config["paths"]["main"] . "/core/avatar.php";
} else {
    new \synxit\core\error(4);
}
