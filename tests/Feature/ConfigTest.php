<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_rbac_config_is_loaded(): void
    {
        $this->assertNotEmpty(config('rbac.permissions'), 'config/rbac.php tidak terbaca atau kosong.');
        $this->assertNotEmpty(config('rbac.roles'), 'config/rbac.php tidak memiliki daftar role.');
    }

    public function test_taxiol_config_is_loaded(): void
    {
        $this->assertNotNull(config('taxiol.service_hours'), 'config/taxiol.php tidak terbaca.');
        $this->assertSame('24/7', config('taxiol.service_hours'));
        $this->assertArrayHasKey('contact', config('taxiol'));
    }
}
