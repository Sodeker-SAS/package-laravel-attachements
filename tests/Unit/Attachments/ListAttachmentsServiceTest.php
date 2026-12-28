<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Sodeker\Attachments\Contracts\AttachmentRegistryPort;
use Sodeker\Attachments\Contracts\ListAttachmentsContract;
use Sodeker\Attachments\Domain\Entities\Attachment;
use Sodeker\Attachments\Domain\ValueObjects\AttachmentLocation;
use Sodeker\Attachments\Domain\ValueObjects\StoredAttachment;
use Sodeker\Attachments\Tests\TestCase;

uses(TestCase::class);

/*
| Consulta de varios adjuntos por el id de la pivote, contra una tabla real creada con el esquema de
| referencia del paquete y con el nombre de tabla de una aplicación.
*/

beforeEach(function (): void {
    config([
        'database.connections.tenant' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'attachments.connection' => 'tenant',
        'attachments.table' => 'fin_attachments',
    ]);
    DB::purge('tenant');
    (require __DIR__.'/../../../database/schema/attachments-table.php.stub')->up();
});

function registeredAttachment(string $name): Attachment
{
    return app(AttachmentRegistryPort::class)->register(new StoredAttachment(
        key: 'fin/tenant/studies/'.$name,
        originalName: $name,
        extension: 'pdf',
        sizeBytes: 2048,
        location: AttachmentLocation::localDisk('public'),
    ), 'ACTOR');
}

it('devuelve en una sola consulta la ficha de cada id, por id de adjunto', function (): void {
    $rut = registeredAttachment('rut.pdf');
    $deeds = registeredAttachment('escritura.pdf');
    registeredAttachment('ajeno.pdf');
    DB::connection('tenant')->enableQueryLog();

    $found = app(ListAttachmentsContract::class)->execute([$deeds->id(), $rut->id(), $rut->id()]);

    expect(DB::connection('tenant')->getQueryLog())->toHaveCount(1)
        ->and($found)->toHaveCount(2)
        ->and($found[$rut->id()]->name)->toBe('rut.pdf')
        ->and($found[$deeds->id()]->uuid)->toBe($deeds->uuid())
        ->and([$found[$rut->id()]->extension, $found[$rut->id()]->size])->toBe(['pdf', 2048])
        ->and([$found[$rut->id()]->storageLocation, $found[$rut->id()]->storageKey])->toBe([$rut->storageLocation(), $rut->url()]);
});

it('omite los que no existen y los dados de baja', function (): void {
    $kept = registeredAttachment('vigente.pdf');
    $removed = registeredAttachment('retirado.pdf');
    app(AttachmentRegistryPort::class)->forget($removed->uuid());

    expect(array_keys(app(ListAttachmentsContract::class)->execute([$kept->id(), $removed->id(), 999])))->toBe([$kept->id()]);
});

it('no consulta la base con la lista vacía', function (): void {
    DB::connection('tenant')->enableQueryLog();

    expect(app(ListAttachmentsContract::class)->execute([]))->toBe([])
        ->and(DB::connection('tenant')->getQueryLog())->toBe([]);
});
