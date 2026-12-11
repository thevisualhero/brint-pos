<?php

namespace App\Database\Seeds;

use App\Models\Appconfig;
use App\Models\Stock_location;
use CodeIgniter\Database\Seeder;

/**
 * Applies BRINT's store defaults on a fresh or existing install. Kept as a seeder rather than a
 * migration so the upstream test suite, which migrates the App namespace, keeps OSPOS defaults.
 *
 * Run with: php spark db:seed BrintSetupSeeder
 */
class BrintSetupSeeder extends Seeder
{
    public const CONFIG = [
        'language_code'      => 'es-MX',
        'language'           => 'spanish',
        'number_locale'      => 'es_MX',
        'currency_code'      => 'MXN',
        'currency_symbol'    => '$',
        'timezone'           => 'America/Cancun',
        'dateformat'         => 'd/m/Y',
        'tax_included'       => '1',
        'default_tax_1_name' => 'IVA',
        'default_tax_1_rate' => '16',
        'require_sat_keys'   => '1',
    ];
    public const LOCATIONS = ['BRINT', 'DELI'];

    public function run(): void
    {
        model(Appconfig::class)->batch_save(self::CONFIG);

        $this->seedLocations();
    }

    private function seedLocations(): void
    {
        $stockLocation = model(Stock_location::class);
        // Not getUndeletedAll(): it filters by the logged-in employee, and seeders run without a session.
        $rows     = $this->db->table('stock_locations')->where('deleted', 0)->get()->getResultArray();
        $existing = array_column($rows, 'location_name', 'location_id');
        $missing  = array_values(array_diff(self::LOCATIONS, $existing));

        // A fresh OSPOS install ships a single placeholder location; reuse it for the first BRINT
        // location so existing item quantities stay attached instead of being orphaned.
        $placeholderIds = array_keys(array_diff($existing, self::LOCATIONS));
        if ($missing !== [] && count($existing) === 1 && count($placeholderIds) === 1) {
            $locationData = ['location_name' => array_shift($missing)];
            $stockLocation->saveValue($locationData, (int) $placeholderIds[0]);
        }

        foreach ($missing as $locationName) {
            $locationData = ['location_name' => $locationName];
            $stockLocation->saveValue($locationData, NEW_ENTRY);
        }
    }
}
