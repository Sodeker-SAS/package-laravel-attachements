<?php

declare(strict_types=1);

namespace Sodeker\Attachments\Contracts;

use Sodeker\Attachments\Application\DTOs\AttachmentDTO;

/**
 * Consultar en una sola llamada las fichas de varios adjuntos, por el id que guarda la pivote.
 *
 * POR QUÉ EXISTE: la pivote del consumidor guarda `attachment_id`, y {@see AttachmentRegistryPort::find()}
 * busca de a uno y por uuid. Para pintar una lista no quedaba otra salida que un `join` contra la tabla
 * de adjuntos, que es justo lo que estos contratos evitan.
 *
 * POR QUÉ ES UN CONTRATO APARTE y no un método más de {@see AttachmentRegistryPort}: agregarlo allí
 * rompería a quien ya implementa ese puerto, por ejemplo en sus pruebas.
 */
interface ListAttachmentsContract
{
    /**
     * Hace una sola consulta, sin importar cuántos ids reciba; con la lista vacía, ninguna.
     *
     * NO COMPRUEBA PERMISOS: pide solo los ids que salieron de tu pivote, ya filtrada por tu entidad.
     *
     * @param  list<int>  $attachmentIds  Los `attachment_id` de la pivote. Pueden venir repetidos.
     * @return array<int, AttachmentDTO> Por id de adjunto. Los que no existen o se dieron de baja no
     *                                   vienen, y el orden no está garantizado: recorre tu pivote.
     */
    public function execute(array $attachmentIds): array;
}
