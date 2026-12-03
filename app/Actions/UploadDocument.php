<?php

namespace App\Actions;

use App\Models\ClientOnboarding;
use App\Models\Document;
use App\Models\User;
use App\Support\AutoAdvanceEvaluator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UploadDocument
{
    public const DISK = 'local';

    public function __construct(private AutoAdvanceEvaluator $evaluator) {}

    public function handle(ClientOnboarding $onboarding, UploadedFile $file, ?string $name, User $uploadedBy): Document
    {
        return DB::transaction(function () use ($onboarding, $file, $name, $uploadedBy) {
            $path = $file->store('onboarding-documents/'.$onboarding->id, self::DISK);

            $document = $onboarding->documents()->create([
                'name' => $name ?: $file->getClientOriginalName(),
                'path' => $path,
                'size_bytes' => $file->getSize(),
                'uploaded_by' => $uploadedBy->id,
            ]);

            $this->evaluator->evaluate($onboarding, $uploadedBy);

            return $document;
        });
    }

    public function download(Document $document): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return Storage::disk(self::DISK)->download($document->path, $document->name);
    }
}
