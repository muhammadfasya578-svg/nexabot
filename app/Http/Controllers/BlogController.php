<?php

namespace App\Http\Controllers;

use App\Models\Post;

class BlogController extends Controller
{
    public function index()
    {
        $posts = Post::published()
            ->orderByDesc('published_at')
            ->get();

        return view('blog.index', compact('posts'));
    }

    public function show(Post $post)
    {
        if (! $post->published_at || $post->published_at->isFuture()) {
            abort(404);
        }

        $relatedPosts = Post::published()
            ->where('id', '<>', $post->id)
            ->orderByDesc('published_at')
            ->take(4)
            ->get();

        return view('blog.show', compact('post', 'relatedPosts'));
    }
}
