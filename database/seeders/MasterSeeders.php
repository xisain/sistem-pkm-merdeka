<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MasterSeeders extends Seeder
{
    /**
     * Run all master data seeders in dependency order.
     */
    public function run(): void
    {
        $this->call([
            JabatanSeeders::class,
            UnitSeeders::class,
            LokasiSeeders::class,
            PegawaiSeeders::class,
        ]);
    }
}
