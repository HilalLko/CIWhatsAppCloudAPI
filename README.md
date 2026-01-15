# CodeIgniter 3 WhatsApp Cloud API Library

A simple, drop-in CodeIgniter 3 library to interact with the official WhatsApp Cloud API. Send text messages, media (images, videos, documents), and template messages (business initiated) easily.

## Features
- Send Text Messages
- Send Media Messages (Image, Video, Document, Audio, Sticker, etc.)
- Send Template Messages (Required for starting conversations)
- Easy configuration

## Installation

1.  Copy `application/libraries/Whatsapp_cloud_api.php` to your `application/libraries` folder.
2.  Copy `application/config/whatsapp_cloud_api.php` to your `application/config` folder.

## Configuration

Open `application/config/whatsapp_cloud_api.php` and set your credentials:

```php
$config['whatsapp_app_cloud_api_token'] = 'YOUR_ACCESS_TOKEN';
$config['whatsapp_app_cloud_api_phone_number_id'] = 'YOUR_PHONE_NUMBER_ID';
$config['whatsapp_app_cloud_api_version'] = 'v23.0'; // or latest
```

## Usage

Load the library in your Controller:

```php
$this->load->library('whatsapp_cloud_api');
```

### Send Text Message

```php
$to = '15550000000'; // Phone number with country code (no +)
$message = 'Hello World!';
$response = $this->whatsapp_cloud_api->send_text_message($to, $message);
```

### Send Media Message (via URL)

Use this method when your media is hosted on a public URL.

```php
$to = '15550000000';
$media_url = 'https://example.com/image.jpg';
$response = $this->whatsapp_cloud_api->send_media_link_message($to, 'image', $media_url, 'Caption Here');
```

### Send Media Message (via Upload)

Use this method to upload a local file to WhatsApp servers before sending.

```php
$to = '15550000000';
$file_path = '/path/to/local/file.pdf';
$response = $this->whatsapp_cloud_api->send_media($to, 'document', $file_path, 'My Document', 'Optional-Reply-Message-ID');
```

### Send Template Message

```php
$to = '15550000000';
$template_name = 'hello_world';
$language_code = 'en_US';
// Optional components (header, body variables, etc.)
$components = [
    [
        'type' => 'body',
        'parameters' => [
            ['type' => 'text', 'text' => 'John Doe'] // {{1}} variable
        ]
    ]
];
$response = $this->whatsapp_cloud_api->send_template_message($to, $template_name, $language_code, $components);
```

### Send Interactive Reply Buttons

```php
$to = '15550000000';
$body = 'Do you confirm this appointment?';
$buttons = [
    ['id' => 'yes_btn', 'title' => 'Yes, Confirm'],
    ['id' => 'no_btn', 'title' => 'No, Reschedule']
];
$response = $this->whatsapp_cloud_api->send_reply_buttons($to, $body, $buttons, 'Appointment Reminder', 'Footer Text');
```

### Send Interactive List Message

```php
$to = '15550000000';
$body = 'Please select a service';
$button_text = 'View Menu';
$sections = [
    [
        'title' => 'Main Services',
        'rows' => [
            ['id' => 'svc_1', 'title' => 'Consultation', 'description' => '30 mins'],
            ['id' => 'svc_2', 'title' => 'Support', 'description' => '1 hour']
        ]
    ]
];
$response = $this->whatsapp_cloud_api->send_list_message($to, $body, $button_text, $sections, 'Services', 'Select one');
```

### Send Single Product Message

```php
$to = '15550000000';
$catalog_id = 'YOUR_CATALOG_ID';
$product_id = 'YOUR_PRODUCT_RETAILER_ID';
$response = $this->whatsapp_cloud_api->send_single_product($to, $catalog_id, $product_id, 'Check this out!');
```

### Send Product List Message

```php
$to = '15550000000';
$catalog_id = 'YOUR_CATALOG_ID';
$sections = [
    [
        'title' => 'Best Sellers',
        'product_items' => [
            ['product_retailer_id' => 'PROD_123'],
            ['product_retailer_id' => 'PROD_456']
        ]
    ]
];
$response = $this->whatsapp_cloud_api->send_product_list($to, $catalog_id, $sections, 'Our Collection', 'Top picks for you');
```

## License
MIT
