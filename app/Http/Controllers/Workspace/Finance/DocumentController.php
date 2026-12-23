<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Models\Workspace\Finance\FinancialDocument;
use App\Services\Workspace\Finance\Audit;
use App\Services\Workspace\Finance\Registry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function store(Request $request, string $resource, int $id, Registry $registry, Audit $audit): RedirectResponse
    {
        abort_unless(in_array($resource, ['contracts', 'billings', 'payments'], true), 404);
        $record = $registry->get($resource)['model']::findOrFail($id);
        Gate::authorize('update', $record);
        $request->validate(['file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png|extensions:pdf,jpg,jpeg,png']);
        $file = $request->file('file');
        if (str_starts_with($file->getMimeType(), 'image/')) {
            $info = getimagesize($file->getPathname());
            if (! $info || $info[0] * $info[1] > 24000000) {
                throw ValidationException::withMessages(['file' => 'Images must be valid and smaller than 24 megapixels.']);
            }
        }
        $path = $file->store('finance/documents', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['file' => 'The private document could not be stored.']);
        }
        try {
            DB::transaction(function () use ($resource, $id, $file, $path, $audit, $record): void {
                $foreignKey = match ($resource) {
                    'contracts' => 'contract_id', 'billings' => 'billing_id', default => 'payment_id'
                };
                $document = FinancialDocument::create([$foreignKey => $id, 'name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
                $audit->record('document_attached', $record, [], 'Private document '.$document->id);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('finance.'.$resource.'.show', $id)->with('success', 'Private supporting document attached.');
    }

    public function show(FinancialDocument $document): BinaryFileResponse
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return response()->download(Storage::disk('local')->path($document->path), preg_replace('/[^\pL\pN ._-]/u', '_', $document->name), ['Content-Type' => $document->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    }
}
