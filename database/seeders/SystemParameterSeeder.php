<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\SystemParameterContract;
use App\Models\SystemParameter;
use Illuminate\Database\Seeder;
use RuntimeException;

class SystemParameterSeeder extends Seeder
{
    public function __construct(
        private readonly SystemParameterContract $parameters,
    ) {}

    public function run(): void
    {
        $defaults = config('recapp.default_system_parameters');

        if (! is_array($defaults)) {
            throw new RuntimeException('Configurazione parametri di sistema default non valida in config/recapp.php.');
        }

        foreach ($defaults as $key => $definition) {
            if (! is_string($key) || ! is_array($definition) || ! array_key_exists('value', $definition)) {
                throw new RuntimeException('Definizione parametro di sistema non valida in config/recapp.php.');
            }

            $serialized = SystemParameter::serializeValue($definition['value']);
            $description = isset($definition['description']) && is_string($definition['description'])
                ? $definition['description']
                : null;

            $parameter = SystemParameter::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $serialized['value'],
                    'type' => $serialized['type'],
                    'description' => $description,
                ],
            );

            if ($parameter->wasRecentlyCreated) {
                $this->parameters->forget($key);
            }
        }
    }
}
