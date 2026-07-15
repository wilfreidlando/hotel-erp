<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Support\BaseAction;

final class DeleteDocumentTemplateAction extends BaseAction
{
    public function execute(DocumentTemplate $template): void
    {
        $this->transaction(fn () => $template->delete());
    }
}
