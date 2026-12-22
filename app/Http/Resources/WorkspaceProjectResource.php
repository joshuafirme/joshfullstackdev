<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkspaceProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'sync_enabled' => $this->sync_enabled, 'redaction_terms' => $this->details['redaction_terms'] ?? [], 'default_branch' => $this->details['default_branch'] ?? null];
    }
}
