<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Loads rate tables, country zones and ZIP centroids from CSV files (header row required). */
class RateImporter
{
    public const TABLES = [
        'ground' => 'Ground', 'nda_early' => 'Next Day Air Early', 'nda' => 'Next Day Air', 'nda_saver' => 'Next Day Air Saver',
        '2da_am' => '2nd Day Air A.M.', '2da' => '2nd Day Air', '3ds' => '3 Day Select',
        'ww_express' => 'Worldwide Express', 'ww_saver' => 'Worldwide Saver', 'ww_expedited' => 'Worldwide Expedited',
        'ww_freight' => 'Worldwide Express Freight (pallets)', 'ww_freight_midday' => 'Worldwide Express Freight Midday (pallets)',
    ];
    public const GROUPS = ['express_plus', 'express', 'freight_midday', 'freight', 'saver', 'expedited_west', 'expedited_east'];
    private const KINDS = ['w', 'p', 'm', 'f1', 'f2'];

    /** @return array<int,array<string,string>> */
    private static function read(string $path, array $columns): array
    {
        if (! is_readable($path)) {
            throw new InvalidArgumentException('Cannot read the file.');
        }
        $h = fopen($path, 'r');
        $header = array_map(fn ($c) => strtolower(trim((string) $c)), (array) fgetcsv($h));
        if ($header !== $columns) {
            fclose($h);
            throw new InvalidArgumentException('The first row must be: '.implode(',', $columns));
        }
        $rows = [];
        while (($r = fgetcsv($h)) !== false) {
            if ($r === [null] || count($r) !== count($columns)) {
                continue;
            }
            $rows[] = array_combine($columns, array_map('trim', $r));
        }
        fclose($h);

        return $rows;
    }

    public static function rates(string $path): int
    {
        $rows = self::read($path, ['table_key', 'zone', 'kind', 'weight', 'price']);
        $insert = [];
        foreach ($rows as $i => $r) {
            if (! isset(self::TABLES[$r['table_key']]) || ! in_array($r['kind'], self::KINDS, true) || ! preg_match('/^\d{1,3}$/', $r['zone'])
                || ! ctype_digit($r['weight']) || ! is_numeric($r['price']) || (float) $r['price'] < 0) {
                throw new InvalidArgumentException('Row '.($i + 2).' is not valid.');
            }
            $insert[] = ['table_key' => $r['table_key'], 'zone' => $r['zone'], 'kind' => $r['kind'], 'weight' => (int) $r['weight'], 'price' => (float) $r['price']];
        }
        if ($insert === []) {
            throw new InvalidArgumentException('The file has no rates.');
        }
        DB::transaction(function () use ($insert) {
            DB::table('rate_rows')->delete();
            foreach (array_chunk($insert, 500) as $chunk) {
                DB::table('rate_rows')->insert($chunk);
            }
        });

        return count($insert);
    }

    public static function zones(string $path): int
    {
        $rows = self::read($path, ['country', 'service_group', 'zone']);
        $insert = [];
        foreach ($rows as $i => $r) {
            if (! preg_match('/^[A-Z]{2}$/', $r['country']) || ! in_array($r['service_group'], self::GROUPS, true) || ! preg_match('/^\d{2,3}$/', $r['zone'])) {
                throw new InvalidArgumentException('Row '.($i + 2).' is not valid.');
            }
            $insert[] = ['country' => $r['country'], 'service_group' => $r['service_group'], 'zone' => $r['zone']];
        }
        if ($insert === []) {
            throw new InvalidArgumentException('The file has no zones.');
        }
        DB::transaction(function () use ($insert) {
            DB::table('country_zones')->delete();
            foreach (array_chunk($insert, 500) as $chunk) {
                DB::table('country_zones')->insert($chunk);
            }
        });

        return count($insert);
    }

    public static function zip3(string $path): int
    {
        $rows = self::read($path, ['zip3', 'lat', 'lon', 'state']);
        $insert = [];
        foreach ($rows as $r) {
            if (preg_match('/^\d{3}$/', $r['zip3']) && is_numeric($r['lat']) && is_numeric($r['lon'])) {
                $insert[$r['zip3']] = ['zip3' => $r['zip3'], 'lat' => (float) $r['lat'], 'lon' => (float) $r['lon'], 'state' => strtoupper(substr($r['state'], 0, 2))];
            }
        }
        DB::transaction(function () use ($insert) {
            DB::table('zip3')->delete();
            foreach (array_chunk(array_values($insert), 500) as $chunk) {
                DB::table('zip3')->insert($chunk);
            }
        });

        return count($insert);
    }
}
