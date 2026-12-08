<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class YoutubeRss
{
    protected string $channelId;
    protected int $defaultLimit;
    protected int $ttl;

    public function __construct(?string $channelId = null, int $defaultLimit = 12, int $ttl = 0)
    {
        $this->channelId   = $channelId ?: (string) config('services.youtube.channel_id', '');
        $this->defaultLimit = $defaultLimit;
        $this->ttl          = $ttl;

        if ($this->channelId === '') {
            throw new \RuntimeException('Falta YOUTUBE_CHANNEL_ID en .env');
        }
    }

    /**
     * @return array<int, array{title:string,published:\Carbon\Carbon,videoId:string,thumb:string,url:string,slug:string}>
     */
    public function latest(?int $limit = null, bool $refresh = false): array
    {
        $limit    = $this->sanitizeLimit($limit ?? $this->defaultLimit);
        $cacheKey = "yt:feed:{$this->channelId}";
        $ttl      = $this->effectiveTtl();

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        $videos = Cache::remember($cacheKey, $ttl, function () {
            $url = "https://www.youtube.com/feeds/videos.xml?channel_id={$this->channelId}";
            return $this->fetchAndMapFeed($url);
        });

        if ($limit > 0 && \is_array($videos)) {
            $videos = \array_slice($videos, 0, $limit);
        }

        return $videos;
    }

    /* ------------------ internos ------------------ */

    private function fetchAndMapFeed(string $url): array
    {
        try {
            $resp = Http::withHeaders([
                    'User-Agent' => 'Laravel-YouTubeRSS/1.0 (+https://laravel.com)',
                ])
                ->retry(2, 250)
                ->timeout(10)
                ->get($url);

            if ($resp->failed()) {
                Log::warning('[YouTube RSS] HTTP failed', ['status' => $resp->status(), 'url' => $url]);
                return [];
            }

            $xml  = $resp->body();
            $feed = @simplexml_load_string($xml);
            if ($feed === false) {
                Log::warning('[YouTube RSS] XML parse failed');
                return [];
            }

            $feed->registerXPathNamespace('atom', 'http://www.w3.org/2005/Atom');
            $feed->registerXPathNamespace('yt',   'http://www.youtube.com/xml/schemas/2015');

            $entries = [];
            foreach ($feed->entry ?? [] as $e) {
                $videoId = (string) ($e->children('yt', true)->videoId ?? '');
                if ($videoId === '') continue;

                $title       = (string) ($e->title ?? '');
                $published   = (string) ($e->published ?? '');
                $publishedAt = $this->toLima($published);

                $entries[] = [
                    'title'     => $title,
                    'published' => $publishedAt,
                    'videoId'   => $videoId,
                    'thumb'     => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
                    'url'       => "https://www.youtube.com/watch?v={$videoId}",
                    'slug'      => Str::slug($title ?: 'video'),
                ];
            }

            usort($entries, fn ($a, $b) =>
                $b['published']->timestamp <=> $a['published']->timestamp
            );

            return $entries;
        } catch (\Throwable $e) {
            Log::error('[YouTube RSS] Unexpected error', ['message' => $e->getMessage()]);
            return [];
        }
    }

    private function toLima(?string $iso8601): Carbon
    {
        try {
            return Carbon::parse($iso8601)->timezone('America/Lima');
        } catch (\Throwable) {
            return Carbon::now('America/Lima');
        }
    }

    private function sanitizeLimit(?int $limit): int
    {
        if ($limit === null) return $this->defaultLimit;
        if ($limit <= 0)     return 0;    // 0 = sin límite
        if ($limit > 50)     return 50;
        return $limit;
    }

    private function effectiveTtl(): int
    {
        $envTtl = (int) config('services.youtube.feed_ttl', 0);
        if ($envTtl > 0) return $envTtl;
        if ($this->ttl > 0) return $this->ttl;
        return app()->environment('production') ? 600 : 60;
    }
}
