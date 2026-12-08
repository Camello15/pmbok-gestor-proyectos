<?php

namespace App\Http\Requests\Planificacion;

use App\Models\CommunicationItem;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommunicationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('manage', $project) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stakeholder_id' => ['required', 'string', 'size:24'],
            'information' => ['required', 'string', 'max:500'],
            'frequency' => ['required', 'string', Rule::in(array_keys(CommunicationItem::FREQUENCIES))],
            'channel' => ['required', 'string', 'max:120'],
            'responsible' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'stakeholder_id' => 'interesado',
            'information' => 'información',
            'frequency' => 'frecuencia',
            'channel' => 'canal',
            'responsible' => 'responsable',
        ];
    }
}
