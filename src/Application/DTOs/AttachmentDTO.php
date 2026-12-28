<?php

declare(strict_types=1);

namespace Sodeker\Attachments\Application\DTOs;

use DateTimeImmutable;
use Sodeker\Attachments\Domain\Entities\Attachment;

/**
 * Ficha de un adjunto vigente, para el módulo que lo consulta.
 *
 * NO TIENE `toArray()` A PROPÓSITO: `storageLocation` y `storageKey` describen dónde está el archivo y
 * no deben salir en una respuesta HTTP. Quien consulta elige qué publica en su propio DTO.
 */
final readonly class AttachmentDTO
{
    /**
     * @param  string  $name  Nombre original con el que se subió.
     * @param  int  $size  En bytes.
     * @param  string  $storageLocation  Para `AttachmentStoragePort::readStream()` y `url()`, tal cual.
     * @param  string  $storageKey  La clave dentro del destino, para esos mismos métodos. No es un enlace.
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public string $name,
        public string $extension,
        public int $size,
        public string $storageLocation,
        public string $storageKey,
        public DateTimeImmutable $createdAt,
    ) {}

    /** El adjunto debe estar guardado: sin fila no tiene id. */
    public static function fromDomain(Attachment $attachment): self
    {
        return new self(
            id: (int) $attachment->id(),
            uuid: $attachment->uuid(),
            name: $attachment->name(),
            extension: $attachment->extension(),
            size: $attachment->size(),
            storageLocation: $attachment->storageLocation(),
            storageKey: $attachment->url(),
            createdAt: $attachment->createdAt(),
        );
    }
}
