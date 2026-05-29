<?php

namespace App\Services;

use App\Enums\ContactStatus;
use App\Exceptions\ServiceException;
use App\Models\ContactSubmission;
use Illuminate\Support\Facades\Log;

class ContactService
{
    public function create(array $data): ContactSubmission
    {
        try {
            $data['status'] = ContactStatus::New->value;

            return ContactSubmission::create($data);
        } catch (\Throwable $e) {
            Log::error('ContactService::create failed', [
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);

            throw new ServiceException(__('api.errors.server'));
        }
    }
}
