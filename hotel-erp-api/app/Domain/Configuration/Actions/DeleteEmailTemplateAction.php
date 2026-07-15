<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Support\BaseAction;

final class DeleteEmailTemplateAction extends BaseAction
{
    public function execute(EmailTemplate $template): void
    {
        $this->transaction(fn () => $template->delete());
    }
}
