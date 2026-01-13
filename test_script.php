<?php
// Mocking the CodeIgniter environment

define('BASEPATH', 'system/');

class CI_Config
{
    private $config = [];

    public function load($file, $use_sections = FALSE, $fail_gracefully = FALSE)
    {
        $this->config['whatsapp_app_cloud_api_token'] = 'MOCK_TOKEN';
        $this->config['whatsapp_app_cloud_api_phone_number_id'] = 'MOCK_PHONE_ID';
        $this->config['whatsapp_app_cloud_api_version'] = 'v16.0';
        return true;
    }

    public function item($item, $index = '')
    {
        return isset($this->config[$item]) ? $this->config[$item] : null;
    }
}

class CI_Controller
{
    public $config;

    public function __construct()
    {
        $this->config = new CI_Config();
    }
}

function &get_instance()
{
    static $instance;
    if (!isset($instance)) {
        $instance = new CI_Controller();
    }
    return $instance;
}

function log_message($level, $message)
{
    echo "[$level] $message\n";
}

// Load the library
require_once 'application/libraries/Whatsapp_cloud_api.php';

// Instantiate
echo "Instantiating Library...\n";
$whatsapp = new Whatsapp_cloud_api();

// Test Send Text (this will fail at cURL because credentials are mock, but logic will run)
echo "Testing Send Text...\n";
$response = $whatsapp->send_text_message('1234567890', 'Hello from Test');
print_r($response);

// Test Send Media
echo "Testing Send Media...\n";
$response = $whatsapp->send_media_message('1234567890', 'image', 'https://example.com/image.jpg', 'Caption');
print_r($response);

echo "Test Complete.\n";
