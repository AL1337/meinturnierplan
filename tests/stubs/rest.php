<?php
/**
 * Minimal stand-ins for the WordPress error and REST request classes.
 */

if (!class_exists('WP_Error')) {
  class WP_Error {
    private $code;
    private $message;
    private $data;

    public function __construct($code = '', $message = '', $data = '') {
      $this->code = $code;
      $this->message = $message;
      $this->data = $data;
    }

    public function get_error_code() {
      return $this->code;
    }

    public function get_error_message() {
      return $this->message;
    }

    public function get_error_data() {
      return $this->data;
    }
  }
}

if (!class_exists('WP_REST_Request')) {
  class WP_REST_Request {
    private $params;

    public function __construct(array $params = array()) {
      $this->params = $params;
    }

    public function get_param($name) {
      return isset($this->params[$name]) ? $this->params[$name] : null;
    }
  }
}
