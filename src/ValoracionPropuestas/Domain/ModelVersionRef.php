<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class ModelVersionRef
{
    public function __construct(
        public readonly string $code,
        public readonly string $semanticVersion,
        public readonly string $engineVersion,
        public readonly string $status = 'borrador',
    ) {
        $this->assertFilled($code, 'code');
        $this->assertFilled($semanticVersion, 'semanticVersion');
        $this->assertFilled($engineVersion, 'engineVersion');
    }

    /**
     * @return array<string,string>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'semantic_version' => $this->semanticVersion,
            'engine_version' => $this->engineVersion,
            'status' => $this->status,
        ];
    }

    private function assertFilled(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException('ModelVersionRef requiere ' . $field . '.');
        }
    }
}
