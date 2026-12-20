<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;

/** The blog: the list at /diy-blog/, the category pages and the posts themselves. */
class BlogController extends Controller
{
    public function index(): View
    {
        return view('blog.index', [
            'page' => $this->page(),
            'posts' => Post::query()->published()->with('category')->get(),
            'categories' => $this->categories(),
            'category' => null,
            'settings' => Setting::current(),
        ]);
    }

    public function category(string $slug): View
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();

        return view('blog.index', [
            'page' => $this->page(),
            'posts' => Post::query()->published()->where('category_id', $category->id)->with('category')->get(),
            'categories' => $this->categories(),
            'category' => $category,
            'settings' => Setting::current(),
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()->published()->where('slug', $slug)->with('category')->firstOrFail();

        return view('blog.show', [
            'post' => $post,
            'page' => $this->page(),
            'related' => Post::query()->published()->whereKeyNot($post->id)->limit(2)->get(),
            'services' => Service::query()->whereNull('parent_id')->ordered()->get(),
            'settings' => Setting::current(),
        ]);
    }

    private function page(): Page
    {
        return Page::query()->where('slug', 'diy-blog')->firstOrFail();
    }

    /**
     * Only categories that have a published post.
     *
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()->whereHas('posts', fn ($query) => $query->where('is_published', true))->orderBy('name')->get();
    }
}
