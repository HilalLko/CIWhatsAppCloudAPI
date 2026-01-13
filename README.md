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
$config['whatsapp_app_cloud_api_version'] = 'v16.0'; // or latest
```

## Usage

Load the library in your Controller:

```php
$this->load->library('whatsapp_cloud_api');
```

### Send Text Message

```php
$to = '15550000000'; // Phone number with country code
$message = 'Hello World!';
$response = $this->whatsapp_cloud_api->send_text_message($to, $message);

if ($response && !isset($response['error'])) {
    echo "Message sent!";
} else {
    echo "Error sending message.";
}
```

### Send Media (Image)

```php
$to = '15550000000';
$response = $this->whatsapp_cloud_api->send_media_message($to, 'image', 'https://example.com/image.jpg', 'My Caption');
```

### Send Template Message

```php
$to = '15550000000';
$template_name = 'hello_world';
$response = $this->whatsapp_cloud_api->send_template_message($to, $template_name, 'en_US');
```

## License
MIT
