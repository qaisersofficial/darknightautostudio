<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Support\PageCache;
use Illuminate\Http\Response;

/** The blog's RSS feed at /feed/, as on WordPress. Links in it use APP_URL, never the request. */
class FeedController extends Controller
{
    public function __invoke(): Response
    {
        $xml = PageCache::store()->rememberForever('feed', fn (): string => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    private function build(): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $name = Setting::current()->business_name;
        $posts = Post::query()->published()->limit(20)->get();

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"/>');
        $channel = $xml->addChild('channel');
        $channel->addChild('title', htmlspecialchars($name.' DIY Blogs', ENT_XML1));
        $channel->addChild('link', htmlspecialchars($base.'/', ENT_XML1));
        $channel->addChild('description', htmlspecialchars('Car care articles from '.$name.' in Winnipeg.', ENT_XML1));
        $channel->addChild('language', 'en-CA');
        $self = $channel->addChild('link', null, 'http://www.w3.org/2005/Atom');
        $self->addAttribute('href', $base.'/feed/');
        $self->addAttribute('rel', 'self');
        $self->addAttribute('type', 'application/rss+xml');

        foreach ($posts as $post) {
            $item = $channel->addChild('item');
            $item->addChild('title', htmlspecialchars($post->title, ENT_XML1));
            $item->addChild('link', htmlspecialchars($base.$post->url(), ENT_XML1));
            $guid = $item->addChild('guid', htmlspecialchars($base.$post->url(), ENT_XML1));
            $guid->addAttribute('isPermaLink', 'true');
            $item->addChild('pubDate', $post->published_at?->toRfc2822String() ?? $post->created_at->toRfc2822String());
            $item->addChild('description', htmlspecialchars($post->summary(), ENT_XML1));
        }

        return (string) $xml->asXML();
    }
}
