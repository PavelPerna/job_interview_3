<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\Yaml\Yaml;

class Config
{
    /** @var array<string, mixed> */
    private array $data;

    public function __construct(string $path)
    {
        $this->data = Yaml::parseFile($path);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $node = $this->data;

        foreach ($parts as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return $default;
            }
            $node = $node[$part];
        }

        return $node;
    }
}
