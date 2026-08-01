<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateSmsTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Support\BaseAction;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T8:
 *   UpdateSmsTemplateAction — previously missing.
 */
final class UpdateSmsTemplateAction extends BaseAction
{
    public function execute(SmsTemplate $template, UpdateSmsTemplateInput $input): SmsTemplate
    {
        return $this->transaction(function () use ($template, $input) {
            $data = array_filter([
                'name' => $input->name,
                'trigger' => $input->trigger,
                'content' => $input->content,
                'language' => $input->language,
                'status' => $input->status,
                'variables' => $input->variables,
                'conditions' => $input->conditions,
                'is_default' => $input->is_default,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $template->update($data);
            $template->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: SmsTemplate::class,
                entityId: $template->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $template->establishment_id,
            ));

            return $template;
        });
    }
}
