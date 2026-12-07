<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Car;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [];

        $urls[] = [
            'loc' => url('/'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
        ];

        $carsLastMod = Car::max('updated_at');
        $urls[] = [
            'loc' => route('cars'),
            'lastmod' => $carsLastMod ? \Carbon\Carbon::parse($carsLastMod)->toAtomString() : now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '0.9',
        ];

        $blogLastMod = BlogPost::published()->max('updated_at');
        $urls[] = [
            'loc' => route('blog.index'),
            'lastmod' => $blogLastMod ? \Carbon\Carbon::parse($blogLastMod)->toAtomString() : now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '0.9',
        ];

        $urls[] = [
            'loc' => route('how-it-works'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.8',
        ];

        $urls[] = [
            'loc' => route('about'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.7',
        ];

        $urls[] = [
            'loc' => route('contact'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ];

        Car::select('id', 'updated_at')->chunk(100, function ($cars) use (&$urls) {
            foreach ($cars as $car) {
                $urls[] = [
                    'loc' => route('cars.show', $car->id),
                    'lastmod' => $car->updated_at->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        });

        BlogPost::published()
            ->select('slug', 'updated_at')
            ->chunk(100, function ($posts) use (&$urls) {
                foreach ($posts as $post) {
                    $urls[] = [
                        'loc' => route('blog.show', $post->slug),
                        'lastmod' => $post->updated_at->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.7',
                    ];
                }
            });

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200)
            ->header('Content-Type', 'application/xml');
    }
}
