<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Cloud API Library for CodeIgniter 3.x
 *
 * Provides methods to send text, media, and interactive messages using the official
 * WhatsApp Business Cloud API (Meta).
 *
 * Supported message types:
 * - Text (with optional URL preview & reply context)
 * - Media (image, video, audio, document, sticker) - via upload or direct link
 * - Interactive: Reply Buttons, List Messages, Single Product, Product List
 *
 * @package     Libraries
 * @category    Communication
 * @author      Hilal Rauf
 * @copyright   2025-2026
 * @license     MIT
 * @link        https://developers.facebook.com/docs/whatsapp/cloud-api
 * @version     1.0.1
 */
class Whatsapp_cloud_api
{

    protected $CI;
    protected $api_token;
    protected $phone_number_id;
    protected $api_version;
    protected $api_url;

    /**
     * Constructor
     *
     * @param array $params Initialization parameters
     */
    public function __construct($params = array())
    {
        $this->CI =& get_instance();

        // Load config if not passed in params
        if (empty($params)) {
            $this->CI->config->load('whatsapp_cloud_api', TRUE);
            $this->api_token = $this->CI->config->item('whatsapp_app_cloud_api_token', 'whatsapp_cloud_api');
            $this->phone_number_id = $this->CI->config->item('whatsapp_app_cloud_api_phone_number_id', 'whatsapp_cloud_api');
            $this->api_version = $this->CI->config->item('whatsapp_app_cloud_api_version', 'whatsapp_cloud_api');
        } else {
            $this->api_token = isset($params['whatsapp_app_cloud_api_token']) ? $params['whatsapp_app_cloud_api_token'] : '';
            $this->phone_number_id = isset($params['whatsapp_app_cloud_api_phone_number_id']) ? $params['whatsapp_app_cloud_api_phone_number_id'] : '';
            $this->api_version = isset($params['whatsapp_app_cloud_api_version']) ? $params['whatsapp_app_cloud_api_version'] : 'v23.0';
        }

        // Validate config
        if (empty($this->api_token) || empty($this->phone_number_id)) {
            log_message('error', 'WhatsApp Cloud API: Missing API Token or Phone Number ID.');
        }

        $this->api_url = 'https://graph.facebook.com/' . $this->api_version . '/' . $this->phone_number_id . '/messages';
    }

    /**
     * Send Text Message
     *
     * @param string $to Recipient phone number (with country code, no +)
     * @param string $message Text message body
     * @param bool $preview_url Whether to show preview for URLs in text
     * @return array|bool Response from API or FALSE on failure
     */
    public function send_text_message($to, $message, $preview_url = false)
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => $preview_url,
                'body' => $message
            ]
        ];

        return $this->_send_request($payload);
    }

    // -------------------------------------------------------------------------
    //                          MEDIA MESSAGES
    // -------------------------------------------------------------------------

    /**
     * Send media message after uploading file to WhatsApp servers
     *
     * @param string      $to        Recipient phone number
     * @param string      $type      Media type: image|video|audio|document|sticker
     * @param string      $file_path Local filesystem path to media file
     * @param string      $caption   Optional caption (for image/video/document)
     * @param string|null $reply_to  Optional message ID to reply to
     * @return array API response or error
     */
    public function send_media($to, $type, $file_path, $caption = '', $reply_to = null)
    {
        if (!file_exists($file_path)) {
            return ['error' => 'File not found'];
        }

        $media_id = $this->_upload_media($file_path);
        if (isset($media_id['error']))
            return $media_id;

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => $type,
            $type => ['id' => $media_id]
        ];

        if ($caption && in_array($type, ['image', 'video', 'document'])) {
            $payload[$type]['caption'] = $caption;
        }

        if ($reply_to)
            $payload['context'] = ['message_id' => $reply_to];

        return $this->_send_request($payload);
    }

    /**
     * Send media message using direct public URL (no upload required)
     *
     * @param string      $to                    Recipient phone number
     * @param string      $type                  Media type: image|video|audio|document|sticker
     * @param string      $media_identifier      Publicly accessible URL to media
     * @param string      $caption               Optional caption
     * @param string|null $reply_to              Optional message ID to reply to
     * @return array|bool API response or error
     */
    public function send_media_link_message($to, $type, $media_identifier, $caption = '', $filename = '')
    {
        $valid_types = ['image', 'video', 'document', 'audio', 'sticker'];
        if (!in_array($type, $valid_types)) {
            log_message('error', 'WhatsApp Cloud API: Invalid media type ' . $type);
            return false;
        }

        $media_object = [];

        // Check if identifier is URL or ID
        if (filter_var($media_identifier, FILTER_VALIDATE_URL)) {
            $media_object['link'] = $media_identifier;
        } else {
            $media_object['id'] = $media_identifier;
        }

        if (!empty($caption) && in_array($type, ['image', 'video', 'document'])) {
            $media_object['caption'] = $caption;
        }

        if (!empty($filename) && $type === 'document') {
            $media_object['filename'] = $filename;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => $type,
            $type => $media_object
        ];

        return $this->_send_request($payload);
    }

    /**
     * Upload media file to WhatsApp servers and get media ID
     *
     * @param string $file_path Path to local media file
     * @return string|array Media ID on success, error array on failure
     */
    private function _upload_media($file_path)
    {
        $url = 'https://graph.facebook.com/' . $this->api_version . '/' . $this->phone_number_id . '/media';

        $mime = mime_content_type($file_path);

        $post = [
            'file' => new CURLFile($file_path, $mime, basename($file_path)),
            'messaging_product' => 'whatsapp'
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->api_token
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        return $response['id'] ?? ['error' => $response['error'] ?? 'Upload failed'];
    }

    /**
     * Send Template Message
     *
     * @param string $to Recipient phone number
     * @param string $template_name Name of the template
     * @param string $language_code Language code (e.g., 'en_US')
     * @param array $components Array of components (header, body, buttons)
     * @return array|bool Response from API
     */
    public function send_template_message($to, $template_name, $language_code = 'en_US', $components = [])
    {
        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template_name,
                'language' => [
                    'code' => $language_code
                ]
            ]
        ];

        if (!empty($components)) {
            $data['template']['components'] = $components;
        }

        return $this->_send_request($data);
    }

    // -------------------------------------------------------------------------
    //                      INTERACTIVE MESSAGES - BUTTONS
    // -------------------------------------------------------------------------

    /**
     * Send interactive message with up to 3 reply buttons
     *
     * @param string $to           Recipient phone number
     * @param string $body_text    Main message text
     * @param array  $buttons      Array of buttons: [['id' => string, 'title' => string], ...]
     * @param string $header_text  Optional header text
     * @param string $footer_text  Optional footer text
     * @param string|null $reply_to Optional message ID to reply to
     * @return array API response or error
     */
    public function send_reply_buttons($to, $body_text, array $buttons, $header_text = '', $footer_text = '', $reply_to = null)
    {
        if (count($buttons) < 1 || count($buttons) > 3) {
            return ['error' => 'Reply buttons count must be between 1 and 3'];
        }

        $action_buttons = [];
        foreach ($buttons as $btn) {
            $action_buttons[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => $btn['id'],
                    'title' => mb_substr($btn['title'], 0, 20)
                ]
            ];
        }

        $interactive = [
            'type' => 'button',
            'body' => ['text' => $body_text],
            'action' => ['buttons' => $action_buttons]
        ];

        if ($header_text)
            $interactive['header'] = ['type' => 'text', 'text' => $header_text];
        if ($footer_text)
            $interactive['footer'] = ['text' => $footer_text];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        if ($reply_to)
            $payload['context'] = ['message_id' => $reply_to];

        return $this->_send_request($payload);
    }

    // -------------------------------------------------------------------------
    //                     INTERACTIVE MESSAGES - LIST
    // -------------------------------------------------------------------------

    /**
     * Send interactive list message (menu with sections)
     *
     * @param string $to           Recipient phone number
     * @param string $body_text    Main message text
     * @param string $button_text  Text on the list button
     * @param array  $sections     Array of sections with rows
     * @param string $header_text  Optional header
     * @param string $footer_text  Optional footer
     * @param string|null $reply_to Optional reply context
     * @return array
     */
    public function send_list_message($to, $body_text, $button_text, array $sections, $header_text = '', $footer_text = '', $reply_to = null)
    {
        $interactive = [
            'type' => 'list',
            'body' => ['text' => $body_text],
            'action' => [
                'button' => $button_text,
                'sections' => $sections
            ]
        ];

        if ($header_text)
            $interactive['header'] = ['type' => 'text', 'text' => $header_text];
        if ($footer_text)
            $interactive['footer'] = ['text' => $footer_text];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        if ($reply_to)
            $payload['context'] = ['message_id' => $reply_to];

        return $this->_send_request($payload);
    }

    // -------------------------------------------------------------------------
    //                   INTERACTIVE MESSAGES - PRODUCTS
    // -------------------------------------------------------------------------

    /**
     * Send single product interactive message
     *
     * @param string      $to                Recipient phone number
     * @param string      $catalog_id        Catalog ID from WhatsApp Business Manager
     * @param string      $product_retailer_id Product retailer ID
     * @param string      $body_text         Optional body text
     * @param string      $footer_text       Optional footer text
     * @param string|null $reply_to          Optional reply context
     * @return array
     */
    public function send_single_product($to, $catalog_id, $product_retailer_id, $body_text = '', $footer_text = '', $reply_to = null)
    {
        $interactive = [
            'type' => 'product',
            'action' => [
                'catalog_id' => $catalog_id,
                'product_retailer_id' => $product_retailer_id
            ]
        ];

        if ($body_text)
            $interactive['body'] = ['text' => $body_text];
        if ($footer_text)
            $interactive['footer'] = ['text' => $footer_text];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        if ($reply_to)
            $payload['context'] = ['message_id' => $reply_to];

        return $this->_send_request($payload);
    }

    /**
     * Send multi-product list interactive message
     *
     * @param string      $to           Recipient phone number
     * @param string      $catalog_id   Catalog ID
     * @param array       $sections     Sections with product items
     * @param string      $header_text  Optional header
     * @param string      $body_text    Optional body
     * @param string      $footer_text  Optional footer
     * @param string|null $reply_to     Optional reply context
     * @return array
     */
    public function send_product_list($to, $catalog_id, array $sections, $header_text = '', $body_text = '', $footer_text = '', $reply_to = null)
    {
        $interactive = [
            'type' => 'product_list',
            'action' => [
                'catalog_id' => $catalog_id,
                'sections' => $sections
            ]
        ];

        if ($header_text)
            $interactive['header'] = ['type' => 'text', 'text' => $header_text];
        if ($body_text)
            $interactive['body'] = ['text' => $body_text];
        if ($footer_text)
            $interactive['footer'] = ['text' => $footer_text];

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive
        ];

        if ($reply_to)
            $payload['context'] = ['message_id' => $reply_to];

        return $this->_send_request($payload);
    }

    /**
     * Internal method to send request to Graph API
     *
     * @param array $data Request payload
     * @return mixed Decoded response or FALSE
     */
    protected function _send_request($data)
    {
        $headers = [
            'Authorization: Bearer ' . $this->api_token,
            'Content-Type: application/json'
        ];

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $this->api_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Optional: Set to true in production with proper certs
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            log_message('error', 'WhatsApp Cloud API cURL Error: ' . $error);
            return false;
        }

        $result = json_decode($response, true);

        // Simple error logging based on API response
        if (isset($result['error'])) {
            log_message('error', 'WhatsApp Cloud API Error: ' . json_encode($result['error']));
        }

        return $result;
    }
}
