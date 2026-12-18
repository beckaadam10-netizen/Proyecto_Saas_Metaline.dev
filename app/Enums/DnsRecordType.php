<?php

namespace App\Enums;

enum DnsRecordType: string
{
    case A = 'A';
    case Aaaa = 'AAAA';
    case Cname = 'CNAME';
    case Mx = 'MX';
    case Txt = 'TXT';
    case Ns = 'NS';
    case Srv = 'SRV';
    case Caa = 'CAA';

    /** Lleva prioridad. */
    public function hasPriority(): bool
    {
        return in_array($this, [self::Mx, self::Srv], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->value], self::cases());
    }
}
