<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Support\BaseAction;

final class DeleteSmsTemplateAction extends BaseAction
{
    public function execute(SmsTemplate $template): void
    {
        $this->transaction(fn () => $template->delete());
    }
}
