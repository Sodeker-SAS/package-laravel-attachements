<?php

declare(strict_types=1);

namespace Sodeker\Attachments\Application\Services;

use Sodeker\Attachments\Application\DTOs\AttachmentDTO;
use Sodeker\Attachments\Contracts\ListAttachmentsContract;
use Sodeker\Attachments\Domain\Repositories\AttachmentRepositoryInterface;

/** Caso de uso: leer juntas las fichas de los adjuntos de una lista. */
final class ListAttachmentsService implements ListAttachmentsContract
{
    public function __construct(
        private readonly AttachmentRepositoryInterface $attachments,
    ) {}

    public function execute(array $attachmentIds): array
    {
        if ($attachmentIds === []) {
            return [];
        }

        $found = [];
        foreach ($this->attachments->findByIds(array_values(array_unique($attachmentIds))) as $attachment) {
            $found[(int) $attachment->id()] = AttachmentDTO::fromDomain($attachment);
        }

        return $found;
    }
}
