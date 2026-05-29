<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Contact\StoreContactRequest;
use App\Http\Resources\Api\ContactSubmissionResource;
use App\Services\ContactService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ContactService $contactService) {}

    public function store(StoreContactRequest $request): JsonResponse
    {
        $submission = $this->contactService->create($request->validated());

        return $this->success(
            new ContactSubmissionResource($submission),
            __('api.contact.submitted'),
            201
        );
    }
}
