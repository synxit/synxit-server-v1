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

define("SYNXIT_VERSION", "0.0.0");

trait config
{
    /**
     * @var array $config a config array for the current synxit instance 
     */
    public readonly array $config;

    function __construct()
    {
        //load config
        include __DIR__ . "/config.php";
        $this->config = $config;
    }
}

trait status
{
    /**
     * Get the current cpu usage in percent
     * @return float
     */
    public function get_cpu_usage(): float
    {
        $ncpu = 1;
        if (is_file('/proc/cpuinfo')) {
            $cpuinfo = file_get_contents('/proc/cpuinfo');
            preg_match_all('/^processor/m', $cpuinfo, $matches);
            $ncpu = count($matches[0]);
        }
        return round(sys_getloadavg()[0] / $ncpu * 100, 2);
    }

    /**
     * Get the current status of the synxit instance
     * @return array
     */
    public function get_synxit_status(): array
    {
        $return = array();
        $return["maintenance"] =  $this->config["maintenance"];
        $return["version"] = SYNXIT_VERSION;
        if ($return["maintenance"] == true) {
            $return["code"] = 503;
            $return["message"] = "Maintenance mode active";
        } elseif ($this->get_cpu_usage() > 80) {
            $return["code"] = 503;
            $return["message"] = "Server currently overloaded";
        } else {
            $return["code"] = 200;
            $return["message"] = "Everything operating normally";
        }
        return $return;
    }
}

trait security
{
    /**
     * Log a failed auth attempt
     * @param string $user the username of the user
     * @param string $ip the ip of the user
     * @param string $user_agent the user agent of the user
     * @return void
     */
    public function failed_auth(string $user, string $ip): void
    {
        $this->cleanup_failed_auth();
        if (file_exists($this->config["paths"]["data"] . "/failed_auth.json")) {
            $failed_auth = json_decode(file_get_contents($this->config["paths"]["data"] . "/failed_auth.json"), true);
        } else {
            $failed_auth = array();
        }

        $failed_auth[] = array("user" => $user, "ip" => $ip, "time" => time());

        file_put_contents($this->config["paths"]["data"] . "/failed_auth.json", json_encode($failed_auth));
    }

    /**
     * Check if a IP or user is temporary blocked
     * @param string $user the user to check
     * @param string $ip the ip to check
     * @return bool
     */
    public function check_blocked(string $user, string $ip): bool
    {
        $this->cleanup_failed_auth();
        if (file_exists($this->config["paths"]["data"] . "/failed_auth.json")) {
            $failed_auth = json_decode(file_get_contents($this->config["paths"]["data"] . "/failed_auth.json"), true);
        } else {
            $failed_auth = array();
            return false;
        }

        $ip_count = 0;
        $user_count = 0;

        for ($i = 0; $i < count($failed_auth); $i++) {
            if ($failed_auth[$i]["user"] == $user) {
                $user_count++;
            }
            if ($failed_auth[$i]["ip"] == $ip) {
                $ip_count++;
            }
        }

        if ($ip_count >= $this->config["security"]["failed_auth_ip_limit"]) {
            return true;
        }
        if ($user_count >= $this->config["security"]["failed_auth_user_limit"]) {
            if ($this->user_exist($user)) {
                $u = new \synxit\core\user($user);
                $u->lock();
                return true;
            }
        }
        return false;
    }

    /**
     * Check if a IP is on the static blacklist
     * @param string $ip the ip to check
     * @return bool
     */
    public function check_blacklist($ip)
    {
        if (in_array($ip, $this->config["security"]["ip"]["blacklist"])) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Cleanup the failed auth file
     * @return void
     */
    private function cleanup_failed_auth()
    {
        if (file_exists($this->config["paths"]["data"] . "/failed_auth.json")) {
            $failed_auth = json_decode(file_get_contents($this->config["paths"]["data"] . "/failed_auth.json"), true);
        } else {
            $failed_auth = array();
        }
        for ($i = 0; $i < count($failed_auth); $i++) {
            if ((time() - $failed_auth[$i]["time"]) > 60) {
                unset($failed_auth[$i]);
            }
            sort($failed_auth);
        }
        file_put_contents($this->config["paths"]["data"] . "/failed_auth.json", json_encode($failed_auth));
    }
}

use \PHPMailer\PHPMailer\PHPMailer;
use \PHPMailer\PHPMailer\SMTP;
use \PHPMailer\PHPMailer\Exception;

class email
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    use \synxit\utils\core;

    private \PHPMailer\PHPMailer\PHPMailer $mail;

    public function __construct()
    {
        $this->__config_construct();
        require $this->config["paths"]["main"] . '/core/lib/PHPMailer/src/Exception.php';
        require $this->config["paths"]["main"] . '/core/lib/PHPMailer/src/PHPMailer.php';
        require $this->config["paths"]["main"] . '/core/lib/PHPMailer/src/SMTP.php';
        $this->mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $this->mail->isSMTP();
        $this->mail->Host = $this->config["email"]["host"];
        $this->mail->SMTPAuth = true;
        $this->mail->Username = $this->config["email"]["username"];
        $this->mail->Password = $this->config["email"]["password"];
        $this->mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $this->mail->Port = $this->config["email"]["port"];
        $this->mail->setFrom($this->config["email"]["from"], $this->config["email"]["from_name"]);
    }

    public function add_recipient(string $email, string $name = ""): void
    {
        $this->mail->addAddress($email, $name);
    }

    public function set_subject(string $subject): void
    {
        $this->mail->Subject = $subject;
    }

    public function set_body(string $body): void
    {
        $this->mail->Body = $body;
    }

    public function set_alt_body(string $alt_body): void
    {
        $this->mail->AltBody = $alt_body;
    }

    public function send(): bool
    {
        try {
            $this->mail->send();
            return true;
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            return false;
        }
    }
}

trait cache
{
    /**
     * Set a cache value
     * @param string $type the type of the cache
     * @param string $value the key of the cache
     * @param string $data the data to cache
     * @return void
     */
    private function set_cache($type, $value, $data): void
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        if (!is_dir($this->config["paths"]["cache"] . "/" . $type_hash)) {
            mkdir($this->config["paths"]["cache"] . "/" . $type_hash);
        }
        file_put_contents($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash, $data);
    }

    /**
     * Get a cache value
     * @param string $type the type of the cache
     * @param string $value the key of the cache
     * @return string
     */
    private function get_cache($type, $value): string
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        return file_get_contents($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash);
    }

    /**
     * Get the mime type of a cache value
     * @param string $type the type of the cache
     * @param string $value the key of the cache
     */
    private function get_cache_mime($type, $value): string
    {
        $type_hash = hash($this->config["cache"]["hash_algo"], $type);
        $value_hash = hash($this->config["cache"]["hash_algo"], $value);
        return mime_content_type($this->config["paths"]["cache"] . "/" . $type_hash . "/" . $value_hash);
    }

    /**
     * Check if a cache value exists
     * @param string $type the type of the cache
     * @param string $value the key of the cache
     * @param int $expire the expire time of the cache
     * @return bool
     */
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

    /**
     * Clear a cache directory
     * @return void
     */
    public function clear_cache(): void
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
    use \synxit\apps\files;
    public array $user_data;
    public readonly string $id;
    public readonly bool $status;
    private $user_error_array = array("success" => false, "error" => array("msg" => "user not found"));

    /**
     * @param string $user
     */
    public function __construct(string $user)
    {
        $this->__config_construct();
        if ($this->user_exist($user)) {
            $this->id = $user;
            $data = json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $user . "/data.json"), true);
            $data["user_id"] = $user;
            $this->user_data = $data;
            $this->status = true;
        } else {
            $this->status = false;
        }
    }

    public function is_active(): bool
    {
        if ($this->user_data["active"]) {
            return true;
        } else {
            return false;
        }
    }
    public function __destruct()
    {
        //saves the user data
        //file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/data.json", json_encode($this->user_data));
    }

    /**
     * Checks if the user requires 2FA
     * @return bool
     */
    public function require_2fa(): bool
    {
        if ($this->user_data["secure"]["login_data"]["require_2FA"]) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Save user data in data.json
     * @return void
     */
    private function save(): void
    {
        file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/data.json", json_encode($this->user_data));
    }

    /**
     * Lock user account to prevent logins
     * @return void
     * @todo implement Email Notification
     */
    public function lock(): void
    {
        $this->user_data["lock"] = array("secret" => $this->generate_secret(64), "locked" => true);
        $this->save();
    }

    public function is_locked(): bool
    {
        if ($this->user_data["lock"]["locked"]) {
            return true;
        } else {
            return false;
        }
    }
    /**
     * Set user Status
     * @param array $data
     * @return bool
     */
    public function set_status(array $data): bool
    {
        if ($data["encrypted"] === false) {
            $this->user_data["info"]["status"]["icon"] = $data["icon"];
            $this->user_data["info"]["status"]["desc"] = $data["desc"];
        }
        return false;
    }

    public function set_private_key_ring($keyring)
    {
        file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/privateKeyRing.json", json_encode($keyring));
    }

    public function set_auth_data($data)
    {
        $this->user_data["secure"]["login_data"]["password_salt"] = $data["salt"];
        $this->user_data["secure"]["login_data"]["password_hash"] = $data["hash"];
        $this->user_data["secure"]["login_data"]["require_2FA"] = $data["require_2FA"];
        $this->save();
    }

    public function check_setup_key($key)
    {
        if ($this->user_data["secure"]["setup_key"] == $key) {
            unset($this->user_data["secure"]["setup_key"]);
            $this->save();
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get Private Key Ring
     * @return array
     */
    public function get_private_key_ring(): array
    {
        return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/privateKeyRing.json"), true);
    }

    /**
     * Get Public Key Ring
     * @return array
     */
    public function get_public_key_ring(): array
    {
        return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/publicKeyRing.json"), true);
    }

    /**
     * Get User Info
     * @return array
     */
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

    /**
     * Get User Avatar
     * @return array
     */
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
            $data["mime"] = "image/svg+xml";
            $data["img"] = base64_encode($this->unique_img($this->id));
        }
        return array("type" => "user_info", "success" => true, "data" => $data);
    }

    /**
     * Get Password Salt
     * @return string
     */
    public function get_password_salt(): string
    {
        return $this->user_data["secure"]["login_data"]["password_salt"];
    }

    /**
     * Get Password Hash
     * @return string
     */
    public function get_password_hash(): string
    {
        return $this->user_data["secure"]["login_data"]["password_hash"];
    }

    /**
     * Get Display Name
     * @return string
     */
    public function get_display_name(): string
    {
        return $this->user_data["info"]["display_name"];
    }

    /**
     * Get Status Icon
     * @return string
     */
    public function get_status_icon(): string
    {
        return $this->user_data["info"]["status_icon"];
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

    /**
     * Cleanup Log Files
     * @return void
     */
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

    /**
     * Log Access
     * @return void
     */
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

    public array $data = [];
    private string $id;
    public readonly bool $access;

    public \synxit\core\user $user;

    /**
     * @param string $session_id
     */
    function __construct(string $session_id = "undefined")
    {
        if ($session_id == "undefined") {
            $this->id = $this->generate_secret(64);
            $session_id = $this->id;
        }
        $this->__config_construct();
        if (preg_match('/^[a-zA-Z0-9.]+$/', $session_id)) {
            $this->id = $session_id;
            if (!file_exists($this->config["paths"]["data"] . "/sessions/" . $session_id . ".json")) {
                $this->access = false;
                return;
            }
            $this->id = $session_id;
            $this->reload();
            if (isset($this->data["user"])) {
                $this->user = new \synxit\core\user($this->data["user"]);
                if ($this->user->status) {
                    $this->access = true;
                } else {
                    $this->access = false;
                }
            } else {
                $this->access = false;
            }
        } else {
            return false;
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
        if ($this->user_exist($uid)) {
            $user = new \synxit\core\user($uid);
        } else {
            unset($this->data["login"]);
            return false;
        }
        $password_hash = $user->get_password_hash();
        if (hash("sha512", $password_hash . $this->data["login"]["challenge"]) === $challenge && time() <= $this->data["login"]["challenge_expire"]) {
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
     * Generate a new session
     * @return void
     */
    public function generate_session()
    {
        $this->data = array();
        $this->data["last_access"] = time();
        $this->write();
    }

    /**
     * Generate the login challenge
     * @param string $uid a user id
     * @return array
     */
    public function generate_challenge(string $uid): array
    {
        $this->generate_session();
        if ($this->user_exist($uid)) {
            $user = new \synxit\core\user($uid);
            $password_salt = $user->get_password_salt();
            $challenge = $this->generate_secret(64);
            $this->data = array("login" => array("challenge" => $challenge, "user" => $user->id, "challenge_expire" => time() + 10));
            return array("challenge" => $challenge, "salt" => $password_salt, "session" => $this->id);
        } else {
            $this->data = array("login" => array("challenge" => "null", "user" => ""));
            return array("challenge" => $this->generate_secret(64), "salt" => "0000", "session" => $this->id);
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
        $this->data = array();
    }

    /**
     * Rewrite session data
     * @return void
     */
    function write(): void
    {
        file_put_contents($this->config["paths"]["data"] . "/sessions/" . $this->id . ".json", json_encode($this->data));
    }

    /**
     * Login as a user
     * @param \synxit\core\user $user the user to login
     * @return void
     */
    function login(\synxit\core\user $user)
    {
        $this->data["user"] = $user->id;
        $this->user = new \synxit\core\user($this->data["user"]);
        unset($this->data["login"]);
    }

    function __destruct()
    {

        if ($this->data !== null && $this->data !== array()) {
            if ($this->access) {
                $this->data["last_access"] = time();
            }
            $this->write();
        }
    }
}

namespace synxit\apps;

trait files
{
    /**
     * Update the Virtual File System Constructor
     * @param array $vfsc the new vfsc
     * @return bool
     */
    public function update_vfsc(array $vfsc): bool
    {
        file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/files/vfsc.json", json_encode($vfsc));
        return true;
    }

    /**
     * Get the Virtual File System Constructor
     * @return array
     */
    public function get_vfsc(): array
    {
        return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/files/vfsc.json"), true);
    }

    /**
     * Upload a file chunk
     * @param int $file_id a file id
     * @param int $chunk_id a chunk id
     * @param array $content the chunk content
     * @return bool
     */
    public function upload_file_data_chunk(int $file_id, int $chunk_id, string $content): bool
    {
        if (!is_dir($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id)) {
            mkdir($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id);
        }
        file_put_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id . "/" . dechex($chunk_id) . ".json", $content);
        return true;
    }

    /**
     * Delete a file
     * @param int $file_id a file id
     * @return void
     */
    public function delete_file(int $file_id): bool
    {
        if (is_dir($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id)) {
            $this->rmdir($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id);
        }
        return true;
    }

    /**
     * Get a file data chunk
     * @param int $file_id a file id
     * @param int $chunk_id a chunk id
     * @return array|false
     */
    public function get_file_data_chunk(int $file_id, int $chunk_id): array|false
    {
        if (file_exists($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id . "/" . dechex($chunk_id) . ".json")) {
            return json_decode(file_get_contents($this->config["paths"]["data"] . "/users/" . $this->id . "/files/" . $file_id . "/" . dechex($chunk_id) . ".json"));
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

    function output_ascii_table(array $array): string
    {
        $table = "";
        $max_length = array();
        foreach ($array as $row) {
            foreach ($row as $key => $value) {
                if (!isset($max_length[$key])) {
                    $max_length[$key] = 0;
                }
                if (strlen($value) > $max_length[$key]) {
                    $max_length[$key] = strlen($value);
                }
            }
        }
        foreach ($array as $row) {
            $table .= "| ";
            foreach ($row as $key => $value) {
                $table .= $value . str_repeat(" ", $max_length[$key] - strlen($value) + 1) . "| ";
            }
            $table .= PHP_EOL;
        }
        return $table;
    }
    /**
     * Verify ECDSA Signature
     * @param string $pk the public key
     * @param string $data the data to verify
     * @param string $sign the signature
     * @return bool
     */
    public function ECDSA_verify($pk, $data, $sign): bool
    {
        $signature = $this->p1363_to_asn1(hex2bin($sign));
        $public_key = ("-----BEGIN PUBLIC KEY-----\n" .
            chunk_split(base64_encode(hex2bin($pk)), 64, "\n") .
            "-----END PUBLIC KEY-----"
        );
        if (openssl_verify($data, $signature, $public_key, OPENSSL_ALGO_SHA512) === 1) {
            return true;
        } else {
            return false;
        }
    }
    /**
     * Converts an IEEE P1363 signature into ASN.1/DER.
     * @param string $p1363 Binary IEEE P1363 signature.
     * @return string Binary ASN.1/DER signature.
     * @link https://stackoverflow.com/questions/68371027/verifying-an-ecdsa-p-384-or-p-256-signature-with-php-8
     */
    private function p1363_to_asn1(string $p1363): string
    {
        // P1363 format: r followed by s.

        // ASN.1 format: 0x30 b1 0x02 b2 r 0x02 b3 s.
        //
        // r and s must be prefixed with 0x00 if their first byte is > 0x7f.
        //
        // b1 = length of contents.
        // b2 = length of r after being prefixed if necessary.
        // b3 = length of s after being prefixed if necessary.

        $asn1  = '';                        // ASN.1 contents.
        $len   = 0;                         // Length of ASN.1 contents.
        $c_len = intdiv(strlen($p1363), 2); // Length of each P1363 component.

        // Separate P1363 signature into its two equally sized components.
        foreach (str_split($p1363, $c_len) as $c) {
            // 0x02 prefix before each component.
            $asn1 .= "\x02";

            if (unpack('C', $c)[1] > 0x7f) {
                // Add 0x00 because first byte of component > 0x7f.
                // Length of component = ($c_len + 1).
                $asn1 .= pack('C', $c_len + 1) . "\x00";
                $len += 2 + ($c_len + 1);
            } else {
                $asn1 .= pack('C', $c_len);
                $len += 2 + $c_len;
            }

            // Append formatted component to ASN.1 contents.
            $asn1 .= $c;
        }

        // 0x30 b1, then contents.
        return "\x30" . pack('C', $len) . $asn1;
    }

    /**
     * Decode a base32 string
     * @param string $b32 a base32 string
     * @return string
     */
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

    /**
     * Validate a user name
     * @param string $user
     * @return bool
     */
    function validate_user(string $user): bool
    {
        $user = trim($user);
        if (preg_match('/^[a-zA-Z0-9.]+$/', $user)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Generate a unique color based on a input string
     * @param string $data
     * @return string A CSS color
     */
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

    /**
     * Locate a IP address
     * @param string $ip The IP address to locate
     * @return array An array with the location data
     */
    public function locate_ip_address($ip): array|false
    {
        if (!$this->validate_ip($ip)) {
            return false;
        }
        if ($this->check_cache("locate_ip_address", $ip, 5 * 60 * 60)) {
            $data = $this->get_cache("locate_ip_address", $ip);
        } else {
            $data = file_get_contents("https://ipinfo.io/json/{$ip}");
            $this->set_cache("locate_ip_address", $ip, $data);
        }
        return json_decode($data, true);
    }

    public function validate_ip($ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        } else {
            return false;
        }
    }

    public function generate_secret(int $length): string
    {
        $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
        $secret = "";
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[rand(0, strlen($chars) - 1)];
        }
        return $secret;
    }

    public function rmdir($dir): bool
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->rmdir("$dir/$file") : unlink("$dir/$file");
        }
        return rmdir($dir);
    }

    /**
     * Clear a directory
     * @param string $dir The directory to clear
     * @return bool
     */
    public function clear_dir($dir): bool
    {
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            (is_dir("$dir/$file")) ? $this->rmdir("$dir/$file") : unlink("$dir/$file");
        }
        return true;
    }


    /**
     * Check if a string is a valid JSON
     * @param string $string The string to check
     * @return bool
     */
    function isJson($string)
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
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

    /**
     * Verify a TOTP
     * @param string $secret a secret string to generate the one-time password
     * @param int $totp the one-time password to verify
     * @return bool
     */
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

    /**
     * Clean the sessions directory (last access older than 24 hours)
     */
    public function clean_sessions()
    {
        foreach (glob($this->config["paths"]["data"] . "/sessions/*") as $file) {
            $age = (int) (time() - json_decode(file_get_contents($file), true)["last_access"]);
            if ($age >= 60 * 60 * 24) {
                unlink($file);
            }
        }
    }

    /**
     * Check if synxit accessed via webserver
     * @return bool
     */
    public function is_web(): bool
    {
        return isset($_SERVER["HTTP_HOST"]);
    }

    public function user_exist($username): bool
    {
        if (is_dir($this->config["paths"]["data"] . "/users/" . $username) && file_exists($this->config["paths"]["data"] . "/users/" . $username . "/data.json") && $this->validate_user($username)) {
            return true;
        } else {
            return false;
        }
    }

    public function create_user(string $username, string $hash, string $salt, array $data = array()): bool
    {
        if ($this->validate_user($username)) {
            if ($this->user_exist($username)) {
                return false;
            }
            mkdir($this->config["paths"]["data"] . "/users/" . $username);
            mkdir($this->config["paths"]["data"] . "/users/" . $username . "/files");
            if (isset($data["login_data"])) {
                $data["login_data"]["password_hash"] = $hash;
                $data["login_data"]["password_salt"] = $salt;
                if (!isset($data["login_data"]["require_2FA"])) {
                    $data["login_data"]["require_2FA"] = false;
                }
            } else {
                $data["login_data"] = array("password_hash" => $hash, "password_salt" => $salt, "require_2FA" => false, "totp_secret" => "");
            }
            file_put_contents($this->config["paths"]["data"] . "/users/" . $username . "/data.json", json_encode($data));
            return true;
        } else {
            return false;
        }
    }
}

namespace synxit;

class synxit
{
    use \synxit\core\config {
        \synxit\core\config::__construct as private __config_construct;
    }
    use \synxit\core\security;
    use \synxit\core\status;
    use \synxit\core\cache;
    use \synxit\utils\core;
    use \synxit\apps\files;
    use \synxit\apps\contacts;
    public function __construct()
    {
        $this->__config_construct();
    }
    public function __destruct()
    {
    }
}
$synxit = new \synxit\synxit();


/* Check if synxit accessed via webserver */
if ($synxit->is_web()) {
    $logger = new \synxit\core\logger();
    if ($synxit->config["logging"]["access_log"]) {
        $logger->access();
    }
    if ($synxit->check_blacklist($_SERVER['REMOTE_ADDR'])) {
        exit;
    }
}
