<?php
declare(strict_types=1);

namespace App\Services;

final class SimulatedSource implements DataSource
{
    private GridSimulator $sim;

    public function __construct(?GridSimulator $sim = null)
    {
        $this->sim = $sim ?? new GridSimulator();
    }

    public function name(): string
    {
        return 'simulated';
    }

    public function gridReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $out = [];
        foreach ($this->hours($from, $to) as $ts) {
            $temp = $this->sim->demoTemperature($county, $ts);
            $out[] = [
                'ts'          => date('Y-m-d H:00:00', $ts),
                'load_mw'     => $this->sim->countyLoad($county, $ts, $temp),
                'capacity_mw' => $this->sim->countyCapacity($county),
            ];
        }
        return $out;
    }

    public function gasReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $out = [];
        foreach ($this->hours($from, $to) as $ts) {
            $out[] = [
                'ts'             => date('Y-m-d H:00:00', $ts),
                'pressure_index' => $this->sim->gasPressure($county, $ts, $this->sim->demoTemperature($county, $ts)),
            ];
        }
        return $out;
    }

    private function hours(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $list = [];
        for ($t = $from->getTimestamp() - $from->getTimestamp() % 3600; $t <= $to->getTimestamp(); $t += 3600) {
            $list[] = $t;
        }
        return $list;
    }
}
