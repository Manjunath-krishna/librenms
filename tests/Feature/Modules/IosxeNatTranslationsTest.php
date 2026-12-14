<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature\Modules;

use App\Facades\DeviceCache;
use App\Models\Device;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LibreNMS\Data\Source\Snmp\SnmpQueryBuilder;
use LibreNMS\Data\Source\Snmp\SnmpResponse;
use LibreNMS\Interfaces\Data\DataStorageInterface;
use LibreNMS\OS;
use LibreNMS\OS\Iosxe;
use LibreNMS\Tests\DBTestCase;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;

final class IosxeNatTranslationsTest extends DBTestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{?string, ?string, ?int}>
     */
    public static function bindingCounts(): array
    {
        return [
            'both binding types' => ['4', '81059', 81063],
            'no active translations' => ['0', '0', 0],
            'missing address count' => [null, '81059', null],
            'missing address and port count' => ['4', null, null],
        ];
    }

    #[DataProvider('bindingCounts')]
    public function testPollStoresTheTotalOnlyWhenBothCountsAreAvailable(?string $addresses, ?string $addressPorts, ?int $total): void
    {
        $device = Device::factory()->create(['os' => 'iosxe']);
        DeviceCache::setPrimary($device->device_id);
        $deviceArray = $device->toArray();
        $os = OS::make($deviceArray);
        $this->assertInstanceOf(Iosxe::class, $os);

        $bindings = [
            'NAT-MIB::natAddrBindNumberOfEntries.0' => $addresses,
            'NAT-MIB::natAddrPortBindNumberOfEntries.0' => $addressPorts,
        ];
        $query = Mockery::mock(SnmpQueryBuilder::class);
        $query->shouldReceive('enumStrings')->andReturnSelf();
        $query->shouldReceive('walk')->with('AIRESPACE-WIRELESS-MIB::bsnAPName')->andReturn(new SnmpResponse([]));
        $query->shouldReceive('get')->once()->with(array_keys($bindings))
            ->andReturn(new SnmpResponse(array_filter($bindings, is_string(...))));
        $this->app->instance(SnmpQueryBuilder::class, $query);

        $datastore = Mockery::mock(DataStorageInterface::class);
        if ($total === null) {
            $datastore->shouldNotReceive('put');
        } else {
            $datastore->shouldReceive('put')->once()->with(Mockery::any(), 'nat_translations', Mockery::type('array'), ['active' => $total]);
        }

        $os->pollOS($datastore);
        $os->persistGraphs();

        $this->assertSame($total !== null, $device->graphs()->where('graph', 'nat_translations')->exists());
    }
}
