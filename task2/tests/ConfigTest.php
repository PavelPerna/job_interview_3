<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        $this->tempFile = tempnam(sys_get_temp_dir(), 'phpunit_yaml_') . '.yaml';
        file_put_contents($this->tempFile, <<<YAML
        app:
          name: TestApp
          debug: true
        pagination:
          default_per_page: 10
          per_page_options:
            - 10
            - 20
            - 50
        nested:
          a:
            b: deep_value
        YAML);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }
    }

    public function test_get_returns_top_level_array(): void
    {
        $config = new Config($this->tempFile);

        $this->assertIsArray($config->get('pagination'));
    }

    public function test_get_returns_nested_value_via_dot_notation(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame('TestApp', $config->get('app.name'));
    }

    public function test_get_returns_deeply_nested_value(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame('deep_value', $config->get('nested.a.b'));
    }

    public function test_get_returns_null_for_missing_key_by_default(): void
    {
        $config = new Config($this->tempFile);

        $this->assertNull($config->get('nonexistent'));
    }

    public function test_get_returns_custom_default_for_missing_key(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame('fallback', $config->get('nonexistent', 'fallback'));
    }

    public function test_get_returns_default_when_intermediate_key_is_missing(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame(42, $config->get('app.missing.deep', 42));
    }

    public function test_get_returns_default_when_intermediate_value_is_not_array(): void
    {
        $config = new Config($this->tempFile);

        // 'app.name' is a string — traversing further must return the default
        $this->assertSame('default', $config->get('app.name.sub', 'default'));
    }

    public function test_get_returns_boolean_value(): void
    {
        $config = new Config($this->tempFile);

        $this->assertTrue($config->get('app.debug'));
    }

    public function test_get_returns_integer_value(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame(10, $config->get('pagination.default_per_page'));
    }

    public function test_get_returns_array_value(): void
    {
        $config = new Config($this->tempFile);

        $this->assertSame([10, 20, 50], $config->get('pagination.per_page_options'));
    }
}
