<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateEmailTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Support\BaseAction;

final class CreateEmailTemplateAction extends BaseAction
{
    public function execute(CreateEmailTemplateInput $input): EmailTemplate
    {
        return $this->transaction(function () use ($input) {
            $template = EmailTemplate::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'trigger' => $input->trigger,
                'subject' => $input->subject,
                'body_text' => $input->body_text,
                'body_html' => $input->body_html,
                'language' => $input->language,
                'from_name' => $input->from_name,
                'from_address' => $input->from_address,
                'reply_to' => $input->reply_to,
                'variables' => $input->variables,
                'conditions' => $input->conditions,
                'is_default' => $input->is_default,
                'settings' => $input->settings,
                'status' => EmailTemplate::STATUS_ACTIVE,
            ]);

            $this->emit(new ConfigurationChanged(
                entityType: EmailTemplate::class,
                entityId: $template->id,
                action: 'created',
                actorId: $input->actor_id,
                establishmentId: $input->establishment_id,
            ));

            return $template;
        });
    }
}
