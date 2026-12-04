<?php
declare(strict_types=1);

namespace App\Services;

final class DateRange
{
    public const PRESETS = ['today' => 'امروز', '7' => '۷ روز', '30' => '۳۰ روز'];
    private const MAX_DAYS = 90;

    private function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly string $preset,
    ) {
    }

    public static function fromQuery(array $query): self
    {
        $from = parse_jalali_date($query['from'] ?? null);
        $to = parse_jalali_date($query['to'] ?? null);
        if ($from !== null || $to !== null) {
            $from ??= $to;
            $to ??= date('Y-m-d');
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $earliest = date('Y-m-d', strtotime($to . ' -' . (self::MAX_DAYS - 1) . ' day'));
            return new self(max($from, $earliest), $to, 'custom');
        }
        $preset = (string) ($query['range'] ?? '7');
        $days = match ($preset) {
            'today' => 1,
            '30'    => 30,
            default => 7,
        };
        $preset = array_key_exists($preset, self::PRESETS) ? $preset : '7';
        return new self(date('Y-m-d', strtotime('-' . ($days - 1) . ' day')), date('Y-m-d'), $preset);
    }

    public function days(): array
    {
        $list = [];
        for ($day = strtotime($this->from); $day <= strtotime($this->to); $day += 86400) {
            $list[] = date('Y-m-d', $day);
        }
        return $list;
    }

    public function start(): string
    {
        return $this->from . ' 00:00:00';
    }

    public function end(): string
    {
        return $this->to . ' 23:59:59';
    }

    public function label(): string
    {
        if ($this->from === $this->to) {
            return jdate('long', $this->from);
        }
        return jdate('long', $this->from) . ' تا ' . jdate('long', $this->to);
    }
}
