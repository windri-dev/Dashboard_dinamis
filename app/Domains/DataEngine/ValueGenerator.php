<?php

namespace App\Domains\DataEngine;

use Faker\Factory as Faker;
use Illuminate\Support\Str;

class ValueGenerator
{
    protected $faker;

    public function __construct()
    {
        $this->faker = Faker::create();
    }

    /**
     * Generate value based on pattern and column definition
     */
    public function generateValue(array $column, array $patterns = []): mixed
    {
        $columnName = $column['column_name'];
        $columnType = $column['type'];

        // 1. Pattern-based generation if pattern exists
        if (isset($patterns[$columnName])) {
            return $this->generateByPattern($patterns[$columnName]);
        }

        // 2. Fallback to type-based generation
        return $this->generateByType($columnType, $columnName, $column['options'] ?? []);
    }

    protected function generateByPattern(array $pattern): mixed
    {
        // Use distribution if highly repetitive
        if (isset($pattern['value_distribution']) && ($pattern['unique_ratio'] ?? 1) < 0.2) {
            $values = array_keys($pattern['value_distribution']);

            return $values[array_rand($values)];
        }

        // Use semantic generators if detected
        if (isset($pattern['content_intelligence']['detected_content_type'])) {
            return $this->generateSemanticValue($pattern['content_intelligence']['detected_content_type']);
        }

        return $this->generateByType($pattern['type'], $pattern['column_name']);
    }

    protected function generateSemanticValue(string $type): mixed
    {
        switch ($type) {
            case 'email': return $this->faker->safeEmail();
            case 'name': return $this->faker->name();
            case 'phone': return $this->faker->phoneNumber();
            case 'address': return $this->faker->address();
            case 'url': return $this->faker->url();
            case 'ip_address': return $this->faker->ipv4();
            default: return null;
        }
    }

    protected function generateByType(string $type, string $name, array $options = []): mixed
    {
        switch (strtolower($type)) {
            case 'string':
            case 'varchar':
                return $this->generateString($name);
            case 'integer':
            case 'int':
            case 'bigint':
                return $this->faker->numberBetween(1, 1000);
            case 'decimal':
            case 'float':
                return $this->faker->randomFloat(2, 1, 10000);
            case 'boolean':
                return $this->faker->boolean();
            case 'date':
                return $this->faker->date();
            case 'datetime':
            case 'timestamp':
                return $this->faker->dateTime();
            case 'text':
            case 'longtext':
                return $this->faker->paragraph();
            case 'enum':
                $values = $options['values'] ?? ['option1', 'option2'];

                return $values[array_rand($values)];
            case 'uuid':
                return (string) Str::uuid();
            default:
                return Str::random(10);
        }
    }

    protected function generateString(string $name): string
    {
        if (stripos($name, 'name') !== false) {
            return $this->faker->name();
        }
        if (stripos($name, 'email') !== false) {
            return $this->faker->safeEmail();
        }
        if (stripos($name, 'phone') !== false) {
            return $this->faker->phoneNumber();
        }
        if (stripos($name, 'title') !== false) {
            return $this->faker->sentence(3);
        }

        return Str::random(10);
    }
}
