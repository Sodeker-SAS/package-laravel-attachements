# Contratos (`Sodeker\Attachments\Contracts`)

Lo único del paquete que inyecta un módulo consumidor. Los enlaza `AttachmentsServiceProvider` y se
resuelven por el constructor. Los flujos completos y las piezas que puedes importar están en
[`AGENTS.md`](../../AGENTS.md).

| Contrato | Para qué |
|---|---|
| `AttachmentStoragePort` | El archivo: escribirlo, leerlo, borrarlo y generar su URL. |
| `AttachmentRegistryPort` | La ficha de un adjunto: registrarla, buscarla por uuid y darla de baja. |
| `ListAttachmentsContract` | Las fichas de varios adjuntos, por el `attachment_id` de tu pivote. |
| `ArchiveStoragePort` | Archivos que genera la propia aplicación (copias de seguridad). No es para adjuntos. |

Ninguno comprueba permisos: el paquete no sabe de quién es un adjunto. Lo decide el consumidor con su
pivote, antes de leer o borrar.

## `AttachmentStoragePort`

| Método | Retorno | Excepciones |
|---|---|---|
| `store(AttachmentBinary $binary, AttachmentOwner $owner)` | `StoredAttachment` | `UnsupportedAttachmentTypeException`, `AttachmentTooLargeException`, `AttachmentStorageFailedException` |
| `readStream(string $storageLocation, string $key)` | `resource`, o `null` si el archivo ya no está. Lo cierra quien llama. | — |
| `delete(string $storageLocation, string $key)` | `bool`: `false` si no existía | — |
| `url(string $storageLocation, string $key, int $expiresInMinutes = 5)` | `?string`. Nunca se guarda. | — |

Se llama **fuera** de la transacción.

## `AttachmentRegistryPort`

| Método | Retorno |
|---|---|
| `register(StoredAttachment $stored, string $actorUuid)` | `Attachment` ya guardado, con su id |
| `find(string $uuid)` | `?Attachment`: `null` si no existe o se dio de baja |
| `forget(string $uuid)` | `bool`. Baja lógica: no borra el archivo |

`register()` se llama **dentro** de la transacción, junto con la pivote.

## `ListAttachmentsContract`

| Método | Retorno |
|---|---|
| `execute(array $attachmentIds)` | `array<int, AttachmentDTO>`, por id de adjunto |

- Recibe `list<int>`: los `attachment_id` de la pivote. Pueden venir repetidos.
- Hace **una sola consulta** para toda la lista; con la lista vacía, ninguna.
- Los que no existen o se dieron de baja **no vienen**: comprueba que la clave exista.
- El orden no está garantizado: recorre tu pivote y toma cada ficha por su id.
- No lanza excepciones propias.

`AttachmentDTO`: `id`, `uuid`, `name`, `extension`, `size` (bytes), `storageLocation`, `storageKey` y
`createdAt`. No tiene `toArray()` porque la ubicación y la clave no deben salir en una respuesta HTTP.

### ¿`find()` o `ListAttachmentsContract`?

| Tienes | Usa |
|---|---|
| El uuid de un adjunto que alguien pidió abrir o borrar | `AttachmentRegistryPort::find()` |
| Los `attachment_id` de tu pivote, sea uno o sean cien | `ListAttachmentsContract::execute()` |

### Ejemplo

El repositorio del módulo lee solo su pivote; el caso de uso le pide las fichas al paquete.

```php
use Sodeker\Attachments\Contracts\ListAttachmentsContract;

public function __construct(
    private readonly StudyAttachmentRepositoryInterface $links,
    private readonly ListAttachmentsContract $attachments,
) {}

/** @return list<StudyDocumentDTO> */
public function handle(int $studyId): array
{
    $links = $this->links->listByStudyId($studyId);
    $files = $this->attachments->execute(array_map(static fn (StudyAttachment $link): int => $link->attachmentId(), $links));

    $documents = [];
    foreach ($links as $link) {
        $file = $files[$link->attachmentId()] ?? null;
        if ($file !== null) {
            $documents[] = new StudyDocumentDTO(uuid: $file->uuid, name: $file->name, isPrivate: $link->isPrivate());
        }
    }

    return $documents;
}
```

## `ArchiveStoragePort`

| Método | Retorno | Excepciones |
|---|---|---|
| `store(string $localPath, string $key)` | `ArchivedFile` | `ArchiveRejectedException`, `ArchiveDestinationException`, `ArchiveStorageFailedException` |

Cuándo reintentar cada fallo: [`AGENTS.md`, sección 11](../../AGENTS.md#11-archivo-de-sistema-otro-contrato-otras-reglas).
