<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreNewsletterSubscriberRequest;
use App\Http\Resources\Api\V1\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    /**
     * Sign up for the newsletter (public)
     *
     * Needs a valid captcha (`captcha_id`, `captcha_answer`); `website` is a honeypot and must stay empty. Throttled per IP.
     * An address that is already subscribed gets the same answer, so the list cannot be probed.
     */
    public function store(StoreNewsletterSubscriberRequest $request): JsonResponse
    {
        NewsletterSubscriber::query()->firstOrCreate(
            ['email' => mb_strtolower($request->validated('email'))],
            ['locale' => $request->validated('locale')],
        );

        return response()->json(['data' => ['received' => true]], 201);
    }

    /**
     * List newsletter subscribers
     *
     * Newest first, 20 per page. `?q=` matches part of the address.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', NewsletterSubscriber::class);

        $q = trim((string) $request->query('q'));

        return NewsletterSubscriberResource::collection(
            NewsletterSubscriber::query()
                ->when($q !== '', fn ($query) => $query->where('email', 'like', '%'.addcslashes($q, '\\%_').'%'))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
        );
    }

    /**
     * Export newsletter subscribers as CSV
     *
     * Columns: email, locale, subscribed_at. Cells that could run as a spreadsheet formula are prefixed with an apostrophe.
     */
    public function export(): StreamedResponse
    {
        Gate::authorize('export', NewsletterSubscriber::class);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'locale', 'subscribed_at'], ',', '"', '');

            NewsletterSubscriber::query()->orderBy('id')->lazyById(500)->each(function (NewsletterSubscriber $s) use ($out): void {
                fputcsv($out, array_map($this->safeCell(...), [$s->email, (string) $s->locale, $s->created_at?->toIso8601String() ?? '']), ',', '"', '');
            });

            fclose($out);
        }, 'newsletter-subscribers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Delete a newsletter subscriber */
    public function destroy(NewsletterSubscriber $newsletterSubscriber): Response
    {
        Gate::authorize('delete', $newsletterSubscriber);

        $newsletterSubscriber->delete();

        return response()->noContent();
    }

    private function safeCell(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }
}
