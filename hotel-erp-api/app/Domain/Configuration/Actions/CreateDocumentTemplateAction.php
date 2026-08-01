<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateDocumentTemplateInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Support\BaseAction;

final class CreateDocumentTemplateAction extends BaseAction
{
    public function execute(CreateDocumentTemplateInput $input): DocumentTemplate
    {
        return $this->transaction(function () use ($input) {
            $template = DocumentTemplate::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'type' => $input->type,
                'language' => $input->language,
                'content' => $input->content,
                'format' => $input->format,
                'is_default' => $input->is_default,
                'variables' => $input->variables,
                'settings' => $input->settings,
                'status' => DocumentTemplate::STATUS_ACTIVE,
            ]);

            $this->emit(new ConfigurationChanged(
                entityType: DocumentTemplate::class,
                entityId: $template->id,
                action: 'created',
                actorId: $input->actor_id,
                establishmentId: $input->establishment_id,
            ));

            return $template;
        });
    }
}
