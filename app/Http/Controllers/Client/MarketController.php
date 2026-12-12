<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\MarketQuoteService;
use App\Exceptions\MarketDataUnavailableException;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use RuntimeException;

class MarketController extends Controller
{
    public function index(Request $request, MarketQuoteService $markets)
    {
        $favorites = DB::table('market_favorites')->where('user_id', $request->user()->id)->pluck('symbol')->all();

        return view('client.markets', [
            'quotes' => $markets->freshQuotes(),
            'favorites' => $favorites,
        ]);
    }

    public function data(Request $request, MarketQuoteService $markets)
    {
        $favorites = DB::table('market_favorites')->where('user_id', $request->user()->id)->pluck('symbol')->all();
        $search = strtoupper(trim((string) $request->query('search', '')));
        $onlyFavorites = $request->boolean('favorites');
        $sort = $request->query('sort', 'symbol');

        $quotes = $markets->freshQuotes()->filter(fn ($quote) => ($search === '' || str_contains(strtoupper($quote->symbol), $search))
            && (!$onlyFavorites || in_array($quote->symbol, $favorites, true)));

        $quotes = $sort === 'price_asc'
            ? $quotes->sortBy(fn ($quote) => (float) $quote->price)
            : ($sort === 'price_desc' ? $quotes->sortByDesc(fn ($quote) => (float) $quote->price) : $quotes->sortBy('symbol'));

        return response()->json([
            'quotes' => $quotes->values()->map(fn ($quote) => [
                'symbol' => $quote->symbol,
                'price' => $quote->price,
                'provider' => $quote->provider,
                'captured_at' => $quote->captured_at,
                'favorite' => in_array($quote->symbol, $favorites, true),
            ]),
            'stale_after_seconds' => config('shell.market.max_age_seconds'),
        ]);
    }

    /**
     * Fast, non-blocking fallback for the active position modal.
     * Return the latest server-stored quote immediately; never wait for an
     * external provider request here. Settlement independently obtains and
     * validates its own expiry quote.
     */
    public function price(Request $request, MarketQuoteService $markets)
    {
        $values = $request->validate([
            'symbol' => ['required', 'string', 'max:24'],
        ]);
        $symbol = strtoupper(trim($values['symbol']));

        if (!in_array($symbol, config('shell.market.symbols', []), true)) {
            return response()->json(['message' => 'Unsupported market symbol.'], 422);
        }

        $quote = DB::table('market_quotes')->where('symbol', $symbol)->first();
        $now = now('UTC');
        $isFresh = $quote && Carbon::parse((string) $quote->captured_at, 'UTC')
            ->betweenIncluded($now->copy()->subSeconds(2), $now);

        if (!$isFresh) {
            try {
                Cache::lock('market-price-refresh:' . $symbol, 10)->get(function () use ($markets, $symbol) {
                    // The short-lived rate key prevents rapid sequential refreshes;
                    // the longer lock prevents overlapping slow provider requests.
                    if (Cache::add('market-price-refresh-rate:' . $symbol, true, 1)) {
                        $markets->refreshSymbolQuote($symbol);
                    }
                });
            } catch (\Throwable $exception) {
                report($exception);
            }

            // A concurrent request may have refreshed the quote while this
            // request failed to acquire the one-second lock.
            $quote = DB::table('market_quotes')->where('symbol', $symbol)->first();
        }

        if (!$quote || Carbon::parse((string) $quote->captured_at, 'UTC')->lessThan(now('UTC')->subSeconds(2))
            || Carbon::parse((string) $quote->captured_at, 'UTC')->greaterThan(now('UTC'))) {
            return response()->json(['message' => 'A fresh server market price is temporarily unavailable.'], 503);
        }

        return response()->json([
            'symbol' => $quote->symbol,
            'price' => (string) $quote->price,
            'captured_at' => Carbon::parse((string) $quote->captured_at, 'UTC')->toIso8601String(),
        ]);
    }

    public function candles(Request $request, MarketQuoteService $markets)
    {
        $values = $request->validate([
            'symbol' => ['required', 'string', 'max:24'],
            'interval' => ['nullable', 'in:1m,5m,15m,1h,4h,1d'],
            'limit' => ['nullable', 'integer', 'min:20', 'max:200'],
        ]);

        try {
            return response()->json([
                'symbol' => strtoupper($values['symbol']),
                'interval' => $values['interval'] ?? '1m',
                'provider' => 'Binance Spot',
                'candles' => $markets->candles(
                    strtoupper($values['symbol']),
                    $values['interval'] ?? '1m',
                    (int) ($values['limit'] ?? 100)
                ),
            ]);
        } catch (MarketDataUnavailableException $exception) {
            report($exception);
            return response()->json(['message' => 'Market candle data is temporarily unavailable. Please retry shortly.'], 503);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (ConnectionException $exception) {
            report($exception);
            return response()->json(['message' => 'Chart provider is temporarily unreachable. Please retry shortly.'], 503);
        }
    }

    public function toggleFavorite(Request $request, string $symbol)
    {
        abort_unless(in_array($symbol, config('shell.market.symbols', []), true), 404);

        $favorite = DB::table('market_favorites')
            ->where('user_id', $request->user()->id)
            ->where('symbol', $symbol)
            ->first();

        if ($favorite) {
            DB::table('market_favorites')->where('id', $favorite->id)->delete();
            $saved = false;
        } else {
            DB::table('market_favorites')->insertOrIgnore([
                'user_id' => $request->user()->id,
                'symbol' => $symbol,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $saved = true;
        }

        return response()->json(['symbol' => $symbol, 'favorite' => $saved]);
    }
}
