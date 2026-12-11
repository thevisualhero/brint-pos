<?php

namespace Tests\Database\Seeds;

use App\Database\Seeds\BrintSetupSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class BrintSetupSeederTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
    }

    private function activeLocations(): array
    {
        $rows = $this->db->table('stock_locations')
            ->where('deleted', 0)
            ->orderBy('location_id')
            ->get()
            ->getResultArray();

        return array_column($rows, 'location_name', 'location_id');
    }

    public function testRun_AppliesMexicanStoreConfig(): void
    {
        $this->seed(BrintSetupSeeder::class);

        foreach (BrintSetupSeeder::CONFIG as $key => $value) {
            $this->seeInDatabase('app_config', ['key' => $key, 'value' => $value]);
        }
    }

    public function testRun_RenamesPlaceholderLocationAndAddsDeli(): void
    {
        $this->seed(BrintSetupSeeder::class);

        $locations = $this->activeLocations();

        $this->assertSame(['BRINT', 'DELI'], array_values($locations));
        $this->assertSame('BRINT', $locations[1]);
        $this->seeInDatabase('permissions', ['permission_id' => 'sales_BRINT', 'location_id' => 1]);
        $this->seeInDatabase('permissions', ['permission_id' => 'sales_DELI']);
        $this->dontSeeInDatabase('permissions', ['permission_id' => 'sales_stock']);
    }

    public function testRun_AcceptsRepeatedRunsWithoutDuplicatingLocations(): void
    {
        $this->seed(BrintSetupSeeder::class);
        $this->seed(BrintSetupSeeder::class);

        $this->assertSame(['BRINT', 'DELI'], array_values($this->activeLocations()));
        $this->assertSame(1, $this->db->table('permissions')->where('permission_id', 'items_DELI')->countAllResults());
    }
}
