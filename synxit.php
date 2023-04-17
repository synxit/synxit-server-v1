<?php

/**
 *                                                    88
 *                                                    ""    ,d
 *                                                          88
 *  ,adPPYba,  8b       d8  8b,dPPYba,   8b,     ,d8  88  MM88MMM
 *  I8[    ""  `8b     d8'  88P'   `"8a   `Y8, ,8P'   88    88
 *   `"Y8ba,    `8b   d8'   88       88     )888(     88    88
 *  aa    ]8I    `8b,d8'    88       88   ,d8" "8b,   88    88,
 *  `"YbbdP"'      Y88'     88       88  8P'     `Y8  88    "Y888
 *                 d8'
 *                d8'
 * 
 * @copyright Copyright (c) 2023, Lennis Jaumann <lennis.jaumann@synxit.de>
 *
 * @license AGPL-3.0
 *
 * This code is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License, version 3,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License, version 3,
 * along with this program. If not, see <http://www.gnu.org/licenses/>
 */

declare(strict_types=1);

namespace synxit\core;

trait config
{
    /**
     * @var array $config a config array for the current synxit instance 
     */
    public readonly array $config;

    function __construct()
    {
        //load config
        include "config.php";
        $this->config = $config;
    }
}

trait security
{
    public function failed_auth(string $user, string $ip, $user_agent = null)
    {
        $blocked_ips = json_decode(file_get_contents($this->config["paths"]["data"] . "/blocked_ips.json"), true);
        if (!isset($blocked_ips["failed_auth"][$ip])) {
            $blocked_ips["failed_auth"][$ip] = array();
            $blocked_ips["failed_auth"][$ip]["count"] = 1;
        }
        $blocked_ips["failed_auth"][$ip]["count"] += 1;
        file_put_contents($this->config["paths"]["data"] . "/blocked_ips.json", json_encode($blocked_ips));
    }
    public function check_blacklist(string $ip): bool
    {
        if (in_array($ip, $this->config["security"]["ip"]["blacklist"])) {
            return true;
        }
        return false;
    }
}

trait translate
{
    public $lang = "de-de";
    public $translation;
    public $synxit_var_replace;
    function __construct()
    {
        $this->translation = json_decode(file_get_contents($this->config["paths"]["main"] . "/core/translations/" . $this->lang . ".json"), true);
        $this->synxit_var_replace = array("{__synxit_var_remote_ip}" => $_SERVER['REMOTE_ADDR'], "{__synxit_var_request_url}" => $_SERVER["PHP_SELF"]);
    }

    function translate(string $input): string
    {
        $c = $input;
        $translation_keys = array_keys($this->translation["data"]);
        for ($i = 0; $i < count($this->translation["data"]); $i++) {
            $c = str_replace($translation_keys[$i], $this->translation["data"][$translation_keys[$i]], $c);
        }

        $synxit_var_keys = array_keys($this->synxit_var_replace);
        for ($i = 0; $i < count($this->synxit_var_replace); $i++) {
            $c = str_replace($synxit_var_keys[$i], $this->synxit_var_replace[$synxit_var_keys[$i]], $c);
        }
        return $c;
    }
}

trait cache
{
    private function set_cache($type, $value, $data): void
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        if (!is_dir($this->config["paths"]["cache"] . "/" . $type_hash)) {
            mkdir($this->config["paths"]["cache"] . "/" . $type_hash);
        }
        file_put_contents($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash, $data);
    }

    private function get_cache($type, $value): string
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        return file_get_contents($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash);
    }
    private function get_cache_mime($type, $value): string
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        return mime_content_type($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash);
    }
    private function check_cache($type, $value, $expire): bool
    {

        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        if (!file_exists($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash)) {
            return false;
        }
        if ((time() - filemtime($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash)) <= $expire) {
            return true;
        } else {
            return false;
        }
    }

    public function clear_cache()
    {
        $this->clear_dir($this->config["paths"]["cache"]);
    }
}

class user
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    use \synxit\utils\core;
    use \synxit\core\cache;
    public readonly array $user_data;
    public readonly string $id;
    public bool $status = false;
    public $user_error_array = array("success" => false, "error" => array("msg" => "user not found"));
    public function __construct(string $user)
    {
        $this->__config_construct();
        if ($this->validate_user($user)) {
            $this->id = $user;
            $data = json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $user . "/data.json"), true);
            $data["user_id"] = $user;
            $this->user_data = $data;
            $this->status = true;
        } else {
            $this->status = false;
        }
    }

    public function __destruct()
    {
        //saves the user data
        file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/data.json", json_encode($this->user_data));
    }

    public function require_2fa(): bool
    {
        if ($this->user_data["secure"]["login_data"]["require_2FA"]) {
            return true;
        } else {
            return false;
        }
    }

    public function set_status(array $data): bool
    {
        if ($data["encrypted"] === false) {
            $this->user_data["info"]["status"]["icon"] = $data["icon"];
            $this->user_data["info"]["status"]["desc"] = $data["desc"];
        }
        return false;
    }

    public function get_private_key_ring(): array
    {
        return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/privateKeyRing.json"), true);
    }

    public function get_public_key_ring(): array
    {
        return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/publicKeyRing.json"), true);
    }

    public function get_user_info(): array
    {
        if ($this->status === false) {
            return $this->user_error_array;
        }
        $user_data = $this->user_data;
        $user_info = $user_data["data"]["info"];
        $user_info["user_id"] = $user_data["data"]["user_id"];
        return $user_info;
    }

    public function get_user_avatar(): array
    {
        if ($this->status === false) {
            return $this->user_error_array;
        }
        $user_data = $this->user_data;
        if ($user_data["avatar"]["source"] == "github") {
            $u = 0;
            $options = array('http' => array('user_agent' => 'synxit/bot'));
            $context = stream_context_create($options);
            $data = [];
            $data["mime"] = "image/png";
            if ($this->check_cache("github_user_avatar", $user_data["social"][$u]["user"], 5 * 60 * 60)) {
                $data["img"] = base64_encode($this->get_cache("github_user_avatar", $user_data["social"][$u]["user"]));
            } else {
                $data["img"] = file_get_contents("https://github.com/" . $user_data["social"][$u]["user"] . ".png", false, $context);
                $this->set_cache("github_user_avatar", $user_data["social"][$u]["user"], $data["img"]);
                $data["img"] = base64_encode($data["img"]);
            }
        } else {
        }
        return array("type" => "user_info", "success" => true, "data" => $data);
    }
}

class error
{
    use \synxit\core\translate {
        \synxit\core\translate::__construct as private __translate_construct;
    }
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    public function __construct(int $error_code = 0)
    {
        $this->__config_construct();
        $this->__translate_construct();
        $errors = array(
            0 => array(
                "name" => "{__synxit_translate_unexpected_error}",
                "text" => "{__synxit_translate_unexpected_error_text}",
                "http_status" => 400
            ),
            5 => array(
                "name" => "{__synxit_translate_internal_error}",
                "text" => "{__synxit_translate_internal_error_text}",
                "http_status" => 500
            ),
            3 => array(
                "name" => "{__synxit_translate_access_denied_error}",
                "text" => "{__synxit_translate_access_denied_error_text}",
                "http_status" => 403
            ),
            4 => array(
                "name" => "{__synxit_translate_not_found_error}",
                "text" => "{__synxit_translate_not_found_error_text}",
                "http_status" => 404
            )
        );
        http_response_code((int) $errors[$error_code]["http_status"]);
        $error_name = $errors[$error_code]["name"];
        $error_text = $errors[$error_code]["text"];
        $error_page = file_get_contents($this->config["paths"]["main"] . "/pages/error.html");
        $error_page = str_replace("{__synxit_var_error}", $error_name, $error_page);
        $error_page = str_replace("{__synxit_var_error_text}", $error_text, $error_page);
        echo $this->translate($error_page);
    }
}

trait login
{
    use \synxit\utils\core;

    /**
     * Two-factor authentication with TOTP
     * @param int $time UNIX timestamp
     * @param string $secret a secret string to generate the one-time password
     * @return string the created one-time password
     */

    private function generate_totp(int $time, string $secret): int
    {
        $hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', floor($time / 30)), $this->base32_decode($secret), true);
        $offset = ord($hash[19]) & 0xf;
        $OTP = (
            ((ord($hash[$offset + 0]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % pow(10, 6);
        return $OTP;
    }

    public function verify_totp($secret, int $totp): bool
    {
        $p = 1;
        $time = time();
        $totps = [];
        $totps[] = $this->generate_totp($time, $secret);
        for ($i = 0; $i < $p; $i++) {
            $totps[] = $this->generate_totp($time + (($i + 1) * 30), $secret);
            $totps[] = $this->generate_totp($time - (($i + 1) * 30), $secret);
        }
        return in_array($totp, $totps);
    }
}

class logger
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    private $file_pointer;
    public function __construct()
    {
        $this->__config_construct();
        $this->cleanup_log_files();
        $this->file_pointer = fopen($this->config["paths"]["data"] . "/logs/synxit-logs-" . date("d-m-Y", time()) . ".log", "a");
    }
    public function cleanup_log_files()
    {
        $lifetime = (int) $this->config["logging"]["log_lifetime"];
        $log_dir = scandir($this->config["paths"]["data"] . "/logs/");
        $log_dir = array_diff($log_dir, [".", ".."]);
        for ($i = 0; $i < $lifetime; $i++) {
            date("d-m-Y", time());
            $log_dir = array_diff($log_dir, ["synxit-logs-" . date("d-m-Y", strtotime("-$i days")) . ".log"]);
        }
        sort($log_dir);
        foreach ($log_dir as $f) {
            unlink($this->config["paths"]["data"] . "/logs/" . $f);
        }
    }
    public function access(): void
    {
        fputs($this->file_pointer, date("d.m.Y, H:i:s", time()) . ", " . $_SERVER['REMOTE_ADDR'] . ", " . $_SERVER['REQUEST_METHOD'] . ", " . $_SERVER['PHP_SELF'] . ", " . $_SERVER['HTTP_USER_AGENT'] . ", " . $_SERVER['HTTP_REFERER'] . "\n");
    }
    public function __destruct()
    {
        fclose($this->file_pointer);
    }
}

class session
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    use \synxit\utils\core;

    public array $data;
    public string $id;
    public readonly bool $access;

    public \synxit\core\user $user;

    function __construct(string $session_id = "", bool $new = false)
    {
        $this->__config_construct();
        if (preg_match('/^[a-zA-Z0-9.]+$/', $session_id)) {
            if ($session_id === "") {
                $session_id = $_COOKIE["synxit_session"];
            }
            if ($new) {
                $this->id = $session_id;
            }
            $this->id = $session_id;
            $this->reload();
            if (isset($this->data["user"])) {
                $this->user = new \synxit\core\user($this->data["user"]);
            }
        } else {
            new \synxit\core\error(5);
            exit;
        }
    }

    /**
     * Checks the login challenge
     * @param string $challenge the answered challenge
     * @return bool
     */

    public function validate_challenge(string $challenge): bool
    {
        $uid = $this->data["login"]["user"];
        if ($this->validate_user($uid)) {
            $user = new \synxit\core\user($uid);
        } else {
            unset($this->data["login"]);
            return false;
        }
        $password_hash = $user->user_data["secure"]["login_data"]["password_hash"];
        if (hash("sha512", $password_hash . $this->data["login"]["challenge"]) === $challenge) {
            unset($this->data["login"]["challenge"]);
            $this->data["login"]["valid_challenge"] = true;
            if ($user->require_2fa()) {
                $this->data["login"]["require_2fa"] = true;
            }
            return true;
        } else {
            unset($this->data["login"]["challenge"]);
            return false;
        }
    }

    /**
     * Generate the login challenge
     * @param string $uid a user id
     * @return array
     */

    public function generate_challenge(string $uid): array
    {
        if ($this->validate_user($uid)) {
            $user = new \synxit\core\user($uid);
            $user_data = $user->user_data;
            $challenge = bin2hex(random_bytes(32));
            $this->data = array("login" => array("challenge" => $challenge, "user" => $user->id));
            return array("challenge" => $challenge, "salt" => $user_data["secure"]["login_data"]["password_salt"]);
        } else {
            $this->data = array("login" => array("challenge" => "null", "user" => ""));
            return array("challenge" => bin2hex(random_bytes(32)), "salt" => "0000");
        }
    }

    /**
     * Reload session data
     * @return void
     */
    function reload(): void
    {
        if (file_exists($this->config["paths"]["data"] . "/sessions/" . $this->id . ".json")) {
            $this->data = json_decode(file_get_contents($this->config["paths"]["data"] . "/sessions/" . $this->id . ".json"), true);
        } else {
            $this->data = array();
        }
    }
    /**
     * Destroy the current session
     * @return void
     */
    function destroy(): void
    {
        unlink($this->config["paths"]["data"] . "/sessions/" . $this->id . ".json");
        unset($this->data);
    }
    /**
     * Rewrite session data
     * @return void
     */
    function write(): void
    {
        file_put_contents($this->config["paths"]["data"] . "/sessions/" . $this->id . ".json", json_encode($this->data));
    }

    function login(\synxit\core\user $user)
    {
        $this->data["user"] = $user->id;
        $this->user = new \synxit\core\user($this->data["user"]);
        unset($this->data["login"]);
    }
    public function get_lang(): string
    {
        return "de-de";
    }
    function __destruct()
    {
        if ($this->data !== null && $this->data !== array()) {
            $this->data["last_access"] = time();
            $this->write();
        }
    }
}

namespace synxit\apps;

trait files
{
    public function get_user_file_list($user, $path = "")
    {
        $valid_user = $this->validate_user($user);

        if ($valid_user["success"] && $valid_user["type"] == "user_id") {
            $user_dir = realpath($this->config["paths"]["data"] . "/users/" . $valid_user["data"] . "/files");
            $work_dir = realpath($user_dir . $path);
            if (str_starts_with($work_dir, $user_dir)) {
                if (is_dir($work_dir)) {
                    $dir = scandir($work_dir);
                    $r = [];
                    $r["meta"] = array("path" => str_replace($user_dir, "", $work_dir), "timestamp" => time());
                    $r["content"] = [];
                    $dir = array_diff($dir, array(".", ".."));
                    foreach ($dir as $f) {
                        $tmp = array("id" => $f, "last_modify" => filemtime($work_dir . "/" . $f));
                        if (is_dir($work_dir . "/" . $f)) {
                            $tmp["type"] = mime_content_type($work_dir . "/" . $f);
                        }
                        $r["content"][] = $tmp;
                        unset($tmp);
                    }

                    return array("success" => true, "type" => "file_list", "data" => $r);
                } else {
                    return array("success" => false, "error" => array("msg" => "Folder not found"));
                }
            } else {
                return array("success" => false, "error" => array("msg" => "Path Traversal Attack detected"));
            }
        }
    }

    public function parse_virtual_filesystem_constructor(array $vfsc): array|false
    {
        $return_array = array();
        $return_array["root"] = [];
        for ($i = 0; $i < count($vfsc); $i++) {
            $vp = $this->split_virtual_path($vfsc[$i]["vp"]);
            if ($vp[count($vp) - 1] === "") {
                unset($vp[count($vp) - 1]);
                $tmp = &$this->walk_path($return_array["root"], $vp);
                $tmp = array();
            } else {
                $tmp = &$this->walk_path($return_array["root"], $vp);
                $tmp = $vfsc[$i]["id"];
            }
        }
        echo json_encode($return_array, JSON_PRETTY_PRINT);
        return false;
    }
    private function split_virtual_path(string $vp): array
    {
        $return_array = [];
        $exp_virtual_path = explode("/", $vp);
        array_shift($exp_virtual_path);
        for ($i = 0; $i < count($exp_virtual_path); $i++) {
            array_push($return_array, $exp_virtual_path[$i]);
        }
        return $return_array;
    }
    private function &walk_path(array &$root, array $path)
    {
        $cursor = &$root;
        foreach ($path as $e) {
            $cursor = &$cursor[$e];
        }
        return $cursor;
    }
    public function upload_file_data_chunk(string $user_id, int $file_id, int $chunk_id, string $content): bool
    {
        if ($this->isJson($content) && $this->validate_user($user_id)) {
            if (!is_dir($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id)) {
                mkdir($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id);
            }
            if (file_put_contents($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id . "/" . dechex($chunk_id) . ".json", $content)) {
                return false;
            }
            return true;
        } else {
            return false;
        }
    }
    public function delete_file(string $user_id, int $file_id): bool
    {
        if ($this->validate_user($user_id)) {
            if (is_dir($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id)) {
                $this->rmdir($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id);
            }
            return true;
        } else {
            return false;
        }
    }
    public function get_file_data_chunk(string $user_id, int $file_id, int $chunk_id): array|false
    {
        if ($this->validate_user($user_id)) {
            return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $user_id . "/files/" . $file_id . "/" . dechex($chunk_id) . ".json"));
        } else {
            return false;
        }
    }
}


trait contacts
{
    public function list_contacts()
    {
    }
    public function get_contact()
    {
    }
    public function save_contact()
    {
    }
}

trait calendar
{
}

namespace synxit\utils;

trait core
{
    private function base32_decode(string $b32): string
    {
        $lut = array(
            "A" => 0, "B" => 1, "C" => 2, "D" => 3, "E" => 4, "F" => 5, "G" => 6, "H" => 7, "I" => 8, "J" => 9, "K" => 10, "L" => 11, "M" => 12, "N" => 13, "O" => 14, "P" => 15, "Q" => 16, "R" => 17, "S" => 18, "T" => 19, "U" => 20, "V" => 21, "W" => 22, "X" => 23, "Y" => 24, "Z" => 25, "2" => 26, "3" => 27, "4" => 28, "5" => 29, "6" => 30, "7" => 31
        );

        $b32    = strtoupper($b32);
        $l      = strlen($b32);
        $n      = 0;
        $j      = 0;
        $binary = "";

        for ($i = 0; $i < $l; $i++) {
            $n = $n << 5;
            $n = $n + $lut[$b32[$i]];
            $j = $j + 5;

            if ($j >= 8) {
                $j = $j - 8;
                $binary .= chr(($n & (0xFF << $j)) >> $j);
            }
        }
        return $binary;
    }
    function validate_user(string $user): bool
    {
        $user = trim($user);
        if (!preg_match('/^[a-zA-Z0-9.]+$/', $user) || !is_dir($this->config["paths"]["data"] . "/users/" . $user) || !file_exists($this->config["paths"]["data"] . "/users/" . $user . "/data.json")) {
            return false;
        }
        return true;
    }

    function unique_color(string $data): string
    {
        $hash = hash("sha512", $data);
        return 'hsl(' . round(hexdec(substr($hash, 0, 2)) * 1.40625) . ', 100%, 50%)';
    }
    /**
     * Generate a unique Image based on a input string
     * @param string $data 
     * @return string A SVG image
     */
    function unique_img(string $data): string
    {
        $hash = hash("sha512", $data);
        $svg_data = '<rect x="0" y="0" width="128" height="128"  fill="#181818" />';
        for ($i = 0; $i < 8; $i++) {
            for ($i1 = 0; $i1 < 8; $i1++) {
                if ($i % 2 == 0) {
                    if ($i1 % 2 == 0) {
                        $r = hexdec(substr($hash, ($i + 1) * ($i1 + 1), 1)) * 0.5;
                    } else {
                        $r = hexdec(substr($hash, ($i + 1) * ($i1 + 1), 1)) * 0.75;
                    }
                } else {
                    if ($i1 % 2 == 0) {
                        $r = hexdec(substr($hash, ($i + 1) * ($i1 + 1), 1)) * 0.75;
                    } else {
                        $r = hexdec(substr($hash, ($i + 1) * ($i1 + 1), 1)) * 0.5;
                    }
                }
                $svg_data .= '<circle cx="' . (8 + 16 * $i1) . '" cy="' . (8 + 16 * $i) . '" r="' . $r . '" />';
            }
        }
        $svg_color = $this->unique_color($data);
        return '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"  width="128" height="128" fill="' . $svg_color . '">' . $svg_data . '</svg>';
    }

    public function locate_ip_address($ip): array
    {
        if ($this->check_cache("locate_ip_address", $ip, 5 * 60 * 60)) {
            $data = $this->get_cache("locate_ip_address", $ip);
        } else {
            $data = file_get_contents("https://ipinfo.io/json/{$ip}");
            $this->set_cache("locate_ip_address", $ip, $data);
        }
        return json_decode($data, true);
    }

    public function rmdir($dir): bool
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->rmdir("$dir/$file") : unlink("$dir/$file");
        }
        return rmdir($dir);
    }

    public function clear_dir($dir): bool
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->rmdir("$dir/$file") : unlink("$dir/$file");
        }
        return true;
    }

    function isJson($string)
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}

namespace synxit;

class synxit
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    use \synxit\core\translate {
        \synxit\core\translate::__construct as private __translate_construct;
    }
    use \synxit\core\security;
    use \synxit\core\cache;
    use \synxit\core\login;
    use \synxit\apps\files;
    use \synxit\apps\contacts;
    public function __construct()
    {
        $this->__config_construct();
        $this->__translate_construct();
    }
    public function __destruct()
    {
    }
}
$synxit = new \synxit\synxit();
$logger = new \synxit\core\logger();


if ($synxit->config["logging"]["access_log"]) {
    $logger->access();
}
if ($synxit->check_blacklist($_SERVER['REMOTE_ADDR'])) {
    new \synxit\core\error(3);
    exit;
}
