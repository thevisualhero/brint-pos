<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSatFiscalDataToCustomers extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('customers', [
            'sat_razon_social' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
                'after'      => 'tax_id',
            ],
            'sat_regimen_fiscal' => [
                'type'       => 'CHAR',
                'constraint' => 3,
                'null'       => true,
                'default'    => null,
                'after'      => 'sat_razon_social',
            ],
            'sat_codigo_postal' => [
                'type'       => 'CHAR',
                'constraint' => 5,
                'null'       => true,
                'default'    => null,
                'after'      => 'sat_regimen_fiscal',
            ],
            'sat_uso_cfdi' => [
                'type'       => 'VARCHAR',
                'constraint' => 4,
                'null'       => true,
                'default'    => null,
                'after'      => 'sat_codigo_postal',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('customers', ['sat_razon_social', 'sat_regimen_fiscal', 'sat_codigo_postal', 'sat_uso_cfdi']);
    }
}
