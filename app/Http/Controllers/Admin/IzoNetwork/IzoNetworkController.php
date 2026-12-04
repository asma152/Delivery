<?php

namespace App\Http\Controllers\Admin\IzoNetwork;

use App\Http\Controllers\Controller;
use App\Models\IzoNetworkPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IzoNetworkController extends Controller
{
    public function index(): View
    {
        $posts = IzoNetworkPost::query()
            ->with('creator:id,name')
            ->orderByDesc('published_at')
            ->latest('id')
            ->paginate(10);

        $livePosts = IzoNetworkPost::query()
            ->with('creator:id,name')
            ->active()
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        return view('admin.izo-network.index', compact('posts', 'livePosts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'string', 'max:40'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $published = $request->boolean('is_published');

        IzoNetworkPost::create([
            'created_by' => auth()->id(),
            'title' => $data['title'],
            'message' => $data['message'],
            'category' => $data['category'],
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);

        return back()->with('success', 'Message Wassili Network cree avec succes.');
    }

    public function update(Request $request, IzoNetworkPost $post): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'string', 'max:40'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $published = $request->boolean('is_published');
        $publishedAt = null;

        if ($published) {
            $isStillActive = $post->is_published
                && $post->published_at
                && $post->published_at->greaterThanOrEqualTo(now()->subDay());

            $publishedAt = $isStillActive ? $post->published_at : now();
        }

        $post->update([
            'title' => $data['title'],
            'message' => $data['message'],
            'category' => $data['category'],
            'is_published' => $published,
            'published_at' => $publishedAt,
        ]);

        return back()->with('success', 'Message Wassili Network modifie.');
    }

    public function destroy(IzoNetworkPost $post): RedirectResponse
    {
        $post->delete();

        return back()->with('success', 'Message supprime.');
    }
}
