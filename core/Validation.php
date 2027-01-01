<?php
// core/Validation.php - input validation

class Validation
{
    private $errors = [];
    private $data = [];

    public function __construct($data)
    {
        $this->data = $this->sanitize($data);
    }

    private function sanitize($data)
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    public function required($field, $message = null)
    {
        if (empty($this->data[$field])) {
            $this->errors[$field][] = $message ?? "The $field field is required";
        }
        return $this;
    }

    public function email($field, $message = null)
    {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?? "The $field field must be a valid email address";
        }
        return $this;
    }

    public function min($field, $length, $message = null)
    {
        if (!empty($this->data[$field]) && strlen($this->data[$field]) < $length) {
            $this->errors[$field][] = $message ?? "The $field field must be at least $length characters";
        }
        return $this;
    }

    public function max($field, $length, $message = null)
    {
        if (!empty($this->data[$field]) && strlen($this->data[$field]) > $length) {
            $this->errors[$field][] = $message ?? "The $field field must be less than $length characters";
        }
        return $this;
    }

    public function numeric($field, $message = null)
    {
        if (!empty($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = $message ?? "The $field field must be a number";
        }
        return $this;
    }

    public function passes()
    {
        return empty($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }

    public function validated()
    {
        return $this->data;
    }
}
