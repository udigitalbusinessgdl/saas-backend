<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlogPostRequest;
use App\Http\Requests\Admin\UpdateBlogPostRequest;
use App\Models\BlogPost;
use App\Services\BlogPost\BlogPostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function __construct(private readonly BlogPostService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', BlogPost::class);

        $posts = BlogPost::withTrashed()
            ->with('translations', 'esTranslation')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.blog-posts.index', compact('posts'));
    }

    public function create(): View
    {
        $this->authorize('create', BlogPost::class);

        return view('admin.blog-posts.create');
    }

    public function store(StoreBlogPostRequest $request): RedirectResponse
    {
        $post = $this->service->store($request->validated(), $request->user());

        return redirect()
            ->route('admin.blog-posts.edit', $post)
            ->with('success', 'Entrada creada correctamente.');
    }

    public function edit(BlogPost $blogPost): View
    {
        $this->authorize('update', $blogPost);

        $blogPost->load('translations', 'esTranslation', 'featuredMedia');

        return view('admin.blog-posts.edit', ['post' => $blogPost]);
    }

    public function update(UpdateBlogPostRequest $request, BlogPost $blogPost): RedirectResponse
    {
        $this->service->update($blogPost, $request->validated(), $request->user());

        return redirect()
            ->route('admin.blog-posts.edit', $blogPost)
            ->with('success', 'Entrada actualizada correctamente.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        $this->authorize('delete', $blogPost);

        $this->service->delete($blogPost, request()->user());

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Entrada eliminada correctamente.');
    }

    public function publish(BlogPost $blogPost): RedirectResponse
    {
        $this->authorize('publish', $blogPost);

        $this->service->publish($blogPost, request()->user());

        return back()->with('success', 'Entrada publicada correctamente.');
    }

    public function archive(BlogPost $blogPost): RedirectResponse
    {
        $this->authorize('archive', $blogPost);

        $this->service->archive($blogPost, request()->user());

        return back()->with('success', 'Entrada archivada correctamente.');
    }

    public function restore(int $id): RedirectResponse
    {
        $blogPost = BlogPost::withTrashed()->findOrFail($id);

        $this->authorize('restore', $blogPost);

        $this->service->restore($blogPost, request()->user());

        return redirect()
            ->route('admin.blog-posts.index')
            ->with('success', 'Entrada restaurada correctamente.');
    }
}
