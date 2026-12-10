<?php

declare(strict_types=1);

namespace SWMaps\Tests\Unit\Migration;

use PHPUnit\Framework\TestCase;
use SWMaps\Core\Domain\MapStatus;
use SWMaps\Core\Exception\NotFoundException;
use SWMaps\Core\Exception\ValidationException;
use SWMaps\Core\Export\PackageImporter;
use SWMaps\Core\Import\ImportException;
use SWMaps\Core\Import\ImportLimits;
use SWMaps\Core\Migration\MapPressConverter;
use SWMaps\Core\Migration\MigrationService;
use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\WpGoMapsConverter;
use SWMaps\Tests\Support\Fixture;
use SWMaps\Tests\Support\MemoryMigrationLog;
use SWMaps\Tests\Support\StubSourceReader;

final class MigrationServiceTest extends TestCase
{
    private Fixture $f;
    private MemoryMigrationLog $log;

    protected function setUp(): void
    {
        $this->f = new Fixture();
        $this->log = new MemoryMigrationLog();
    }

    /** @param array<int, array<string, mixed>> $maps */
    private function service(array $maps, bool $available = true, ?ImportLimits $limits = null): MigrationService
    {
        $importer = new PackageImporter($this->f->maps, $this->f->layers, $this->f->features, $this->f->categories, $this->f->tx, $this->f->clock, $this->f->events, $limits ?? new ImportLimits());

        return new MigrationService(
            [new StubSourceReader(MigrationSource::MapPress, $maps, $available)],
            [new WpGoMapsConverter(), new MapPressConverter()],
            $importer,
            $this->log,
            $this->f->maps
        );
    }

    /** @return array<string, mixed> */
    private static function mapPress(string $title, int $pois = 2): array
    {
        $list = [];
        for ($i = 0; $i < $pois; ++$i) {
            $list[] = ['title' => 'Ort ' . $i, 'body' => '<p>Text</p>', 'point' => ['lat' => 51 + $i / 10, 'lng' => 13]];
        }

        return ['title' => $title, 'obj' => json_encode(['center' => ['lat' => 51, 'lng' => 13], 'zoom' => 9, 'pois' => $list])];
    }

    public function testOverviewListsEverySourceWithAPreview(): void
    {
        $overview = $this->service([1 => self::mapPress('Eins'), 2 => self::mapPress('Zwei', 1)])->overview();

        self::assertSame(['wp-go-maps', 'mappress'], array_column($overview, 'source'));
        self::assertSame(['WP Go Maps', 'MapPress'], array_column($overview, 'label'));
        self::assertFalse($overview[0]['available'], 'no reader for WP Go Maps');
        self::assertSame([], $overview[0]['maps']);
        self::assertTrue($overview[1]['available']);
        self::assertSame(
            ['id' => 1, 'title' => 'Eins', 'features' => 2, 'skipped' => 0, 'notices' => ['html_removed' => 2], 'migrated_map_id' => null],
            $overview[1]['maps'][0]
        );
        self::assertSame(2, $overview[1]['maps'][1]['id']);
    }

    public function testUnavailableSourcesHaveNoMaps(): void
    {
        $overview = $this->service([1 => self::mapPress('Eins')], false)->overview();

        self::assertFalse($overview[1]['available']);
        self::assertSame([], $overview[1]['maps']);
    }

    public function testMigrateCreatesDraftMapsAndRemembersThem(): void
    {
        $service = $this->service([1 => self::mapPress('Eins'), 2 => self::mapPress('Zwei', 1)]);
        $report = $service->migrate(MigrationSource::MapPress, [2, 1, 2], 5);

        self::assertCount(2, $report['maps']);
        $first = $report['maps'][0];
        self::assertSame(2, $first['source_id']);
        self::assertSame('Zwei', $first['title']);
        self::assertSame(1, $first['features']);
        $map = $this->f->maps->find($first['id']);
        self::assertNotNull($map);
        self::assertSame(MapStatus::Draft, $map->status);
        self::assertSame(5, $map->createdBy);
        self::assertSame([13.0, 51.0], $map->viewport->center->toPosition());
        $layers = $this->f->layers->forMap($first['id']);
        self::assertCount(1, $layers);
        self::assertSame(1, $this->f->features->count($layers[0]->id));
        self::assertSame($first['id'], $this->log->find(MigrationSource::MapPress, 2));
        $second = $report['maps'][1]['id'];
        self::assertSame(
            sprintf('import:migration:%d,%d:%d,%d:3:0:0', $first['id'], $second, $layers[0]->id, $this->f->layers->forMap($second)[0]->id),
            end($this->f->events->log)
        );
        self::assertSame($report['maps'][1]['id'], $this->log->find(MigrationSource::MapPress, 1));

        $overview = $service->overview();
        self::assertSame($report['maps'][1]['id'], $overview[1]['maps'][0]['migrated_map_id']);
    }

    public function testTheImportEventCountsWhatTheConversionLeftOut(): void
    {
        $raw = ['title' => 'Lücken', 'obj' => json_encode(['pois' => [['point' => ['lat' => 51, 'lng' => 13]], ['point' => null]]])];
        $report = $this->service([1 => $raw])->migrate(MigrationSource::MapPress, [1], 1);

        self::assertSame(1, $report['maps'][0]['skipped']);
        self::assertStringEndsWith(':1:0:1', (string) end($this->f->events->log));
    }

    public function testARememberedMapThatWasDeletedCountsAsNotMigrated(): void
    {
        $this->log->record(MigrationSource::MapPress, 1, 999);

        self::assertNull($this->service([1 => self::mapPress('Eins')])->overview()[1]['maps'][0]['migrated_map_id']);
    }

    public function testSelectionMustNotBeEmptyOrTooLarge(): void
    {
        $service = $this->service([1 => self::mapPress('Eins')]);
        foreach ([[], range(1, MigrationService::MAX_MAPS + 1)] as $ids) {
            try {
                $service->migrate(MigrationSource::MapPress, $ids, 1);
                self::fail('Expected a validation error.');
            } catch (ValidationException $e) {
                self::assertArrayHasKey('ids', $e->errors());
            }
        }
    }

    public function testUnknownMapsAndSourcesAreNotFound(): void
    {
        $service = $this->service([1 => self::mapPress('Eins')]);
        foreach ([[MigrationSource::MapPress, 5], [MigrationSource::WpGoMaps, 1]] as [$source, $id]) {
            try {
                $service->migrate($source, [$id], 1);
                self::fail('Expected not found.');
            } catch (NotFoundException) {
                self::assertSame([], $this->f->maps->search('', null, 1, 10)['items']);
            }
        }
    }

    public function testImportLimitsRejectTheWholeSelection(): void
    {
        $service = $this->service([1 => self::mapPress('Eins'), 2 => self::mapPress('Groß', 5)], true, new ImportLimits(maxFeatures: 3));

        $this->expectException(ImportException::class);
        try {
            $service->migrate(MigrationSource::MapPress, [1, 2], 1);
        } finally {
            self::assertSame([], $this->f->maps->search('', null, 1, 10)['items']);
            self::assertNull($this->log->find(MigrationSource::MapPress, 1));
        }
    }
}
