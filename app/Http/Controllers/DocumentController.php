<?php

namespace App\Http\Controllers;

use App\Actions\UploadDocument;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\ClientOnboarding;
use App\Models\Document;

class DocumentController extends Controller
{
    public function store(StoreDocumentRequest $request, ClientOnboarding $onboarding, UploadDocument $uploadDocument)
    {
        $uploadDocument->handle(
            $onboarding,
            $request->file('file'),
            $request->validated()['name'] ?? null,
            $request->user()
        );

        return back()->with('status', 'Document uploaded.');
    }

    public function show(Document $document, UploadDocument $uploadDocument)
    {
        $this->authorize('view', $document->onboarding);

        return $uploadDocument->download($document);
    }
}
