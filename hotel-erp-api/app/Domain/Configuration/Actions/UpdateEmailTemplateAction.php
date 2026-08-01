<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateEmailTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Support\BaseAction;

final class UpdateEmailTemplateAction extends BaseAction
{
    public function execute(EmailTemplate $template, UpdateEmailTemplateInput $input): EmailTemplate
    {
        return $this->transaction(function () use ($template, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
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
                'status' => $input->status,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $template->update($data);
            $template->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: EmailTemplate::class,
                entityId: $template->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $template->establishment_id,
            ));

            return $template;
        });
    }
}
