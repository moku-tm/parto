<?php
declare(strict_types=1);

namespace App\Services;

final class Scenario
{
    public const DELTA_MIN = -10;
    public const DELTA_MAX = 10;
    public const PARTICIPATION_MAX = 30;
    public const HOME_SHARE = 0.33;
    public const HOME_SAVING = 0.2;

    private GridSimulator $sim;

    public function __construct(private Snapshot $snap)
    {
        $this->sim = $snap->simulator();
    }

    public function run(array $counties, string $scopeName, ?string $scopeSlug, float $delta, int $participation, int $hour, ?int $now = null): array
    {
        $now ??= time();
        $day = (int) strtotime(date('Y-m-d 00:00:00', $now));
        $cut = self::HOME_SHARE * self::HOME_SAVING * $participation / 100;
        $capacity = 0.0;
        foreach ($counties as $c) {
            $capacity += $this->sim->countyCapacity($c);
        }

        $hours = [];
        foreach (range(0, 23) as $h) {
            $ts = $day + $h * 3600;
            $before = 0.0;
            $raw = 0.0;
            foreach ($counties as $c) {
                $temp = $this->snap->temperatureAt($c, $ts);
                $before += $this->sim->countyLoad($c, $ts, $temp);
                $raw += $this->sim->countyLoad($c, $ts, $temp + $delta);
            }
            $after = $raw * (1 - $cut);
            $hours[] = [
                'h'      => $h,
                'before' => round($before),
                'after'  => round($after),
                'saving' => round($raw - $after),
                'level'  => Levels::electricity($after, $capacity),
            ];
        }

        $ts = $day + $hour * 3600;
        $gasBefore = 0.0;
        $gasAfter = 0.0;
        $tempNow = 0.0;
        foreach ($counties as $c) {
            $temp = $this->snap->temperatureAt($c, $ts);
            $tempNow += $temp;
            $gasBefore += $this->sim->gasPressure($c, $ts, $temp);
            $gasAfter += $this->sim->gasPressure($c, $ts, $temp + $delta);
        }
        $n = max(1, count($counties));
        $gasBefore = round($gasBefore / $n, 1);
        $gasAfter = round($gasAfter / $n, 1);

        $at = $hours[$hour];
        $before = $this->side((float) $at['before'], $capacity, $gasBefore);
        $after = $this->side((float) $at['after'], $capacity, $gasAfter);
        $level = Levels::worst($after['elec_level'], $after['gas_level']);

        return [
            'ok'            => true,
            'scope'         => ['name' => $scopeName, 'slug' => $scopeSlug],
            'hour'          => $hour,
            'delta'         => $delta,
            'participation' => $participation,
            'temp'          => round($tempNow / $n, 1),
            'capacity'      => round($capacity),
            'before'        => $before,
            'after'         => $after,
            'saving'        => (int) $at['saving'],
            'level'         => $level,
            'levelLabel'    => level_label($level),
            'sentence'      => $this->sentence($participation, (int) $at['saving'], $hour),
            'hours'         => $hours,
            'draft'         => $this->draft($scopeName, $level, $after, $delta, $participation, (int) $at['saving'], $hour),
        ];
    }

    private function side(float $load, float $capacity, float $gas): array
    {
        $elec = Levels::electricity($load, $capacity);
        $gasLevel = Levels::gas($gas);
        $level = Levels::worst($elec, $gasLevel);
        return [
            'load'       => round($load),
            'ratio'      => $capacity > 0 ? round($load / $capacity * 100, 1) : 0,
            'gas'        => $gas,
            'elec_level' => $elec,
            'gas_level'  => $gasLevel,
            'level'      => $level,
            'levelLabel' => level_label($level),
        ];
    }

    private function sentence(int $participation, int $saving, int $hour): string
    {
        if ($participation === 0 || $saving <= 0) {
            return 'بدون مشارکت مردم، بار شبکه همان است که شبیه‌ساز پیش‌بینی می‌کند.';
        }
        return 'اگر ' . fa_digits((string) $participation) . '٪ مردم در ساعت ' . fa_hour($hour)
            . ' صرفه‌جویی کنند، حدود ' . fa_number($saving) . ' مگاوات از بار شبکه کم می‌شود.';
    }

    private function draft(string $name, string $level, array $after, float $delta, int $participation, int $saving, int $hour): array
    {
        $titles = [
            'green'  => 'شبکهٔ برق ' . $name . ' پایداره',
            'yellow' => 'احتیاط در مصرف برق ' . $name,
            'orange' => 'هشدار پیک مصرف برق در ' . $name,
            'red'    => 'وضعیت بحرانی شبکهٔ برق ' . $name,
        ];
        $parts = ['پیش‌بینی ما برای ساعت ' . fa_hour($hour) . ' در ' . $name . ': بار شبکهٔ برق حدود '
            . fa_number((float) $after['load']) . ' مگاوات، یعنی ' . fa_number((float) $after['ratio'], 1) . '٪ ظرفیته.'];
        if ($delta != 0.0) {
            $parts[] = 'دما حدود ' . fa_number(abs($delta), abs($delta - round($delta)) > 0 ? 1 : 0) . ' درجه '
                . ($delta > 0 ? 'گرم‌تر' : 'سردتر') . ' از معموله.';
        }
        if ($participation > 0 && $saving > 0) {
            $parts[] = 'اگه ' . fa_digits((string) $participation) . '٪ از ما مصرف رو کم کنیم، حدود '
                . fa_number($saving) . ' مگاوات از بار شبکه کم می‌شه.';
        }
        $parts[] = act_line($level) . '.';
        return [
            'title' => $titles[$level] ?? $titles['yellow'],
            'body'  => implode(' ', $parts),
            'level' => $level,
        ];
    }
}
