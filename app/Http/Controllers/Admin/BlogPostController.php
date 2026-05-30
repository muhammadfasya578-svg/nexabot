<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BlogPostController extends Controller
{
    public function index()
    {
        $posts = Post::orderByDesc('published_at')->get();

        return view('admin.blog.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.blog.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'required|string|max:500',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
        ]);

        $data['slug'] = $this->makeSlug($data['title']);
        $data['published_at'] = $request->boolean('published') ? ($data['published_at'] ?? now()) : null;

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $this->storeImage($request->file('featured_image'));
        }

        Post::create($data);

        return redirect()->route('admin.blog.index')
            ->with('success', 'Artikel blog berhasil ditambahkan.');
    }

    public function edit(Post $blog)
    {
        return view('admin.blog.edit', ['blog' => $blog]);
    }

    public function update(Request $request, Post $blog)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'required|string|max:500',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|max:4096',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
        ]);

        $data['slug'] = $this->makeSlug($data['title'], $blog->id);
        $data['published_at'] = $request->boolean('published') ? ($data['published_at'] ?? now()) : null;

        if ($request->hasFile('featured_image')) {
            if ($blog->featured_image && File::exists(public_path($blog->featured_image))) {
                File::delete(public_path($blog->featured_image));
            }
            $data['featured_image'] = $this->storeImage($request->file('featured_image'));
        }

        $blog->update($data);

        return redirect()->route('admin.blog.index')
            ->with('success', 'Artikel blog berhasil diperbarui.');
    }

    public function destroy(Post $blog)
    {
        if ($blog->featured_image && File::exists(public_path($blog->featured_image))) {
            File::delete(public_path($blog->featured_image));
        }

        $blog->delete();

        return redirect()->route('admin.blog.index')
            ->with('success', 'Artikel blog berhasil dihapus.');
    }

    private function makeSlug(string $title, ?int $exceptId = null): string
    {
        $slug = Str::slug($title);
        $original = $slug;
        $count = 1;

        while (Post::where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->where('id', '<>', $exceptId))
            ->exists()) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }

    private function storeImage($image): string
    {
        $directory = public_path('blog');
        File::ensureDirectoryExists($directory);

        $filename = 'blog-' . time() . '-' . Str::slug(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $image->extension();
        $image->move($directory, $filename);

        return 'blog/' . $filename;
    }
}
