<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateSmsTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Support\BaseAction;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T8:
 *   CreateSmsTemplateAction — previously missing, so the SMS template
 *   module could only be created via the seeder, never via the API.
 *   Now aligned with the Create*Template pattern used for documents
 *   and emails.
 */
final class CreateSmsTemplateAction extends BaseAction
{
    public function execute(CreateSmsTemplateInput $input): SmsTemplate
    {
        return $this->transaction(function () use ($input) {
            $template = SmsTemplate::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'trigger' => $input->trigger,
                'content' => $input->content,
                'language' => $input->language,
                'variables' => $input->variables,
                'conditions' => $input->conditions,
                'is_default' => $input->is_default,
                'settings' => $input->settings,
                'status' => SmsTemplate::STATUS_ACTIVE,
            ]);

            $this->emit(new ConfigurationChanged(
                entityType: SmsTemplate::class,
                entityId: $template->id,
                action: 'created',
                actorId: $input->actor_id,
                establishmentId: $input->establishment_id,
            ));

            return $template;
        });
    }
}
