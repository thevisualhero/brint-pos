<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSatKeysToItems extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('items', [
            'sat_clave_prod_serv' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
                'default'    => null,
                'after'      => 'hsn_code',
            ],
            'sat_clave_unidad' => [
                'type'       => 'VARCHAR',
                'constraint' => 3,
                'null'       => true,
                'default'    => null,
                'after'      => 'sat_clave_prod_serv',
            ],
            'sat_objeto_imp' => [
                'type'       => 'CHAR',
                'constraint' => 2,
                'null'       => true,
                'default'    => null,
                'after'      => 'sat_clave_unidad',
            ],
        ]);

        // Enforcement stays off until a store opts in (BrintSetupSeeder enables it), so existing
        // catalogs without SAT keys keep working after upgrading.
        $this->db->table('app_config')->ignore()->insert(['key' => 'require_sat_keys', 'value' => '0']);
    }

    public function down(): void
    {
        $this->forge->dropColumn('items', ['sat_clave_prod_serv', 'sat_clave_unidad', 'sat_objeto_imp']);
        $this->db->table('app_config')->where('key', 'require_sat_keys')->delete();
    }
}
