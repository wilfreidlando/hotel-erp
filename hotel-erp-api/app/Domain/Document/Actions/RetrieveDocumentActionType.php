<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

enum RetrieveDocumentActionType: string
{
    case VIEW = 'view';
    case DOWNLOAD = 'download';
}
