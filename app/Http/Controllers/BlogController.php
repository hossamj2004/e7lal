<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Car;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::published()
            ->orderBy('published_at', 'desc')
            ->paginate(12);

        return view('blog.index', compact('posts'));
    }

    public function show(BlogPost $post)
    {
        if (!$post->isPublished()) {
            abort(404);
        }

        $relatedCars = Car::where('status', 'available')
            ->inRandomOrder()
            ->limit(3)
            ->get();

        $recentPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->get();

        return view('blog.show', compact('post', 'relatedCars', 'recentPosts'));
    }
}
