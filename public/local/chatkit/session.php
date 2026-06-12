<?php
// ChatKit session endpoint for Moodle (AJAX-safe)
define('CHATKIT_DEBUG_LOG', 'etc/opt/chatkit_error.log');
function ck_log($msg) { @file_put_contents(CHATKIT_DEBUG_LOG, date('c') . " " . $msg . PHP_EOL, FILE_APPEND); }

error_reporting(E_ALL);
ini_set('display_errors', '0');
set_error_handler(function($errno, $errstr, $errfile, $errline) { ck_log("PHP ERROR [$errno] $errstr in $errfile:$errline"); return false; });
set_exception_handler(function($e){ ck_log("UNCAUGHT EXCEPTION: ".$e->getMessage()." in ".$e->getFile().":".$e->getLine()); http_response_code(500); header('Content-Type: application/json'); echo json_encode(['error'=>'Internal server error']); exit; });

try {
    // Load Moodle core config
    require_once(__DIR__ . '/../../config.php');

    // AJAX-safe authentication: return 401 JSON instead of redirect
    if (!function_exists('isloggedin') || !isloggedin() || (function_exists('isguestuser') && isguestuser())) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error'=>'not_logged_in']);
        exit;
    }

    global $USER;
    $userid = isset($USER->id) ? (string)$USER->id : "anonymous";

    // Load OpenAI key
    $keyfile = '/var/www/keys/openai_api_key';
                
    $openai_key = @trim(@file_get_contents($keyfile));
     
  if (empty($openai_key)) {
        ck_log("Missing API key file at $keyfile");
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error'=>'Server misconfigured: missing API key']);
        exit;
    }

    // Workflow ID
    $workflow = 'wf_6a1985d3d3e48190bca53420b0131165021cffdf3547726c';

    // Prepare payload (explicit JSON build)
    $payload_arr = [
        "workflow" => [ "id" => $workflow ],
        "user" => (string)$userid
    ];

    $payload_json = json_encode($payload_arr, JSON_UNESCAPED_SLASHES);
   file_put_contents('etc/opt/chatkit_payload.log', date('c')." ".$payload_json.PHP_EOL, FILE_APPEND);

    $ch = curl_init('https://api.openai.com/v1/chatkit/sessions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload_json,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $openai_key,
            'Content-Type: application/json',
            'OpenAI-Beta: chatkit_beta=v1',
        ],
    ]);

    $response = curl_exec($ch);
    $curlerr = curl_error($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $curlerr) {
        ck_log("cURL failure: $curlerr");
        http_response_code(502);
        header('Content-Type: application/json');
        echo json_encode(['error'=>'Upstream request failed']);
        exit;
    }

    if ($httpcode >= 400) {
        ck_log("OpenAI returned HTTP $httpcode - response: $response");
    }

    header('Content-Type: application/json');
    http_response_code($httpcode);
    echo $response;
    exit;

} catch (Throwable $e) {
    ck_log("Catch Throwable: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error'=>'Internal server error']);
    exit;
}
