<?php

namespace App\Enums;

enum EmployeeType: string
{
    case Supervisor = 'supervisor';
    case FieldWorker = 'field_worker';

    public function label(): string
    {
        return match ($this) {
            self::Supervisor => 'Supervisor',
            self::FieldWorker => 'Field worker',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->all();
    }
}
