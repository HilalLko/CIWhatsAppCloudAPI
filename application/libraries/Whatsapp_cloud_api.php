<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp Cloud API V2 Library for CodeIgniter 3
 *
 * A library to interact with the official WhatsApp Cloud API.
 * Defines methods to send text and media messages.
 *
 * @package    CodeIgniter
 * @subpackage Libraries
 * @category   Communication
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
            $this->api_version = isset($params['whatsapp_app_cloud_api_version']) ? $params['whatsapp_app_cloud_api_version'] : 'v16.0';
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
        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => $preview_url,
                'body' => $message
            ]
        ];

        return $this->_send_request($data);
    }

    /**
     * Send Media Message (Image, Video, Document, Audio)
     * 
     * @param string $to Recipient phone number
     * @param string $type Media type: 'image', 'video', 'document', 'audio'
     * @param string $media_identifier Can be a URL (link) or an ID (id)
     * @param string $caption Optional caption (for image, video, document)
     * @param string $filename Optional filename (for document)
     * @return array|bool Response from API or FALSE on failure
     */
    public function send_media_message($to, $type, $media_identifier, $caption = '', $filename = '')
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

        $data = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => $type,
            $type => $media_object
        ];

        return $this->_send_request($data);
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
