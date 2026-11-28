<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    // Memastikan aplikasi bisa terhubung ke database MariaDB.
    public function test_database_connection_works(): void
    {
        $result = DB::selectOne('select 1 as ok');

        $this->assertEquals(1, $result->ok);
    }

    // Memastikan migrasi berjalan dan membuat tabel users.
    public function test_migrations_create_users_table(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }
}
