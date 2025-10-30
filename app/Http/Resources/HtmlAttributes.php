<?php

namespace App\Http\Resources;

class HtmlAttributes
{
    private array $attributes = [];

    public function __construct(array|HtmlAttributes $attr = [])
    {
        if (!is_array($attr)) {
            $attr = $attr->get_attributes();
        }
        $this->set($attr);
    }

    public static function make(null|string|HtmlAttributes|array $attr = []): self
    {
        if (!$attr) {
            return new static();
        }
        if (is_string($attr)) {
            return new static(['class' => $attr]);
        }
        if (is_array($attr)) {
            return new static($attr);
        }
        return $attr;
    }

    public function set(string|array $name, ?string $value = null): void
    {
        if (is_array($name)) {
            foreach ($name as $_name => $value) {
                $this->set($_name, $value);
            }
            return;
        }
        if (empty($value)) {
            return;
        }
        if ($name === 'class' && isset($this->attributes[$name])) {
            // Handle multiple class values
            $this->attributes[$name] .= ' ' . $value;
        } else {
            $this->attributes[$name] = $value;
        }
    }

    public function setIf(bool $condition, string $name, ?string $value = null): void
    {
        if ($condition) {
            $this->set($name, $value);
        }
    }

    public function remove(string $name): void
    {
        unset($this->attributes[$name]);
    }

    public function remove_class(string $value): void
    {
        if (!isset($this->attributes['class'])) {
            return;
        }
        // Remove a single class value
        $classes = explode(' ', $this->attributes['class']);
        $classes = array_diff($classes, array($value));
        $this->attributes['class'] = implode(' ', $classes);
    }

    public function get_string(): string
    {
        $string = '';

        foreach ($this->attributes as $name => $value) {
            if ($name === 'class') {
                // Handle multiple class values
                $value = implode(' ', array_unique(explode(' ', $value)));
            }
            $string .= $name . '="' . $value . '" ';
        }

        return trim($string);
    }

    public function __toString(): string
    {
        return $this->get_string();
    }

    public function get_attributes()
    {
        return $this->attributes;
    }
}
