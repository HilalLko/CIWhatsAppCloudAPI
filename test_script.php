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
$response = $whatsapp->send_media_link_message('1234567890', 'image', 'https://example.com/image.jpg', 'Caption');
print_r($response);

// Test Send Media (Upload)
echo "Testing Send Media (Upload)...\n";
$dummy_file = 'dummy_image.jpg';
file_put_contents($dummy_file, 'dummy content'); // Create a dummy file
$response = $whatsapp->send_media('1234567890', 'image', $dummy_file, 'Caption');
print_r($response);
unlink($dummy_file); // Clean up

// Test Send Template Message
echo "Testing Send Template Message...\n";
$components = [
    [
        'type' => 'body',
        'parameters' => [
            ['type' => 'text', 'text' => 'Variable 1']
        ]
    ]
];
$response = $whatsapp->send_template_message('1234567890', 'hello_world', 'en_US', $components);
print_r($response);

// Test Send Reply Buttons
echo "Testing Send Reply Buttons...\n";
$buttons = [
    ['id' => 'btn1', 'title' => 'Yes'],
    ['id' => 'btn2', 'title' => 'No']
];
$response = $whatsapp->send_reply_buttons('1234567890', 'Do you accept?', $buttons, 'Header', 'Footer');
print_r($response);

// Test Send List Message
echo "Testing Send List Message...\n";
$sections = [
    [
        'title' => 'Section 1',
        'rows' => [
            ['id' => 'option1', 'title' => 'Option 1', 'description' => 'Description 1'],
            ['id' => 'option2', 'title' => 'Option 2']
        ]
    ]
];
$response = $whatsapp->send_list_message('1234567890', 'Please select', 'Menu', $sections, 'Header', 'Footer');
print_r($response);

// Test Send Single Product
echo "Testing Send Single Product...\n";
$response = $whatsapp->send_single_product('1234567890', 'CATALOG_ID', 'PRODUCT_ID', 'Body', 'Footer');
print_r($response);

// Test Send Product List
echo "Testing Send Product List...\n";
$product_sections = [
    [
        'title' => 'Section 1',
        'product_items' => [
            ['product_retailer_id' => 'PID1'],
            ['product_retailer_id' => 'PID2']
        ]
    ]
];
$response = $whatsapp->send_product_list('1234567890', 'CATALOG_ID', $product_sections, 'Header', 'Body', 'Footer');
print_r($response);

echo "Test Complete.\n";
