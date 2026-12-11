<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInvoiceRequests extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'invoice_request_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'sale_id'            => ['type' => 'INT', 'constraint' => 10],
            'rfc'                => ['type' => 'VARCHAR', 'constraint' => 13],
            'razon_social'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'regimen_fiscal'     => ['type' => 'CHAR', 'constraint' => 3],
            'codigo_postal'      => ['type' => 'CHAR', 'constraint' => 5],
            'uso_cfdi'           => ['type' => 'VARCHAR', 'constraint' => 4],
            'email'              => ['type' => 'VARCHAR', 'constraint' => 255],
            'status'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'contpaqi_folio'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
            'notes'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'requested_at'       => ['type' => 'DATETIME'],
            'processed_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'processed_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
        ]);
        $this->forge->addPrimaryKey('invoice_request_id');
        $this->forge->addKey(['sale_id', 'status']);
        $this->forge->addKey('status');
        $this->forge->createTable('invoice_requests');

        $this->db->table('modules')->insert([
            'name_lang_key' => 'module_invoice_requests',
            'desc_lang_key' => 'module_invoice_requests_desc',
            'sort'          => 75,
            'module_id'     => 'invoice_requests',
        ]);
        $this->db->table('permissions')->insert(['permission_id' => 'invoice_requests', 'module_id' => 'invoice_requests']);

        // Whoever can sell today can also process invoice requests; access can be narrowed per employee later.
        $sellers = $this->db->table('grants')->select('person_id')->where('permission_id', 'sales')->get()->getResultArray();

        foreach ($sellers as $seller) {
            $this->db->table('grants')->insert([
                'permission_id' => 'invoice_requests',
                'person_id'     => $seller['person_id'],
                'menu_group'    => 'home',
            ]);
        }
    }

    public function down(): void
    {
        $this->db->table('grants')->where('permission_id', 'invoice_requests')->delete();
        $this->db->table('permissions')->where('permission_id', 'invoice_requests')->delete();
        $this->db->table('modules')->where('module_id', 'invoice_requests')->delete();
        $this->forge->dropTable('invoice_requests', true);
    }
}
