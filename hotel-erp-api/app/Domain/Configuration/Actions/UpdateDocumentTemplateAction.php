<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateDocumentTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Support\BaseAction;

final class UpdateDocumentTemplateAction extends BaseAction
{
    public function execute(DocumentTemplate $template, UpdateDocumentTemplateInput $input): DocumentTemplate
    {
        return $this->transaction(function () use ($template, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
                'content' => $input->content,
                'format' => $input->format,
                'language' => $input->language,
                'is_default' => $input->is_default,
                'status' => $input->status,
                'variables' => $input->variables,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $template->update($data);
            $template->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: DocumentTemplate::class,
                entityId: $template->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $template->establishment_id,
            ));

            return $template;
        });
    }
}
