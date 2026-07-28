<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemFileController extends Controller
{
    public function __invoke(Item $item): StreamedResponse
    {
        Gate::authorize('view', $item->purchaseRequest);

        abort_unless($item->file && Storage::disk('local')->exists($item->file), 404);

        $extension = pathinfo($item->file, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $item->file,
            'supporting-file'.($extension ? ".{$extension}" : ''),
        );
    }
}
